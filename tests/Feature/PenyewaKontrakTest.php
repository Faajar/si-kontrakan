<?php

namespace Tests\Feature;

use App\Enums\PeriodeSewa;
use App\Enums\Role;
use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Enums\StatusUnit;
use App\Models\KontrakSewa;
use App\Models\Lokasi;
use App\Models\Penyewa;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PenyewaKontrakTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Admin])->save();

        return $user;
    }

    private function buatUnit(string $nomor = 'K-01', StatusUnit $status = StatusUnit::Kosong): Unit
    {
        $lokasi = Lokasi::create(['nama' => 'Lokasi '.$nomor, 'alamat' => 'Jl. Contoh']);

        return Unit::create([
            'lokasi_id' => $lokasi->id,
            'nomor_unit' => $nomor,
            'tarif_bulanan' => 1_000_000,
            'tarif_tahunan' => 11_000_000,
            'jumlah_kamar' => 2,
            'status' => $status,
        ]);
    }

    public function test_role_guard_for_penyewa_and_kontrak_routes(): void
    {
        $penyewaUser = User::factory()->create();
        $admin = $this->admin();

        $this->actingAs($penyewaUser)->get('/admin/penyewa')->assertForbidden();
        $this->actingAs($penyewaUser)->get('/admin/kontrak')->assertForbidden();
        $this->actingAs($admin)->get('/penyewa/pengajuan')->assertForbidden();
    }

    public function test_admin_can_crud_penyewa_with_ktp_upload(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $ktp = UploadedFile::fake()->image('ktp-budi.jpg', 600, 400);

        $this->actingAs($admin)->post('/admin/penyewa', [
            'nama' => 'Budi Uji',
            'nik' => '3215012345678901',
            'no_whatsapp' => '0812-3456-7890',
            'alamat_asal' => 'Karawang Barat',
            'foto_ktp' => $ktp,
        ])->assertSessionHasNoErrors();

        $penyewa = Penyewa::firstWhere('nama', 'Budi Uji');
        $this->assertNotNull($penyewa);
        $this->assertSame('6281234567890', $penyewa->no_whatsapp);
        $this->assertNotNull($penyewa->foto_ktp);
        Storage::disk('local')->assertExists($penyewa->foto_ktp);

        $this->actingAs($admin)->get(route('admin.penyewa.ktp', $penyewa))->assertOk();

        // Hapus KTP lewat form ubah.
        $lama = $penyewa->foto_ktp;
        $this->actingAs($admin)->put(route('admin.penyewa.update', $penyewa), [
            'nama' => 'Budi Uji Diubah',
            'nik' => '3215012345678901',
            'no_whatsapp' => '081234567890',
            'hapus_ktp' => '1',
        ])->assertSessionHasNoErrors();

        $penyewa->refresh();
        $this->assertNull($penyewa->foto_ktp);
        Storage::disk('local')->assertMissing($lama);

        // Hapus penyewa yang belum punya kontrak.
        $this->actingAs($admin)->delete(route('admin.penyewa.destroy', $penyewa))
            ->assertRedirect(route('admin.penyewa.index'));
        $this->assertModelMissing($penyewa);
    }

    public function test_penyewa_submits_contract_and_admin_approves_then_completes(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $unit = $this->buatUnit('U-10');

        $user = User::factory()->create(['no_whatsapp' => '081299990001']);
        $user->penyewa()->create(['nama' => $user->name, 'no_whatsapp' => $user->no_whatsapp]);

        $mulai = now()->addDays(2)->toDateString();

        $this->actingAs($user)->post(route('penyewa.pengajuan.store'), [
            'unit_id' => $unit->id,
            'periode' => PeriodeSewa::Bulanan->value,
            'tanggal_mulai' => $mulai,
            'durasi' => 6,
            'nik' => '3215098765432101',
            'alamat_asal' => 'Jl. Merdeka No. 10',
            'foto_ktp' => UploadedFile::fake()->image('ktp.png', 500, 300),
            'catatan' => 'Pindah awal bulan',
        ])->assertRedirect(route('dashboard'));

        $kontrak = KontrakSewa::first();
        $this->assertNotNull($kontrak);
        $this->assertSame(StatusKontrak::Diajukan, $kontrak->status);
        $this->assertSame(1_000_000, $kontrak->tarif);
        $this->assertSame(StatusUnit::Kosong, $unit->fresh()->status);

        // Tidak boleh mengajukan kontrak kedua saat masih ada yang diajukan.
        $this->actingAs($user)->get(route('penyewa.pengajuan.create'))
            ->assertRedirect(route('dashboard'));

        // Admin menyetujui pengajuan -> kontrak aktif, unit terisi, tagihan awal dibuat.
        $this->actingAs($admin)->post(route('admin.kontrak.setujui', $kontrak))
            ->assertRedirect(route('admin.kontrak.show', $kontrak));

        $this->assertSame(StatusKontrak::Aktif, $kontrak->fresh()->status);
        $this->assertSame(StatusUnit::Terisi, $unit->fresh()->status);
        $this->assertDatabaseHas('pembayaran', [
            'kontrak_sewa_id' => $kontrak->id,
            'nominal' => 1_000_000,
            'status' => StatusPembayaran::Nunggak->value,
        ]);

        // Penyewa yang punya kontrak tidak boleh dihapus.
        $this->actingAs($admin)->delete(route('admin.penyewa.destroy', $kontrak->penyewa));
        $this->assertModelExists($kontrak->penyewa);

        // Admin menyelesaikan kontrak -> unit kembali kosong.
        $this->actingAs($admin)->post(route('admin.kontrak.selesai', $kontrak))
            ->assertRedirect(route('admin.kontrak.show', $kontrak));

        $this->assertSame(StatusKontrak::Selesai, $kontrak->fresh()->status);
        $this->assertSame(StatusUnit::Kosong, $unit->fresh()->status);
    }

    public function test_admin_can_reject_submission_and_penyewa_sees_reason(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $unit = $this->buatUnit('U-11');

        $user = User::factory()->create(['no_whatsapp' => '081299990002']);
        $penyewa = $user->penyewa()->create([
            'nama' => $user->name,
            'no_whatsapp' => $user->no_whatsapp,
            'nik' => '3215098765432102',
            'alamat_asal' => 'Karawang',
            'foto_ktp' => UploadedFile::fake()->image('ktp.jpg')->store('ktp', 'local'),
        ]);

        $kontrak = KontrakSewa::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $penyewa->id,
            'periode' => PeriodeSewa::Tahunan,
            'tanggal_mulai' => now()->addDay(),
            'tanggal_selesai' => now()->addYear(),
            'tarif' => 11_000_000,
            'status' => StatusKontrak::Diajukan,
        ]);

        $this->actingAs($admin)->post(route('admin.kontrak.tolak', $kontrak), [
            'catatan' => 'Unit akan direnovasi dulu.',
        ])->assertRedirect(route('admin.kontrak.show', $kontrak));

        $this->assertSame(StatusKontrak::Ditolak, $kontrak->fresh()->status);
        $this->assertSame(StatusUnit::Kosong, $unit->fresh()->status);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Unit akan direnovasi dulu.')
            ->assertSee('Ajukan Sewa Unit');
    }

    public function test_perjanjian_file_access_is_restricted_to_admin_and_owner(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $unit = $this->buatUnit('U-12');

        $pemilikKontrak = User::factory()->create(['no_whatsapp' => '081299990003']);
        $penyewaA = $pemilikKontrak->penyewa()->create(['nama' => 'Penyewa A', 'no_whatsapp' => '081299990003']);

        $penyewaLain = User::factory()->create(['no_whatsapp' => '081299990004']);
        $penyewaLain->penyewa()->create(['nama' => 'Penyewa B', 'no_whatsapp' => '081299990004']);

        $pdf = UploadedFile::fake()->create('perjanjian.pdf', 100, 'application/pdf');

        $this->actingAs($admin)->post(route('admin.kontrak.store'), [
            'unit_id' => $unit->id,
            'penyewa_id' => $penyewaA->id,
            'periode' => PeriodeSewa::Bulanan->value,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addYear()->subDay()->toDateString(),
            'tarif' => 1_000_000,
            'status' => StatusKontrak::Aktif->value,
            'file_perjanjian' => $pdf,
        ])->assertSessionHasNoErrors();

        $kontrak = KontrakSewa::first();
        Storage::disk('local')->assertExists($kontrak->file_perjanjian);

        $this->actingAs($admin)->get(route('admin.kontrak.perjanjian', $kontrak))->assertOk();
        $this->actingAs($pemilikKontrak)->get(route('penyewa.kontrak.perjanjian', $kontrak))->assertOk();
        $this->actingAs($penyewaLain)->get(route('penyewa.kontrak.perjanjian', $kontrak))->assertForbidden();
    }
}
