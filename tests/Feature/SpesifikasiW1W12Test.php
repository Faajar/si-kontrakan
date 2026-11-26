<?php

namespace Tests\Feature;

use App\Enums\PeriodeSewa;
use App\Enums\Role;
use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPerbaikan;
use App\Models\KontrakSewa;
use App\Models\Lokasi;
use App\Models\Pembayaran;
use App\Models\Penyewa;
use App\Models\Perbaikan;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpesifikasiW1W12Test extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(Role $role, array $overrides = []): User
    {
        $user = User::factory()->create($overrides);
        $user->forceFill([
            'role' => $role,
            'is_active' => $overrides['is_active'] ?? true,
        ])->save();

        return $user;
    }

    public function test_w1_login_via_username_and_deactivated_user_is_blocked(): void
    {
        $petugas = $this->createUserWithRole(Role::Petugas, [
            'username' => 'petugas_uji',
            'email' => 'petugas.uji@example.com',
        ]);

        // Login menggunakan username berhasil
        $this->post('/login', [
            'email' => 'petugas_uji',
            'password' => 'password',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($petugas);

        $this->post('/logout');
        $this->assertGuest();

        // Nonaktifkan akun -> login ditolak
        $petugas->forceFill(['is_active' => false])->save();

        $this->post('/login', [
            'email' => 'petugas_uji',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Jika sesi sedang aktif lalu dinonaktifkan -> otomatis dikeluarkan oleh middleware
        $aktifLaluNonaktif = $this->createUserWithRole(Role::Penyewa, ['is_active' => false]);
        $this->actingAs($aktifLaluNonaktif)
            ->get('/dashboard')
            ->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_w2_three_roles_have_distinct_dashboards_and_strict_403_boundaries(): void
    {
        $admin = $this->createUserWithRole(Role::Admin);
        $petugas = $this->createUserWithRole(Role::Petugas);
        $penyewa = $this->createUserWithRole(Role::Penyewa);

        $lokasi = Lokasi::create(['nama' => 'Lokasi W2', 'alamat' => 'Jl. W2']);
        $unit = Unit::create(['lokasi_id' => $lokasi->id, 'nomor_unit' => 'W2-01', 'tarif_bulanan' => 850_000]);
        $dataPenyewa = Penyewa::create(['nama' => 'Penyewa W2', 'no_whatsapp' => '081212341234']);
        $kontrak = KontrakSewa::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $dataPenyewa->id,
            'periode' => PeriodeSewa::Bulanan,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addMonths(6)->toDateString(),
            'tarif' => 850_000,
            'status' => StatusKontrak::Ditolak,
        ]);

        // Masing-masing peran melihat dashboard berbeda
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Dashboard Pemilik');
        $this->actingAs($petugas)->get('/dashboard')->assertOk()->assertSee('Dashboard Pengelola (Petugas)');
        $this->actingAs($penyewa)->get('/dashboard')->assertOk()->assertSee('Dashboard Penyewa');

        // Petugas BOLEH membuka modul operasional & melihat unit
        $this->actingAs($petugas)->get('/admin/unit')->assertOk();
        $this->actingAs($petugas)->get("/admin/unit/{$unit->id}")->assertOk();
        $this->actingAs($petugas)->get('/admin/kontrak')->assertOk();
        $this->actingAs($petugas)->get('/admin/pembayaran')->assertOk();
        $this->actingAs($petugas)->get('/admin/perbaikan')->assertOk();
        $this->actingAs($petugas)->get('/admin/kalender')->assertOk();

        // Petugas DILARANG (403) membuka halaman khusus Admin atau Penyewa walau ketik URL langsung
        $this->actingAs($petugas)->get('/admin/users')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/lokasi')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/unit/create')->assertForbidden();
        $this->actingAs($petugas)->post('/admin/unit', [])->assertForbidden();
        $this->actingAs($petugas)->get('/admin/pengeluaran')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/laporan/keuangan')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/laporan/keuangan/download-pdf')->assertForbidden();
        $this->actingAs($petugas)->get('/admin/laporan/keuangan/export-excel')->assertForbidden();
        $this->actingAs($petugas)->delete("/admin/kontrak/{$kontrak->id}")->assertForbidden();
        $this->actingAs($petugas)->get('/penyewa/unit')->assertForbidden();

        // Penyewa DILARANG (403) membuka seluruh rute staf/admin
        $this->actingAs($penyewa)->get('/admin/users')->assertForbidden();
        $this->actingAs($penyewa)->get('/admin/kalender')->assertForbidden();
        $this->actingAs($penyewa)->get('/admin/unit')->assertForbidden();

        // Penyewa BOLEH membuka katalog unit & halaman pembayaran berisi nomor rekening transfer
        $this->actingAs($penyewa)->get('/penyewa/unit')->assertOk()->assertSee('W2-01');
        $this->actingAs($penyewa)->get('/penyewa/pembayaran')->assertOk()->assertSee('Informasi Rekening Tujuan Transfer');
    }

    public function test_w3_admin_can_manage_users_roles_and_deactivate_accounts(): void
    {
        $admin = $this->createUserWithRole(Role::Admin);

        // Tambah pengguna baru berperan Petugas
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Staf Baru',
            'username' => 'stafbaru',
            'email' => 'stafbaru@example.com',
            'no_whatsapp' => '081298765432',
            'role' => Role::Petugas->value,
            'is_active' => '1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('admin.users.index'));

        $staf = User::where('email', 'stafbaru@example.com')->firstOrFail();
        $this->assertSame(Role::Petugas, $staf->role);
        $this->assertTrue($staf->is_active);

        // Ubah peran pengguna & data
        $this->actingAs($admin)->put(route('admin.users.update', $staf), [
            'name' => 'Staf Diubah',
            'username' => 'stafbaru',
            'email' => 'stafbaru@example.com',
            'no_whatsapp' => '081298765432',
            'role' => Role::Penyewa->value,
            'is_active' => '1',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'));

        $staf->refresh();
        $this->assertSame(Role::Penyewa, $staf->role);
        $this->assertNotNull($staf->penyewa);

        // Nonaktifkan akun lewat tombol toggle
        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $staf))
            ->assertRedirect(route('admin.users.index'));
        $this->assertFalse($staf->fresh()->is_active);

        // Admin tidak bisa menonaktifkan dirinya sendiri
        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $admin));
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_w6_and_p2_staged_status_and_in_app_notifications(): void
    {
        $petugas = $this->createUserWithRole(Role::Petugas);
        $userPenyewa = $this->createUserWithRole(Role::Penyewa, ['no_whatsapp' => '081255550001']);
        $penyewa = $userPenyewa->penyewa()->create(['nama' => 'Rudi Penyewa', 'no_whatsapp' => '081255550001']);

        $lokasi = Lokasi::create(['nama' => 'Lokasi W6', 'alamat' => 'Jl. W6']);
        $unit = Unit::create(['lokasi_id' => $lokasi->id, 'nomor_unit' => 'W6-01', 'tarif_bulanan' => 900_000]);

        $perbaikan = Perbaikan::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $penyewa->id,
            'jenis' => 'kerusakan',
            'judul' => 'Pintu kamar mandi macet',
            'tanggal_lapor' => now()->toDateString(),
            'status' => StatusPerbaikan::Dilaporkan,
        ]);

        // Petugas memproses secara bertahap: Dilaporkan -> Diproses -> Ditolak
        $this->actingAs($petugas)->post(route('admin.perbaikan.status', $perbaikan), [
            'status' => StatusPerbaikan::Diproses->value,
        ])->assertRedirect(route('admin.perbaikan.show', $perbaikan));
        $this->assertSame(StatusPerbaikan::Diproses, $perbaikan->fresh()->status);

        $this->actingAs($petugas)->post(route('admin.perbaikan.status', $perbaikan), [
            'status' => StatusPerbaikan::Ditolak->value,
        ])->assertRedirect(route('admin.perbaikan.show', $perbaikan));
        $this->assertSame(StatusPerbaikan::Ditolak, $perbaikan->fresh()->status);

        // Status final (Ditolak/Selesai) tidak bisa ditarik mundur ke Dilaporkan
        $this->actingAs($petugas)->post(route('admin.perbaikan.status', $perbaikan), [
            'status' => StatusPerbaikan::Dilaporkan->value,
        ])->assertSessionHas('error');
        $this->assertSame(StatusPerbaikan::Ditolak, $perbaikan->fresh()->status);

        // Penyewa menerima notifikasi in-app (P2)
        $this->assertGreaterThanOrEqual(2, $userPenyewa->unreadNotifications()->count());
        $this->actingAs($userPenyewa)->get(route('notifikasi.index'))->assertOk()->assertSee('Pintu kamar mandi macet');
    }

    public function test_w7_search_filter_and_pagination_on_transactions(): void
    {
        $admin = $this->createUserWithRole(Role::Admin);
        $lokasi = Lokasi::create(['nama' => 'Lokasi Filter', 'alamat' => 'Jl. Filter']);
        $unit = Unit::create(['lokasi_id' => $lokasi->id, 'nomor_unit' => 'F-01', 'tarif_bulanan' => 1_000_000]);
        $p1 = Penyewa::create(['nama' => 'Zulkifli Unik', 'no_whatsapp' => '081266660001']);
        $p2 = Penyewa::create(['nama' => 'Hana Lainnya', 'no_whatsapp' => '081266660002']);

        KontrakSewa::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $p1->id,
            'periode' => PeriodeSewa::Bulanan,
            'tanggal_mulai' => '2026-10-01',
            'tanggal_selesai' => '2027-09-30',
            'tarif' => 1_000_000,
            'status' => StatusKontrak::Aktif,
        ]);
        KontrakSewa::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $p2->id,
            'periode' => PeriodeSewa::Bulanan,
            'tanggal_mulai' => '2025-01-01',
            'tanggal_selesai' => '2025-12-31',
            'tarif' => 1_000_000,
            'status' => StatusKontrak::Selesai,
        ]);

        $this->actingAs($admin)
            ->get('/admin/kontrak?q=Zulkifli&status=aktif&dari_tanggal=2026-09-01&sampai_tanggal=2026-11-01')
            ->assertOk()
            ->assertSee('Zulkifli Unik')
            ->assertDontSee('Hana Lainnya');
    }

    public function test_w9_dompdf_and_excel_exports_and_active_arrears(): void
    {
        $admin = $this->createUserWithRole(Role::Admin);
        $lokasi = Lokasi::create(['nama' => 'Lokasi Laporan', 'alamat' => 'Jl. Laporan']);
        $unit = Unit::create(['lokasi_id' => $lokasi->id, 'nomor_unit' => 'L-01', 'tarif_bulanan' => 1_200_000]);
        $penyewa = Penyewa::create(['nama' => 'Doni Menunggak', 'no_whatsapp' => '081244440001']);

        $kontrak = KontrakSewa::create([
            'unit_id' => $unit->id,
            'penyewa_id' => $penyewa->id,
            'periode' => PeriodeSewa::Bulanan,
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(11)->toDateString(),
            'tarif' => 1_200_000,
            'status' => StatusKontrak::Aktif,
        ]);

        Pembayaran::create([
            'kontrak_sewa_id' => $kontrak->id,
            'jatuh_tempo' => now()->subDays(5)->toDateString(),
            'nominal' => 1_200_000,
            'status' => StatusPembayaran::Nunggak,
        ]);

        $dari = now()->startOfMonth()->toDateString();
        $sampai = now()->endOfMonth()->toDateString();

        // Halaman laporan menampilkan daftar akumulasi tunggakan aktif
        $this->actingAs($admin)
            ->get("/admin/laporan/keuangan?periode_type=rentang&dari_tanggal={$dari}&sampai_tanggal={$sampai}")
            ->assertOk()
            ->assertSee('Daftar Akumulasi Tunggakan Sewa Aktif')
            ->assertSee('Doni Menunggak');

        // Unduh PDF Dompdf asli
        $pdfResp = $this->actingAs($admin)
            ->get("/admin/laporan/keuangan/download-pdf?periode_type=rentang&dari_tanggal={$dari}&sampai_tanggal={$sampai}");
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));

        // Ekspor Excel (.xlsx) Laravel Excel asli
        $xlsxResp = $this->actingAs($admin)
            ->get("/admin/laporan/keuangan/export-excel?periode_type=rentang&dari_tanggal={$dari}&sampai_tanggal={$sampai}");
        $xlsxResp->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $xlsxResp->headers->get('Content-Type')
        );
    }

    public function test_w11_seeder_creates_three_roles_and_at_least_30_transactions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('role', Role::Admin)->exists());
        $this->assertTrue(User::where('role', Role::Petugas)->exists());
        $this->assertTrue(User::where('role', Role::Penyewa)->exists());
        $this->assertGreaterThanOrEqual(3, User::count());

        $this->assertGreaterThanOrEqual(30, KontrakSewa::count());
        $this->assertGreaterThanOrEqual(30, Pembayaran::count());
    }
}
