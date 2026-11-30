<?php

use App\Models\Booking;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batalkan otomatis booking pending yang melewati tenggat pembayaran.
Artisan::command('bookings:expire', function () {
    $count = Booking::expireOverdue();
    $this->info("{$count} booking melewati tenggat bayar dan dibatalkan.");
})->purpose('Batalkan booking yang melewati tenggat pembayaran');

Schedule::command('bookings:expire')->everyMinute();

// Unggah semua file di storage/app/public (foto mobil seed dll) ke disk S3
// (Supabase Storage). Jalankan sekali dari lokal dengan env AWS_* terisi:
//   php artisan storage:sync-to-s3
Artisan::command('storage:sync-to-s3', function () {
    $files = collect(Storage::disk('public')->allFiles())
        ->reject(fn (string $file) => str_ends_with($file, '.gitignore'))
        ->values();

    if ($files->isEmpty()) {
        $this->info('Tidak ada file untuk diunggah.');

        return;
    }

    $bar = $this->output->createProgressBar($files->count());
    foreach ($files as $file) {
        Storage::disk('s3')->put($file, Storage::disk('public')->get($file), 'public');
        $bar->advance();
    }
    $bar->finish();
    $this->newLine();
    $this->info("{$files->count()} file berhasil diunggah ke disk S3.");
})->purpose('Sinkronkan storage/app/public ke disk S3 (Supabase Storage)');
