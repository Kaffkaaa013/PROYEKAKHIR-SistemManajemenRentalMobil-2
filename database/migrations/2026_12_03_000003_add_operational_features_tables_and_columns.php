<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_blacklisted')->default(false)->after('role');
            $table->string('blacklist_reason', 255)->nullable()->after('is_blacklisted');
            $table->timestamp('blacklisted_at')->nullable()->after('blacklist_reason');
        });

        Schema::create('admin_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 100);
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('cars', function (Blueprint $table) {
            $table->string('stnk_number', 50)->nullable()->after('description');
            $table->date('stnk_expiry')->nullable()->after('stnk_number');
            $table->date('tax_due_date')->nullable()->after('stnk_expiry');
            $table->date('insurance_expiry')->nullable()->after('tax_due_date');
            $table->date('next_service_date')->nullable()->after('insurance_expiry');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_blacklisted', 'blacklist_reason', 'blacklisted_at']);
        });

        Schema::dropIfExists('admin_activity_logs');

        Schema::table('cars', function (Blueprint $table) {
            $table->dropColumn(['stnk_number', 'stnk_expiry', 'tax_due_date', 'insurance_expiry', 'next_service_date']);
        });
    }
};
