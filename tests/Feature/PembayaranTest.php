<?php

namespace Tests\Feature;

use App\Enums\MetodeBayar;
use App\Enums\PeriodeSewa;
use App\Enums\Role;
use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Enums\StatusUnit;
use App\Models\KontrakSewa;
use App\Models\Lokasi;
use App\Models\Pembayaran;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Admin])->save();

        return $user;
    }

    /** @return array{0: User, 1: KontrakSewa, 2: Pembayaran} */
    private function buatTagihan(string $nomorUnit = 'P-01'): array
    {
        $lokasi = Lokasi::create(['nama' => 'Lokasi '.$nomorUnit, 'alamat' => 'Jl. Bayar']);
        $unit = Unit::create([
            'lokasi_id' => $lokasi->id,
            'nomor_unit' => $nomorUnit,
            'tarif_bulanan' => 1_000_000,
            'status' => StatusUnit::Terisi,
        ]);

        $user = User::factory()->create(['no_whatsapp' => '081288880001']);
        $penyewa = $user->penyewa()->create(['nama' => 'Budi Bayar', 'no_whatsapp' => '081288880001']);

        $kontrak = KontrakSewa::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $penyewa->id,
            'periode' => PeriodeSewa::Bulanan,
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(11)->toDateString(),
            'tarif' => 1_000_000,
            'status' => StatusKontrak::Aktif,
        ]);

        $pembayaran = $kontrak->pembayaran()->create([
            'jatuh_tempo' => now()->toDateString(),
            'nominal' => 1_000_000,
            'status' => StatusPembayaran::Nunggak,
        ]);

        return [$user, $kontrak, $pembayaran];
    }

    public function test_role_guard_for_pembayaran_routes(): void
    {
        $penyewa = User::factory()->create();
        $admin = $this->admin();

        $this->actingAs($penyewa)->get('/admin/pembayaran')->assertForbidden();
        $this->actingAs($admin)->get('/penyewa/pembayaran')->assertForbidden();
    }

    public function test_penyewa_uploads_bukti_and_admin_verifies_then_can_revert(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        [$user, , $pembayaran] = $this->buatTagihan('P-01');

        $orangLain = User::factory()->create(['no_whatsapp' => '081288880099']);
        $orangLain->penyewa()->create(['nama' => 'Lain', 'no_whatsapp' => '081288880099']);

        $bukti = UploadedFile::fake()->image('struk.jpg', 500, 700);

        // Penyewa lain tidak boleh mengunggah untuk tagihan orang lain.
        $this->actingAs($orangLain)->post(route('penyewa.pembayaran.unggah', $pembayaran), [
            'tanggal_bayar' => now()->toDateString(),
            'metode' => MetodeBayar::Transfer->value,
            'bukti_bayar' => $bukti,
        ])->assertForbidden();

        // Pemilik tagihan mengunggah bukti.
        $this->actingAs($user)->post(route('penyewa.pembayaran.unggah', $pembayaran), [
            'tanggal_bayar' => now()->toDateString(),
            'metode' => MetodeBayar::Transfer->value,
            'bukti_bayar' => $bukti,
            'catatan' => 'Transfer BCA',
        ])->assertRedirect(route('penyewa.pembayaran.index'));

        $pembayaran->refresh();
        $this->assertTrue($pembayaran->menungguVerifikasi());
        Storage::disk('local')->assertExists($pembayaran->bukti_bayar);

        // Akses file bukti: pemilik tagihan & admin boleh, penyewa lain 403.
        $this->actingAs($user)->get(route('penyewa.pembayaran.bukti', $pembayaran))->assertOk();
        $this->actingAs($admin)->get(route('admin.pembayaran.bukti', $pembayaran))->assertOk();
        $this->actingAs($orangLain)->get(route('penyewa.pembayaran.bukti', $pembayaran))->assertForbidden();

        // Admin verifikasi lunas.
        $this->actingAs($admin)->post(route('admin.pembayaran.verifikasi', $pembayaran), [
            'tanggal_bayar' => now()->toDateString(),
            'metode' => MetodeBayar::Transfer->value,
            'catatan' => 'Cocok mutasi',
        ])->assertRedirect(route('admin.pembayaran.show', $pembayaran));

        $pembayaran->refresh();
        $this->assertSame(StatusPembayaran::Lunas, $pembayaran->status);
        $this->assertNotNull($pembayaran->diverifikasi_pada);

        // Pembayaran lunas tidak boleh dihapus.
        $this->actingAs($admin)->delete(route('admin.pembayaran.destroy', $pembayaran));
        $this->assertModelExists($pembayaran);

        // Admin membatalkan status lunas untuk koreksi.
        $this->actingAs($admin)->post(route('admin.pembayaran.batalkan-lunas', $pembayaran))
            ->assertRedirect(route('admin.pembayaran.show', $pembayaran));

        $this->assertSame(StatusPembayaran::Nunggak, $pembayaran->fresh()->status);
        $this->assertNull($pembayaran->fresh()->diverifikasi_pada);
    }

    public function test_admin_can_reject_invalid_bukti_bayar(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        [$user, , $pembayaran] = $this->buatTagihan('P-02');

        $path = UploadedFile::fake()->image('buram.jpg')->store('bukti-bayar', 'local');
        $pembayaran->update([
            'bukti_bayar' => $path,
            'tanggal_bayar' => now()->toDateString(),
            'metode' => MetodeBayar::Transfer,
        ]);

        $this->actingAs($admin)->post(route('admin.pembayaran.tolak-bukti', $pembayaran), [
            'catatan' => 'Foto buram, mohon unggah ulang.',
        ])->assertRedirect(route('admin.pembayaran.show', $pembayaran));

        $pembayaran->refresh();
        $this->assertNull($pembayaran->bukti_bayar);
        $this->assertSame(StatusPembayaran::Nunggak, $pembayaran->status);
        Storage::disk('local')->assertMissing($path);

        $this->actingAs($user)->get(route('penyewa.pembayaran.index'))
            ->assertOk()
            ->assertSee('Foto buram, mohon unggah ulang.');
    }

    public function test_admin_can_create_unique_bill_and_delete_unpaid(): void
    {
        $admin = $this->admin();
        [, $kontrak, $tagihanLama] = $this->buatTagihan('P-03');

        // Duplikat jatuh tempo pada kontrak yang sama harus ditolak.
        $this->actingAs($admin)->post(route('admin.pembayaran.store'), [
            'kontrak_sewa_id' => $kontrak->id,
            'jatuh_tempo' => $tagihanLama->jatuh_tempo->toDateString(),
            'nominal' => 1_000_000,
            'status' => StatusPembayaran::Nunggak->value,
        ])->assertSessionHasErrors('jatuh_tempo');

        $jatuhTempoBaru = now()->addMonth()->toDateString();
        $this->actingAs($admin)->post(route('admin.pembayaran.store'), [
            'kontrak_sewa_id' => $kontrak->id,
            'jatuh_tempo' => $jatuhTempoBaru,
            'nominal' => 1_000_000,
            'status' => StatusPembayaran::Nunggak->value,
        ])->assertSessionHasNoErrors();

        $baru = Pembayaran::whereDate('jatuh_tempo', $jatuhTempoBaru)->first();
        $this->assertNotNull($baru);

        $this->actingAs($admin)->delete(route('admin.pembayaran.destroy', $baru))
            ->assertRedirect(route('admin.pembayaran.index'));
        $this->assertModelMissing($baru);
    }
}
