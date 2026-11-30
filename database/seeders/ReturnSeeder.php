<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\CarReturn;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ReturnSeeder extends Seeder
{
    /**
     * Seed returns table.
     */
    public function run(): void
    {
        // 1. Booking (Kafka - Avanza): Selesai, tepat waktu
        $b1 = Booking::where('booking_status', 'completed')
            ->whereHas('car', fn($q) => $q->where('name', 'Avanza'))
            ->first();

        if ($b1) {
            $endDateStr = is_string($b1->end_date) ? $b1->end_date : $b1->end_date->format('Y-m-d');
            $photoPath = 'returns/return_' . $b1->id . '.jpg';
            $this->ensureDummyReturnPhoto($photoPath, 'RETURN #' . $b1->id, 'TEPAT WAKTU');

            CarReturn::updateOrCreate(
                ['booking_id' => $b1->id],
                [
                    'actual_return_date' => $endDateStr . ' 16:30:00',
                    'condition_description' => 'Mobil kembali dalam kondisi mulus, bersih, bensin full, tidak ada lecet.',
                    'late_days' => 0,
                    'late_fee' => 0.00,
                    'deposit_refunded' => $b1->deposit_amount ?? 0,
                    'return_photo' => $photoPath,
                    'return_status' => 'completed',
                ]
            );
        }

        // 2. Booking (Ahmad - Xpander): Ongoing (belum kembali)
        $b2 = Booking::where('booking_status', 'ongoing')->first();
        if ($b2) {
            CarReturn::updateOrCreate(
                ['booking_id' => $b2->id],
                [
                    'actual_return_date' => null,
                    'condition_description' => 'Mobil masih dalam masa sewa (ongoing).',
                    'late_days' => 0,
                    'late_fee' => 0.00,
                    'return_status' => 'pending',
                ]
            );
        }

        // 3. Booking (Dewi - Ertiga): Selesai, telat 1 hari
        $b5 = Booking::where('booking_status', 'completed')
            ->whereHas('car', fn($q) => $q->where('name', 'Ertiga'))
            ->first();

        if ($b5) {
            $endDateStr = is_string($b5->end_date) ? $b5->end_date : $b5->end_date->format('Y-m-d');
            $photoPath = 'returns/return_' . $b5->id . '.jpg';
            $this->ensureDummyReturnPhoto($photoPath, 'RETURN #' . $b5->id, 'TERLAMBAT 1 HARI');

            CarReturn::updateOrCreate(
                ['booking_id' => $b5->id],
                [
                    'actual_return_date' => date('Y-m-d H:i:s', strtotime($endDateStr . ' +1 day 10:00:00')),
                    'condition_description' => 'Kondisi mesin & bodi sangat baik. Terlambat 1 hari karena macet di jalur Puncak, denda disetujui penyewa.',
                    'late_days' => 1,
                    'late_fee' => 100000.00,
                    'total_fine' => 100000.00,
                    'fine_status' => 'unpaid',
                    'deposit_refunded' => 0,
                    'return_photo' => $photoPath,
                    'return_status' => 'completed',
                ]
            );
        }

        // 4. Booking (Kafka - Rush): Selesai, tepat waktu
        $b7 = Booking::where('booking_status', 'completed')
            ->whereHas('car', fn($q) => $q->where('name', 'Rush'))
            ->first();

        if ($b7) {
            $endDateStr = is_string($b7->end_date) ? $b7->end_date : $b7->end_date->format('Y-m-d');
            $photoPath = 'returns/return_' . $b7->id . '.jpg';
            $this->ensureDummyReturnPhoto($photoPath, 'RETURN #' . $b7->id, 'TEPAT WAKTU');

            CarReturn::updateOrCreate(
                ['booking_id' => $b7->id],
                [
                    'actual_return_date' => $endDateStr . ' 17:00:00',
                    'condition_description' => 'Mobil kembali prima dan bersih terawat.',
                    'late_days' => 0,
                    'late_fee' => 0.00,
                    'deposit_refunded' => $b7->deposit_amount ?? 0,
                    'return_photo' => $photoPath,
                    'return_status' => 'completed',
                ]
            );
        }
    }

    /**
     * Buat gambar foto pengembalian JPG jika belum ada.
     */
    private function ensureDummyReturnPhoto(string $relativePath, string $title, string $status): void
    {
        $storagePath = Storage::disk('public')->path($relativePath);
        $publicPath = public_path('storage/' . $relativePath);

        if (! File::exists($storagePath)) {
            File::ensureDirectoryExists(dirname($storagePath));

            if (extension_loaded('gd')) {
                $img = imagecreatetruecolor(600, 420);
                $bg = imagecolorallocate($img, 248, 250, 252);
                $navy = imagecolorallocate($img, 15, 37, 87);
                $slate = imagecolorallocate($img, 71, 85, 105);

                imagefilledrectangle($img, 0, 0, 600, 420, $bg);
                imagefilledrectangle($img, 0, 0, 600, 70, $navy);
                imagestring($img, 5, 30, 26, 'FOTO PENGEMBALIAN RENTCAR', $bg);
                imagestring($img, 5, 30, 120, $title, $navy);
                imagestring($img, 4, 30, 165, 'Status : ' . $status, $slate);
                imagejpeg($img, $storagePath, 85);
                imagedestroy($img);
            }
        }

        if (File::exists($storagePath) && ! is_link(public_path('storage')) && ! File::exists($publicPath)) {
            File::ensureDirectoryExists(dirname($publicPath));
            File::copy($storagePath, $publicPath);
        }
    }
}
