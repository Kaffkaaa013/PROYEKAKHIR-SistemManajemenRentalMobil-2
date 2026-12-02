<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('odometer_start')->nullable()->after('handover_photo');
            $table->string('fuel_level_start', 20)->nullable()->after('odometer_start');
            $table->timestamp('handover_acknowledged_at')->nullable()->after('fuel_level_start');
            $table->text('handover_dispute_note')->nullable()->after('handover_acknowledged_at');
            $table->timestamp('cancel_requested_at')->nullable()->after('handover_dispute_note');
            $table->text('cancel_request_note')->nullable()->after('cancel_requested_at');
            $table->string('cancelled_reason', 255)->nullable()->after('cancel_request_note');
        });

        Schema::table('returns', function (Blueprint $table) {
            $table->decimal('fine_amount_due', 12, 2)->default(0)->after('total_fine');
            $table->unsignedInteger('odometer_end')->nullable()->after('return_photo');
            $table->string('fuel_level_end', 20)->nullable()->after('odometer_end');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->boolean('is_visible')->default(true)->after('comment');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'odometer_start',
                'fuel_level_start',
                'handover_acknowledged_at',
                'handover_dispute_note',
                'cancel_requested_at',
                'cancel_request_note',
                'cancelled_reason',
            ]);
        });

        Schema::table('returns', function (Blueprint $table) {
            $table->dropColumn(['fine_amount_due', 'odometer_end', 'fuel_level_end']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('is_visible');
        });
    }
};
