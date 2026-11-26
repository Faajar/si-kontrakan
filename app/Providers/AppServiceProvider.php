<?php

namespace App\Providers;

use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPerbaikan;
use App\Models\KontrakSewa;
use App\Models\Pembayaran;
use App\Models\Perbaikan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer(['layouts.navigation', 'layouts.app'], function ($view) {
            if (! auth()->check()) {
                return;
            }

            $user = auth()->user();
            $shared = [];

            if (Schema::hasTable('notifications')) {
                $shared['navNotifikasiBelumDibaca'] = $user->unreadNotifications()->count();
            }

            if ($user->isStaff() && Schema::hasTable('pembayaran') && Schema::hasTable('kontrak_sewa') && Schema::hasTable('perbaikan')) {
                $shared['navMenungguVerifikasi'] = Pembayaran::where('status', StatusPembayaran::Nunggak)->whereNotNull('bukti_bayar')->count();
                $shared['navPengajuanKontrak'] = KontrakSewa::where('status', StatusKontrak::Diajukan)->count();
                $shared['navLaporanKerusakan'] = Perbaikan::where('status', StatusPerbaikan::Dilaporkan)->count();
            }

            if ($shared !== []) {
                $view->with($shared);
            }
        });
    }
}
