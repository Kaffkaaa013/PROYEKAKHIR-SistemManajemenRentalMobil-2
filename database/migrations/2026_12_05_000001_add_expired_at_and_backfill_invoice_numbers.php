<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // `payment_deadline` diganti nama menjadi `expired_at`: batas waktu auto-cancel booking pending.
        if (Schema::hasColumn('bookings', 'payment_deadline') && ! Schema::hasColumn('bookings', 'expired_at')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->renameColumn('payment_deadline', 'expired_at');
            });
        } elseif (! Schema::hasColumn('bookings', 'expired_at')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dateTime('expired_at')->nullable()->after('booking_status');
            });
        }

        // Booking lama tanpa nomor invoice (mis. dibuat oleh seeder) diberi nomor unik berbasis ID.
        DB::table('bookings')
            ->whereNull('invoice_number')
            ->orderBy('id')
            ->each(function ($row): void {
                $createdAt = $row->created_at ? \Carbon\Carbon::parse($row->created_at) : now();

                DB::table('bookings')->where('id', $row->id)->update([
                    'invoice_number' => 'INV-' . $createdAt->format('Ym') . '-' . str_pad((string) $row->id, 5, '0', STR_PAD_LEFT),
                ]);
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('bookings', 'expired_at') && ! Schema::hasColumn('bookings', 'payment_deadline')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->renameColumn('expired_at', 'payment_deadline');
            });
        }
    }
};
