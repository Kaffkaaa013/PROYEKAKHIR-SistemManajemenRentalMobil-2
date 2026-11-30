<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Car;
use App\Models\Driver;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    /**
     * Seed bookings table with realistic multi-status rental bookings.
     */
    public function run(): void
    {
        $kafka = User::where('email', 'fio@gmail.com')->first();
        $ahmad = User::where('email', 'rizki@gmail.com')->first();
        $budi  = User::where('email', 'budi.santoso@gmail.com')->first();
        $siti  = User::where('email', 'siti.nur@gmail.com')->first();
        $dewi  = User::where('email', 'dewi.lestari@gmail.com')->first();
        $hendra = User::where('email', 'hendra.wijaya@gmail.com')->first();

        $avanza   = Car::where('name', 'Avanza')->first();
        $xpander  = Car::where('name', 'Xpander')->first();
        $fortuner = Car::where('name', 'Fortuner')->first();
        $brio     = Car::where('name', 'Brio')->first();
        $ertiga   = Car::where('name', 'Ertiga')->first();
        $jazz     = Car::where('name', 'Jazz')->first();
        $rush     = Car::where('name', 'Rush')->first();

        $driver1 = Driver::where('license_number', 'SIM-A-8821001')->first();
        $driver2 = Driver::where('license_number', 'SIM-A-8821002')->first();
        $driver3 = Driver::where('license_number', 'SIM-B1-8821003')->first();

        $depositAmount = (float) Setting::get('deposit_amount', 300000);
        $deliveryFee = (float) Setting::get('delivery_fee', 50000);
        $driverFeePerDay = (float) Setting::get('driver_fee_per_day', 150000);

        $bookings = [
            // 1. Selesai (Completed): Kafka sewa Avanza (lepas kunci, ambil di kantor, deposit refunded)
            [
                'user_id' => $kafka->id,
                'car_id' => $avanza->id,
                'start_date' => now()->subDays(6)->format('Y-m-d'),
                'end_date' => now()->subDays(3)->format('Y-m-d'),
                'total_days' => 3,
                'with_driver' => false,
                'driver_id' => null,
                'driver_fee' => 0,
                'pickup_type' => 'office',
                'pickup_location' => 'Kantor Pusat RentCar Jakarta',
                'delivery_address' => null,
                'delivery_fee' => 0,
                'total_price' => 3 * $avanza->price_per_day,
                'deposit_amount' => $depositAmount,
                'deposit_status' => 'refunded',
                'booking_status' => 'completed',
                'notes' => 'Tolong siapkan mobil bersih untuk liburan keluarga ke Bandung.',
            ],
            // 2. Sedang Berlangsung (Ongoing): Ahmad sewa Xpander (pakai driver + antar ke alamat, deposit held)
            [
                'user_id' => $ahmad->id,
                'car_id' => $xpander->id,
                'start_date' => now()->subDays(1)->format('Y-m-d'),
                'end_date' => now()->addDays(2)->format('Y-m-d'),
                'total_days' => 3,
                'with_driver' => true,
                'driver_id' => $driver1?->id,
                'driver_fee' => 3 * $driverFeePerDay,
                'pickup_type' => 'delivery',
                'pickup_location' => 'Antar ke Alamat',
                'delivery_address' => 'Jl. Sudirman Kav. 52-53, Jakarta Selatan',
                'delivery_fee' => $deliveryFee,
                'total_price' => (3 * $xpander->price_per_day) + (3 * $driverFeePerDay) + $deliveryFee,
                'deposit_amount' => $depositAmount,
                'deposit_status' => 'held',
                'booking_status' => 'ongoing',
                'notes' => 'Perjalanan dinas ke Yogyakarta, butuh nota perusahaan.',
            ],
            // 3. Disetujui (Confirmed): Budi sewa Fortuner (pakai driver + antar ke bandara, deposit held)
            [
                'user_id' => $budi->id,
                'car_id' => $fortuner->id,
                'start_date' => now()->addDays(2)->format('Y-m-d'),
                'end_date' => now()->addDays(4)->format('Y-m-d'),
                'total_days' => 2,
                'with_driver' => true,
                'driver_id' => $driver2?->id,
                'driver_fee' => 2 * $driverFeePerDay,
                'pickup_type' => 'delivery',
                'pickup_location' => 'Bandara Soekarno-Hatta Terminal 3',
                'delivery_address' => 'Bandara Soekarno-Hatta Terminal 3, Tangerang',
                'delivery_fee' => $deliveryFee,
                'total_price' => (2 * $fortuner->price_per_day) + (2 * $driverFeePerDay) + $deliveryFee,
                'deposit_amount' => $depositAmount,
                'deposit_status' => 'held',
                'booking_status' => 'confirmed',
                'notes' => 'Penjemputan di Bandara Soekarno-Hatta Terminal 3.',
            ],
            // 4. Menunggu Pembayaran (Pending): Siti sewa Brio (lepas kunci, deposit unpaid)
            [
                'user_id' => $siti->id,
                'car_id' => $brio->id,
                'start_date' => now()->addDays(3)->format('Y-m-d'),
                'end_date' => now()->addDays(5)->format('Y-m-d'),
                'total_days' => 2,
                'with_driver' => false,
                'driver_id' => null,
                'driver_fee' => 0,
                'pickup_type' => 'office',
                'pickup_location' => 'Kantor Pusat RentCar Jakarta',
                'delivery_address' => null,
                'delivery_fee' => 0,
                'total_price' => 2 * $brio->price_per_day,
                'deposit_amount' => $depositAmount,
                'deposit_status' => 'unpaid',
                'booking_status' => 'pending',
                'notes' => 'Sewa lepas kunci untuk keperluan pribadi.',
            ],
            // 5. Selesai Terlambat (Completed): Dewi sewa Ertiga (antar ke alamat, deposit forfeited)
            [
                'user_id' => $dewi->id,
                'car_id' => $ertiga->id,
                'start_date' => now()->subDays(8)->format('Y-m-d'),
                'end_date' => now()->subDays(5)->format('Y-m-d'),
                'total_days' => 3,
                'with_driver' => false,
                'driver_id' => null,
                'driver_fee' => 0,
                'pickup_type' => 'delivery',
                'pickup_location' => 'Antar ke Alamat',
                'delivery_address' => 'Jl. Pajajaran No. 88, Bogor',
                'delivery_fee' => $deliveryFee,
                'total_price' => (3 * $ertiga->price_per_day) + $deliveryFee,
                'deposit_amount' => $depositAmount,
                'deposit_status' => 'forfeited',
                'booking_status' => 'completed',
                'notes' => 'Acara pernikahan keluarga di Bogor.',
            ],
            // 6. Dibatalkan (Cancelled): Hendra sewa Jazz
            [
                'user_id' => $hendra->id,
                'car_id' => $jazz->id,
                'start_date' => now()->subDays(3)->format('Y-m-d'),
                'end_date' => now()->subDays(1)->format('Y-m-d'),
                'total_days' => 2,
                'with_driver' => false,
                'driver_id' => null,
                'driver_fee' => 0,
                'pickup_type' => 'office',
                'pickup_location' => 'Kantor Pusat RentCar Jakarta',
                'delivery_address' => null,
                'delivery_fee' => 0,
                'total_price' => 2 * $jazz->price_per_day,
                'deposit_amount' => $depositAmount,
                'deposit_status' => 'unpaid',
                'booking_status' => 'cancelled',
                'notes' => 'Jadwal kunjungan mendadak dibatalkan oleh pihak klien.',
            ],
            // 7. Selesai (Completed): Kafka sewa Rush (pakai driver, ambil di kantor, deposit refunded)
            [
                'user_id' => $kafka->id,
                'car_id' => $rush->id,
                'start_date' => now()->subDays(12)->format('Y-m-d'),
                'end_date' => now()->subDays(10)->format('Y-m-d'),
                'total_days' => 2,
                'with_driver' => true,
                'driver_id' => $driver3?->id,
                'driver_fee' => 2 * $driverFeePerDay,
                'pickup_type' => 'office',
                'pickup_location' => 'Kantor Pusat RentCar Jakarta',
                'delivery_address' => null,
                'delivery_fee' => 0,
                'total_price' => (2 * $rush->price_per_day) + (2 * $driverFeePerDay),
                'deposit_amount' => $depositAmount,
                'deposit_status' => 'refunded',
                'booking_status' => 'completed',
                'notes' => 'Perjalanan wisata ke Pantai Anyer.',
            ],
        ];

        foreach ($bookings as $data) {
            Booking::updateOrCreate(
                [
                    'user_id' => $data['user_id'],
                    'car_id' => $data['car_id'],
                    'start_date' => $data['start_date'],
                ],
                $data
            );
        }
    }
}
