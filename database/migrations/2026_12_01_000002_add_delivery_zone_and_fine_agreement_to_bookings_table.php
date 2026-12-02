<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // jabodetabek | luar_jabodetabek (null jika diambil di kantor)
            $table->string('delivery_area', 20)->nullable()->after('delivery_address');
            $table->string('delivery_zone', 80)->nullable()->after('delivery_area');
            // none = tanpa ongkos, fixed = tarif otomatis, pending = menunggu input Admin, confirmed = sudah diinput Admin
            $table->string('delivery_fee_status', 20)->default('none')->after('delivery_fee');
            // Tarif denda/hari yang disetujui customer saat memesan (snapshot dari mobil).
            $table->decimal('denda_per_hari', 12, 2)->nullable()->after('total_price');
            $table->timestamp('late_fee_accepted_at')->nullable()->after('terms_accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['delivery_area', 'delivery_zone', 'delivery_fee_status', 'denda_per_hari', 'late_fee_accepted_at']);
        });
    }
};
