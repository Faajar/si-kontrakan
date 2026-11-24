<?php

namespace App\Providers;

use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPerbaikan;
use App\Models\KontrakSewa;
use App\Models\Pembayaran;
use App\Models\Perbaikan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.navigation', function ($view) {
            if (auth()->check() && auth()->user()->isAdmin()) {
                if (Schema::hasTable('pembayaran') && Schema::hasTable('kontrak_sewa') && Schema::hasTable('perbaikan')) {
                    $view->with([
                        'navMenungguVerifikasi' => Pembayaran::where('status', StatusPembayaran::Nunggak)->whereNotNull('bukti_bayar')->count(),
                        'navPengajuanKontrak' => KontrakSewa::where('status', StatusKontrak::Diajukan)->count(),
                        'navLaporanKerusakan' => Perbaikan::where('status', StatusPerbaikan::Dilaporkan)->count(),
                    ]);
                }
            }
        });
    }
}
