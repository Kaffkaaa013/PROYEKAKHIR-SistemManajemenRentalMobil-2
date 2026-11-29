<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('bookings', 'driver_id')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->foreignId('driver_id')->nullable()->after('car_id')->constrained('drivers')->nullOnDelete();
                $table->enum('pickup_type', ['office', 'delivery'])->default('office')->after('with_driver');
                $table->string('pickup_location', 150)->nullable()->after('pickup_type');
                $table->text('delivery_address')->nullable()->after('pickup_location');
                $table->decimal('deposit_amount', 12, 2)->default(0)->after('total_price');
                $table->enum('deposit_status', ['unpaid', 'held', 'refunded', 'forfeited'])->default('unpaid')->after('deposit_amount');
                $table->string('ktp_image')->nullable()->after('deposit_status');
                $table->string('sim_image')->nullable()->after('ktp_image');
                $table->string('handover_photo')->nullable()->after('sim_image');
            });
        }

        if (! Schema::hasColumn('returns', 'return_photo')) {
            Schema::table('returns', function (Blueprint $table) {
                $table->string('return_photo')->nullable()->after('return_status');
                $table->decimal('deposit_refunded', 12, 2)->default(0)->after('fine_status');
            });
        }
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('driver_id');
            $table->dropColumn([
                'pickup_type',
                'pickup_location',
                'delivery_address',
                'deposit_amount',
                'deposit_status',
                'ktp_image',
                'sim_image',
                'handover_photo',
            ]);
        });

        Schema::table('returns', function (Blueprint $table) {
            $table->dropColumn(['return_photo', 'deposit_refunded']);
        });
    }
};
