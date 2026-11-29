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
                'notes' => 'Berpengalaman rute dalam kota & bandara.',
            ],
            [
                'name' => 'Agus Pratama',
                'phone' => '081234567802',
                'license_number' => 'SIM-A-8821002',
                'status' => 'available',
                'notes' => 'Menguasai rute luar kota & tol.',
            ],
            [
                'name' => 'Dedi Kurniawan',
                'phone' => '081234567803',
                'license_number' => 'SIM-B1-8821003',
                'status' => 'available',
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
