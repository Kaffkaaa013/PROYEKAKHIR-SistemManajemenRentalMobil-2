<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->date('joined_at')->nullable()->after('notes');
            $table->timestamp('resigned_at')->nullable()->after('joined_at');
            $table->string('emergency_contact', 30)->nullable()->after('resigned_at');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn(['joined_at', 'resigned_at', 'emergency_contact']);
        });
    }
};
