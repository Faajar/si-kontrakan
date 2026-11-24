<?php

use App\Http\Controllers\Admin\KontrakController;
use App\Http\Controllers\Admin\LokasiController;
use App\Http\Controllers\Admin\PenyewaController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Penyewa\PengajuanKontrakController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('welcome');
});

Route::middleware('auth')->group(function () {
    // Satu URL dashboard, isinya beda untuk pemilik dan penyewa.
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Modul manajerial: hanya pemilik kontrakan.
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('lokasi', LokasiController::class)->parameters(['lokasi' => 'lokasi']);
    Route::resource('unit', UnitController::class);

    Route::resource('penyewa', PenyewaController::class)->parameters(['penyewa' => 'penyewa']);
    Route::get('penyewa/{penyewa}/ktp', [PenyewaController::class, 'ktp'])->name('penyewa.ktp');

    Route::resource('kontrak', KontrakController::class)->parameters(['kontrak' => 'kontrak']);
    Route::post('kontrak/{kontrak}/setujui', [KontrakController::class, 'setujui'])->name('kontrak.setujui');
    Route::post('kontrak/{kontrak}/tolak', [KontrakController::class, 'tolak'])->name('kontrak.tolak');
    Route::post('kontrak/{kontrak}/selesai', [KontrakController::class, 'selesai'])->name('kontrak.selesai');
    Route::get('kontrak/{kontrak}/perjanjian', [KontrakController::class, 'perjanjian'])->name('kontrak.perjanjian');
});

// Modul penyewa: pengajuan kontrak & dokumen pribadi.
Route::middleware(['auth', 'role:penyewa'])->prefix('penyewa')->name('penyewa.')->group(function () {
    Route::get('pengajuan', [PengajuanKontrakController::class, 'create'])->name('pengajuan.create');
    Route::post('pengajuan', [PengajuanKontrakController::class, 'store'])->name('pengajuan.store');
    Route::get('ktp', [PengajuanKontrakController::class, 'ktp'])->name('ktp');
    Route::get('kontrak/{kontrak}/perjanjian', [PengajuanKontrakController::class, 'perjanjian'])->name('kontrak.perjanjian');
});

require __DIR__.'/auth.php';
