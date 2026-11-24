<?php

namespace Tests\Feature;

use App\Enums\KategoriPengeluaran;
use App\Enums\MetodeBayar;
use App\Enums\PeriodeSewa;
use App\Enums\Role;
use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Models\KontrakSewa;
use App\Models\Lokasi;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Penyewa;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanKeuanganTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Admin])->save();

        return $user;
    }

    public function test_penyewa_cannot_access_laporan_keuangan(): void
    {
        $penyewa = User::factory()->create();

        $this->actingAs($penyewa)->get('/admin/laporan/keuangan')->assertForbidden();
        $this->actingAs($penyewa)->get('/admin/laporan/keuangan/pdf')->assertForbidden();
        $this->actingAs($penyewa)->get('/admin/laporan/keuangan/export-csv')->assertForbidden();
    }

    public function test_admin_can_view_laporan_keuangan_and_see_summary(): void
    {
        $admin = $this->admin();

        $lokasi = Lokasi::create(['nama' => 'Lokasi Sukaluyu', 'alamat' => 'Jl. Sukaluyu']);
        $unit = Unit::create(['lokasi_id' => $lokasi->id, 'nomor_unit' => 'U-10', 'tarif_bulanan' => 1000000]);
        $penyewa = Penyewa::create(['nama' => 'Agus Budiman', 'no_whatsapp' => '081234567890']);

        $kontrak = KontrakSewa::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $penyewa->id,
            'periode' => PeriodeSewa::Bulanan,
            'tanggal_mulai' => now()->startOfMonth(),
            'tanggal_selesai' => now()->startOfMonth()->addYear()->subDay(),
            'tarif' => 1000000,
            'status' => StatusKontrak::Aktif,
        ]);

        // Pemasukan lunas
        Pembayaran::create([
            'kontrak_sewa_id' => $kontrak->id,
            'jatuh_tempo' => now()->startOfMonth(),
            'nominal' => 1000000,
            'status' => StatusPembayaran::Lunas,
            'tanggal_bayar' => now()->startOfMonth()->addDays(2),
            'metode' => MetodeBayar::Transfer,
        ]);

        // Pengeluaran operasional
        Pengeluaran::create([
            'unit_id' => $unit->id,
            'kategori' => KategoriPengeluaran::Operasional,
            'tanggal' => now()->startOfMonth()->addDays(3),
            'keterangan' => 'Tagihan Air PDAM',
            'nominal' => 150000,
        ]);

        $response = $this->actingAs($admin)->get('/admin/laporan/keuangan?bulan='.now()->format('Y-m'));

        $response->assertOk()
            ->assertSee('Laporan Keuangan &amp; Laba Bersih', false)
            ->assertSee('1.000.000') // Pemasukan
            ->assertSee('150.000')   // Pengeluaran
            ->assertSee('850.000')   // Laba bersih
            ->assertSee('Agus Budiman')
            ->assertSee('Tagihan Air PDAM');
    }

    public function test_laporan_keuangan_export_csv(): void
    {
        $admin = $this->admin();

        $lokasi = Lokasi::create(['nama' => 'Lokasi Sukaluyu', 'alamat' => 'Jl. Sukaluyu']);
        $unit = Unit::create(['lokasi_id' => $lokasi->id, 'nomor_unit' => 'U-10', 'tarif_bulanan' => 1000000]);
        $penyewa = Penyewa::create(['nama' => 'Agus Budiman', 'no_whatsapp' => '081234567890']);

        $kontrak = KontrakSewa::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $penyewa->id,
            'periode' => PeriodeSewa::Bulanan,
            'tanggal_mulai' => now()->startOfMonth(),
            'tanggal_selesai' => now()->startOfMonth()->addYear()->subDay(),
            'tarif' => 1000000,
            'status' => StatusKontrak::Aktif,
        ]);

        Pembayaran::create([
            'kontrak_sewa_id' => $kontrak->id,
            'jatuh_tempo' => now()->startOfMonth(),
            'nominal' => 1000000,
            'status' => StatusPembayaran::Lunas,
            'tanggal_bayar' => now()->startOfMonth()->addDays(1),
            'metode' => MetodeBayar::Tunai,
        ]);

        $response = $this->actingAs($admin)->get('/admin/laporan/keuangan/export-csv?bulan='.now()->format('Y-m'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('LAPORAN KEUANGAN & LABA BERSIH', $content);
        $this->assertStringContainsString('Total Pemasukan (Lunas)', $content);
        $this->assertStringContainsString('Agus Budiman', $content);
        $this->assertStringContainsString('1000000', $content);
    }

    public function test_laporan_keuangan_printable_pdf_view(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get('/admin/laporan/keuangan/pdf?bulan='.now()->format('Y-m'));

        $response->assertOk()
            ->assertSee('LAPORAN KEUANGAN')
            ->assertSee('SI KONTRAKAN')
            ->assertSee('Cetak / Simpan sebagai PDF');
    }
}

