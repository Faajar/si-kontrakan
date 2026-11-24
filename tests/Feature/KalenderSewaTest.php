<?php

namespace Tests\Feature;

use App\Enums\MetodeBayar;
use App\Enums\PeriodeSewa;
use App\Enums\Role;
use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Models\KontrakSewa;
use App\Models\Lokasi;
use App\Models\Pembayaran;
use App\Models\Penyewa;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KalenderSewaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Admin])->save();

        return $user;
    }

    public function test_penyewa_cannot_access_kalender(): void
    {
        $penyewa = User::factory()->create();

        $this->actingAs($penyewa)->get('/admin/kalender')->assertForbidden();
    }

    public function test_admin_can_view_kalender_with_events(): void
    {
        $admin = $this->admin();

        $lokasi = Lokasi::create(['nama' => 'Kontrakan Mawar', 'alamat' => 'Jl. Mawar']);
        $unit = Unit::create(['lokasi_id' => $lokasi->id, 'nomor_unit' => 'M-01', 'tarif_bulanan' => 750000]);
        $penyewa = Penyewa::create(['nama' => 'Rina Melati', 'no_whatsapp' => '081299998888']);

        $kontrak = KontrakSewa::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $penyewa->id,
            'periode' => PeriodeSewa::Bulanan,
            'tanggal_mulai' => now()->startOfMonth(),
            'tanggal_selesai' => now()->startOfMonth()->addMonths(6),
            'tarif' => 750000,
            'status' => StatusKontrak::Aktif,
        ]);

        Pembayaran::create([
            'kontrak_sewa_id' => $kontrak->id,
            'jatuh_tempo' => now()->startOfMonth()->addDays(5),
            'nominal' => 750000,
            'status' => StatusPembayaran::Nunggak,
            'metode' => MetodeBayar::Transfer,
        ]);

        $response = $this->actingAs($admin)->get('/admin/kalender?bulan='.now()->format('Y-m'));

        $response->assertOk()
            ->assertSee('Kalender Sewa &amp; Jatuh Tempo', false)
            ->assertSee('M-01')
            ->assertSee('Rina Melati')
            ->assertSee('750.000');
    }
}

