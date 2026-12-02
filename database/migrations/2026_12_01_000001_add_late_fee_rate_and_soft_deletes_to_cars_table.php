<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->decimal('denda_per_hari', 12, 2)->default(0)->after('price_per_day');
            $table->softDeletes();
        });

        // Mobil lama diberi tarif denda sesuai pengaturan sistem sebelumnya (atau Rp 100.000).
        $legacyRate = DB::table('settings')->where('key', 'late_fee_per_day')->value('value');
        DB::table('cars')->update(['denda_per_hari' => $legacyRate !== null ? (float) $legacyRate : 100000]);
    }

    public function down(): void
    {
        Schema::table('cars', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('denda_per_hari');
        });
    }
};
