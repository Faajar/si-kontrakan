<?php

use App\Enums\StatusUnit;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\KalenderSewaController;
use App\Http\Controllers\Admin\KontrakController;
use App\Http\Controllers\Admin\LaporanKeuanganController;
use App\Http\Controllers\Admin\LokasiController;
use App\Http\Controllers\Admin\PembayaranController as AdminPembayaranController;
use App\Http\Controllers\Admin\PengeluaranController;
use App\Http\Controllers\Admin\PenyewaController;
use App\Http\Controllers\Admin\PerbaikanController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\Penyewa\KerusakanController;
use App\Http\Controllers\Penyewa\PembayaranController as PenyewaPembayaranController;
use App\Http\Controllers\Penyewa\PengajuanKontrakController;
use App\Http\Controllers\Penyewa\UnitKatalogController;
use App\Http\Controllers\ProfileController;
use App\Models\Lokasi;
use App\Models\Unit;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    $hasTables = Schema::hasTable('unit') && Schema::hasTable('lokasi');

    return view('welcome', [
        'unitTersedia' => $hasTables
            ? Unit::with('lokasi')->where('status', StatusUnit::Kosong)->orderBy('tarif_bulanan')->get()
            : collect(),
        'totalUnit' => $hasTables ? Unit::count() : 0,
        'totalLokasi' => $hasTables ? Lokasi::count() : 0,
    ]);
});

Route::middleware('auth')->group(function () {
    // Satu URL dashboard, tampilannya menyesuaikan peran: Pemilik (admin), Pengelola (petugas), atau Penyewa.
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Notifikasi perubahan status transaksi (P2)
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::post('/notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Modul khusus Pemilik Kontrakan (Admin utama): master lokasi, mutasi unit, kas umum, laporan keuangan, kelola user & log.
// Didaftarkan lebih dulu agar rute spesifik seperti /admin/unit/create terproteksi role:admin (403 bagi petugas).
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('lokasi', LokasiController::class)->parameters(['lokasi' => 'lokasi']);
    Route::resource('unit', UnitController::class)->except(['index', 'show']);

    // Pengeluaran operasional umum pemilik
    Route::resource('pengeluaran', PengeluaranController::class)->parameters(['pengeluaran' => 'pengeluaran'])->except(['show']);

    // Laporan Keuangan, PDF (Dompdf), & Excel (Laravel Excel)
    Route::get('laporan/keuangan', [LaporanKeuanganController::class, 'index'])->name('laporan.keuangan');
    Route::get('laporan/keuangan/pdf', [LaporanKeuanganController::class, 'pdf'])->name('laporan.keuangan.pdf');
    Route::get('laporan/keuangan/download-pdf', [LaporanKeuanganController::class, 'downloadPdf'])->name('laporan.keuangan.download-pdf');
    Route::get('laporan/keuangan/export-excel', [LaporanKeuanganController::class, 'exportExcel'])->name('laporan.keuangan.export-excel');
    Route::get('laporan/keuangan/export-csv', [LaporanKeuanganController::class, 'exportCsv'])->name('laporan.keuangan.export-csv');

    // Kelola Pengguna (W3) & Log Aktivitas (P3)
    Route::resource('users', UserController::class)->parameters(['users' => 'user'])->except(['show', 'destroy']);
    Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
    Route::get('log-aktivitas', [ActivityLogController::class, 'index'])->name('logs.index');
});

// Modul Operasional Staf: dapat diakses Pemilik (admin) dan Pengelola (petugas); aksi hapus tetap dibatasi Policy hanya admin.
Route::middleware(['auth', 'role:admin,petugas'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('unit', UnitController::class)->only(['index', 'show']);

    Route::resource('penyewa', PenyewaController::class)->parameters(['penyewa' => 'penyewa']);
    Route::get('penyewa/{penyewa}/ktp', [PenyewaController::class, 'ktp'])->name('penyewa.ktp');

    Route::resource('kontrak', KontrakController::class)->parameters(['kontrak' => 'kontrak']);
    Route::post('kontrak/{kontrak}/setujui', [KontrakController::class, 'setujui'])->name('kontrak.setujui');
    Route::post('kontrak/{kontrak}/tolak', [KontrakController::class, 'tolak'])->name('kontrak.tolak');
    Route::post('kontrak/{kontrak}/selesai', [KontrakController::class, 'selesai'])->name('kontrak.selesai');
    Route::get('kontrak/{kontrak}/perjanjian', [KontrakController::class, 'perjanjian'])->name('kontrak.perjanjian');

    Route::resource('pembayaran', AdminPembayaranController::class)->parameters(['pembayaran' => 'pembayaran'])->except(['edit', 'update']);
    Route::post('pembayaran/{pembayaran}/verifikasi', [AdminPembayaranController::class, 'verifikasi'])->name('pembayaran.verifikasi');
    Route::post('pembayaran/{pembayaran}/tolak-bukti', [AdminPembayaranController::class, 'tolakBukti'])->name('pembayaran.tolak-bukti');
    Route::post('pembayaran/{pembayaran}/batalkan-lunas', [AdminPembayaranController::class, 'batalkanLunas'])->name('pembayaran.batalkan-lunas');
    Route::get('pembayaran/{pembayaran}/bukti', [AdminPembayaranController::class, 'bukti'])->name('pembayaran.bukti');

    Route::resource('perbaikan', PerbaikanController::class)->parameters(['perbaikan' => 'perbaikan']);
    Route::post('perbaikan/{perbaikan}/status', [PerbaikanController::class, 'ubahStatus'])->name('perbaikan.status');
    Route::post('perbaikan/{perbaikan}/biaya', [PerbaikanController::class, 'tambahBiaya'])->name('perbaikan.biaya.store');
    Route::delete('perbaikan/{perbaikan}/biaya/{pengeluaran}', [PerbaikanController::class, 'hapusBiaya'])->name('perbaikan.biaya.destroy');
    Route::get('perbaikan/{perbaikan}/foto', [PerbaikanController::class, 'foto'])->name('perbaikan.foto');

    // Kalender Sewa & Jatuh Tempo
    Route::get('kalender', [KalenderSewaController::class, 'index'])->name('kalender.index');
});

// Modul Penyewa: katalog informasi unit, pengajuan kontrak, pembayaran, kerusakan & dokumen pribadi.
Route::middleware(['auth', 'role:penyewa'])->prefix('penyewa')->name('penyewa.')->group(function () {
    Route::get('unit', [UnitKatalogController::class, 'index'])->name('unit.index');

    Route::get('pengajuan', [PengajuanKontrakController::class, 'create'])->name('pengajuan.create');
    Route::post('pengajuan', [PengajuanKontrakController::class, 'store'])->name('pengajuan.store');
    Route::get('ktp', [PengajuanKontrakController::class, 'ktp'])->name('ktp');
    Route::get('kontrak/{kontrak}/perjanjian', [PengajuanKontrakController::class, 'perjanjian'])->name('kontrak.perjanjian');

    Route::get('pembayaran', [PenyewaPembayaranController::class, 'index'])->name('pembayaran.index');
    Route::post('pembayaran/{pembayaran}/bukti', [PenyewaPembayaranController::class, 'unggah'])->name('pembayaran.unggah');
    Route::get('pembayaran/{pembayaran}/bukti', [PenyewaPembayaranController::class, 'bukti'])->name('pembayaran.bukti');

    Route::get('kerusakan', [KerusakanController::class, 'index'])->name('kerusakan.index');
    Route::post('kerusakan', [KerusakanController::class, 'store'])->name('kerusakan.store');
    Route::get('kerusakan/{perbaikan}/foto', [KerusakanController::class, 'foto'])->name('kerusakan.foto');
});

require __DIR__.'/auth.php';
