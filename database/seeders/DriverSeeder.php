<?php

namespace Database\Seeders;

use App\Models\Driver;
use Illuminate\Database\Seeder;

class DriverSeeder extends Seeder
{
    public function run(): void
    {
        $drivers = [
            [
                'name' => 'Budi Santoso',
                'phone' => '081234567801',
                'license_number' => 'SIM-A-8821001',
                'status' => 'available',
                'joined_at' => now()->subMonths(12)->format('Y-m-d'),
                'notes' => 'Berpengalaman rute dalam kota & bandara.',
            ],
            [
                'name' => 'Agus Pratama',
                'phone' => '081234567802',
                'license_number' => 'SIM-A-8821002',
                'status' => 'available',
                'joined_at' => now()->subMonths(8)->format('Y-m-d'),
                'notes' => 'Menguasai rute luar kota & tol.',
            ],
            [
                'name' => 'Dedi Kurniawan',
                'phone' => '081234567803',
                'license_number' => 'SIM-B1-8821003',
                'status' => 'available',
                'joined_at' => now()->subMonths(5)->format('Y-m-d'),
                'notes' => 'Spesialis MPV & SUV keluarga.',
            ],
        ];

        foreach ($drivers as $driver) {
            Driver::firstOrCreate(
                ['license_number' => $driver['license_number']],
                $driver
            );
        }
    }
}
