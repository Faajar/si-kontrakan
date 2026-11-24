<?php

namespace Tests\Feature;

use App\Enums\JenisPerbaikan;
use App\Enums\KategoriPengeluaran;
use App\Enums\PeriodeSewa;
use App\Enums\Role;
use App\Enums\StatusKontrak;
use App\Enums\StatusPerbaikan;
use App\Enums\StatusUnit;
use App\Models\KontrakSewa;
use App\Models\Lokasi;
use App\Models\Pengeluaran;
use App\Models\Perbaikan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerbaikanTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Admin])->save();

        return $user;
    }

    private function buatUnit(string $nomor = 'R-01', StatusUnit $status = StatusUnit::Kosong): Unit
    {
        $lokasi = Lokasi::create(['nama' => 'Lokasi '.$nomor, 'alamat' => 'Jl. Perbaikan']);

        return Unit::create([
            'lokasi_id' => $lokasi->id,
            'nomor_unit' => $nomor,
            'tarif_bulanan' => 900_000,
            'status' => $status,
        ]);
    }

    public function test_role_guard_for_perbaikan_and_kerusakan_routes(): void
    {
        $penyewa = User::factory()->create();
        $admin = $this->admin();

        $this->actingAs($penyewa)->get('/admin/perbaikan')->assertForbidden();
        $this->actingAs($admin)->get('/penyewa/kerusakan')->assertForbidden();
    }

    public function test_penyewa_reports_damage_and_admin_processes_with_costs(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $unit = $this->buatUnit('R-01', StatusUnit::Terisi);

        $user = User::factory()->create(['no_whatsapp' => '081277770001']);
        $penyewa = $user->penyewa()->create(['nama' => 'Siti Lapor', 'no_whatsapp' => '081277770001']);

        $orangLain = User::factory()->create(['no_whatsapp' => '081277770002']);
        $orangLain->penyewa()->create(['nama' => 'Tanpa Kontrak', 'no_whatsapp' => '081277770002']);

        // Penyewa tanpa kontrak aktif tidak bisa melapor.
        $this->actingAs($orangLain)->post(route('penyewa.kerusakan.store'), [
            'judul' => 'Tes',
            'deskripsi' => 'Tidak punya kontrak',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('perbaikan', 0);

        KontrakSewa::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $penyewa->id,
            'periode' => PeriodeSewa::Bulanan,
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(11)->toDateString(),
            'tarif' => 900_000,
            'status' => StatusKontrak::Aktif,
        ]);

        // Penyewa dengan kontrak aktif melapor kerusakan + foto.
        $this->actingAs($user)->post(route('penyewa.kerusakan.store'), [
            'judul' => 'Keran kamar mandi patah',
            'deskripsi' => 'Air terus menetes sejak kemarin.',
            'foto' => UploadedFile::fake()->image('keran.jpg', 400, 400),
        ])->assertRedirect(route('penyewa.kerusakan.index'));

        $perbaikan = Perbaikan::first();
        $this->assertNotNull($perbaikan);
        $this->assertSame(JenisPerbaikan::Kerusakan, $perbaikan->jenis);
        $this->assertSame(StatusPerbaikan::Dilaporkan, $perbaikan->status);
        Storage::disk('local')->assertExists($perbaikan->foto);

        // Proteksi foto: pelapor & admin OK, penyewa lain 403.
        $this->actingAs($user)->get(route('penyewa.kerusakan.foto', $perbaikan))->assertOk();
        $this->actingAs($admin)->get(route('admin.perbaikan.foto', $perbaikan))->assertOk();
        $this->actingAs($orangLain)->get(route('penyewa.kerusakan.foto', $perbaikan))->assertForbidden();

        // Admin menambahkan biaya material & upah tukang.
        $this->actingAs($admin)->post(route('admin.perbaikan.biaya.store', $perbaikan), [
            'kategori' => KategoriPengeluaran::Material->value,
            'tanggal' => now()->toDateString(),
            'keterangan' => 'Keran kuningan + seal tape',
            'nominal' => 85_000,
        ])->assertRedirect(route('admin.perbaikan.show', $perbaikan));

        $this->actingAs($admin)->post(route('admin.perbaikan.biaya.store', $perbaikan), [
            'kategori' => KategoriPengeluaran::UpahTukang->value,
            'tanggal' => now()->toDateString(),
            'keterangan' => 'Upah tukang',
            'nominal' => 100_000,
        ])->assertRedirect(route('admin.perbaikan.show', $perbaikan));

        $this->assertSame(185_000, (int) $perbaikan->biaya()->sum('nominal'));

        // Admin mengubah status menjadi selesai -> tanggal_selesai terisi.
        $this->actingAs($admin)->post(route('admin.perbaikan.status', $perbaikan), [
            'status' => StatusPerbaikan::Selesai->value,
        ])->assertRedirect(route('admin.perbaikan.show', $perbaikan));

        $perbaikan->refresh();
        $this->assertSame(StatusPerbaikan::Selesai, $perbaikan->status);
        $this->assertNotNull($perbaikan->tanggal_selesai);

        // Hapus satu rincian biaya.
        $biaya = $perbaikan->biaya()->first();
        $this->actingAs($admin)->delete(route('admin.perbaikan.biaya.destroy', [$perbaikan, $biaya]))
            ->assertRedirect(route('admin.perbaikan.show', $perbaikan));
        $this->assertDatabaseCount('pengeluaran', 1);
    }

    public function test_admin_can_record_upgrade_and_mark_unit_under_repair(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $unit = $this->buatUnit('R-02', StatusUnit::Kosong);

        $this->actingAs($admin)->post(route('admin.perbaikan.store'), [
            'unit_id' => $unit->id,
            'jenis' => JenisPerbaikan::Upgrade->value,
            'judul' => 'Pasang kanopi teras',
            'tanggal_lapor' => now()->toDateString(),
            'status' => StatusPerbaikan::Diproses->value,
            'foto' => UploadedFile::fake()->image('kanopi.png', 400, 300),
            'tandai_unit_perbaikan' => '1',
        ])->assertSessionHasNoErrors();

        $perbaikan = Perbaikan::firstWhere('judul', 'Pasang kanopi teras');
        $this->assertNotNull($perbaikan);
        $this->assertSame(StatusUnit::Perbaikan, $unit->fresh()->status);

        $fotoPath = $perbaikan->foto;
        $perbaikan->biaya()->create([
            'unit_id' => $unit->id,
            'kategori' => KategoriPengeluaran::Material,
            'tanggal' => now()->toDateString(),
            'keterangan' => 'Baja ringan',
            'nominal' => 1_500_000,
        ]);

        // Hapus perbaikan -> foto dan pengeluaran terkait ikut terhapus.
        $this->actingAs($admin)->delete(route('admin.perbaikan.destroy', $perbaikan))
            ->assertRedirect(route('admin.perbaikan.index'));

        $this->assertModelMissing($perbaikan);
        $this->assertSame(0, Pengeluaran::count());
        Storage::disk('local')->assertMissing($fotoPath);
    }
}
