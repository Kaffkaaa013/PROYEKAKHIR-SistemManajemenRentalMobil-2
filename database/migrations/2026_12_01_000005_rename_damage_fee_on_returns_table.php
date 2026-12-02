<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            $table->renameColumn('damage_fee', 'denda_kerusakan');
        });

        Schema::table('returns', function (Blueprint $table) {
            $table->text('catatan_kerusakan')->nullable()->after('denda_kerusakan');
        });
    }

    public function down(): void
    {
        Schema::table('returns', function (Blueprint $table) {
            $table->dropColumn('catatan_kerusakan');
        });

        Schema::table('returns', function (Blueprint $table) {
            $table->renameColumn('denda_kerusakan', 'damage_fee');
        });
    }
};
