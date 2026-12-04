<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        try {
            if (Schema::hasTable('bookings') && ! Schema::hasColumn('bookings', 'expired_at')) {
                Artisan::call('migrate', ['--force' => true]);

                // Cadangan jika file migrasi tidak ikut ter-push ke GitHub
                if (! Schema::hasColumn('bookings', 'expired_at') && Schema::hasColumn('bookings', 'payment_deadline')) {
                    DB::statement('ALTER TABLE bookings RENAME COLUMN payment_deadline TO expired_at');
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}