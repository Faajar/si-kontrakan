<?php

namespace Tests\Feature;

use App\Enums\KategoriPengeluaran;
use App\Enums\Role;
use App\Models\Lokasi;
use App\Models\Pengeluaran;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengeluaranTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::Admin])->save();

        return $user;
    }

    private function unit(): Unit
    {
        $lokasi = Lokasi::create([
            'nama' => 'Kontrakan A',
            'alamat' => 'Jl. Test No. 1',
        ]);

        return Unit::create([
            'lokasi_id' => $lokasi->id,
            'nomor_unit' => 'U-01',
            'tarif_bulanan' => 800000,
        ]);
    }

    public function test_penyewa_cannot_access_pengeluaran(): void
    {
        $penyewa = User::factory()->create();

        $this->actingAs($penyewa)->get('/admin/pengeluaran')->assertForbidden();
        $this->actingAs($penyewa)->post('/admin/pengeluaran', [])->assertForbidden();
    }

    public function test_admin_can_view_pengeluaran_index(): void
    {
        $admin = $this->admin();
        $unit = $this->unit();

        Pengeluaran::create([
            'unit_id' => $unit->id,
            'kategori' => KategoriPengeluaran::Operasional,
            'tanggal' => now()->toDateString(),
            'keterangan' => 'Beli token pompa air',
            'nominal' => 100000,
        ]);

        $this->actingAs($admin)
            ->get('/admin/pengeluaran')
            ->assertOk()
            ->assertSee('Beli token pompa air')
            ->assertSee('100.000');
    }

    public function test_admin_can_record_general_operational_expense(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post('/admin/pengeluaran', [
            'unit_id' => null,
            'kategori' => KategoriPengeluaran::Operasional->value,
            'tanggal' => now()->toDateString(),
            'keterangan' => 'Iuran keamanan & kebersihan lingkungan',
            'nominal' => 75000,
        ]);

        $response->assertRedirect('/admin/pengeluaran');

        $this->assertDatabaseHas('pengeluaran', [
            'unit_id' => null,
            'perbaikan_id' => null,
            'kategori' => KategoriPengeluaran::Operasional->value,
            'keterangan' => 'Iuran keamanan & kebersihan lingkungan',
            'nominal' => 75000,
        ]);
    }

    public function test_admin_can_update_operational_expense(): void
    {
        $admin = $this->admin();
        $unit = $this->unit();

        $pengeluaran = Pengeluaran::create([
            'unit_id' => $unit->id,
            'kategori' => KategoriPengeluaran::Material,
            'tanggal' => now()->toDateString(),
            'keterangan' => 'Beli kran baru',
            'nominal' => 50000,
        ]);

        $response = $this->actingAs($admin)->put("/admin/pengeluaran/{$pengeluaran->id}", [
            'unit_id' => $unit->id,
            'kategori' => KategoriPengeluaran::Material->value,
            'tanggal' => now()->toDateString(),
            'keterangan' => 'Beli kran stainless baru',
            'nominal' => 65000,
        ]);

        $response->assertRedirect('/admin/pengeluaran');

        $this->assertDatabaseHas('pengeluaran', [
            'id' => $pengeluaran->id,
            'keterangan' => 'Beli kran stainless baru',
            'nominal' => 65000,
        ]);
    }

    public function test_admin_can_delete_operational_expense(): void
    {
        $admin = $this->admin();

        $pengeluaran = Pengeluaran::create([
            'kategori' => KategoriPengeluaran::Operasional,
            'tanggal' => now()->toDateString(),
            'keterangan' => 'Salah catat',
            'nominal' => 20000,
        ]);

        $this->actingAs($admin)
            ->delete("/admin/pengeluaran/{$pengeluaran->id}")
            ->assertRedirect('/admin/pengeluaran');

        $this->assertDatabaseMissing('pengeluaran', ['id' => $pengeluaran->id]);
    }
}

