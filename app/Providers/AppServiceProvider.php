<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Formulir pendaftaran publik: maksimal 5 kiriman per menit untuk nomor WA yang sama, dan 30 per menit
        // per IP. Banyak orang tua bisa berbagi satu IP (jaringan seluler/wifi sekolah), jadi batas IP dibuat longgar.
        RateLimiter::for('registration', fn (Request $request) => [
            Limit::perMinute(5)->by('wa:'.$request->ip().'|'.preg_replace('/\D+/', '', is_string($wa = $request->input('parent_whatsapp')) ? $wa : '')),
            Limit::perMinute(30)->by('ip:'.$request->ip()),
        ]);
    }
}
