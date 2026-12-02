<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->decimal('fee', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $zones = [
            'Jakarta Pusat' => 50000, 'Jakarta Selatan' => 60000, 'Jakarta Barat' => 60000,
            'Jakarta Timur' => 60000, 'Jakarta Utara' => 60000,
            'Kota Tangerang' => 75000, 'Tangerang Selatan' => 75000, 'Kabupaten Tangerang' => 90000,
            'Kota Bekasi' => 75000, 'Kabupaten Bekasi' => 90000,
            'Kota Depok' => 75000, 'Kota Bogor' => 100000, 'Kabupaten Bogor' => 120000,
        ];

        foreach ($zones as $name => $fee) {
            DB::table('delivery_zones')->insert([
                'name' => $name, 'fee' => $fee, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_zones');
    }
};
