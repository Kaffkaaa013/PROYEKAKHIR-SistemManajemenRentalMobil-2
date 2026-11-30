<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        $this->syncRoleEnum(['admin', 'staff', 'customer']);

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Staff diturunkan menjadi customer agar nilai lama (admin/customer) tetap valid.
        DB::table('users')->where('role', 'staff')->update(['role' => 'customer']);

        Schema::disableForeignKeyConstraints();

        $this->syncRoleEnum(['admin', 'customer']);

        Schema::enableForeignKeyConstraints();
    }

    /**
     * enum()->change() tidak didukung grammar PostgreSQL untuk ALTER COLUMN,
     * jadi constraint check dikelola manual via raw statement.
     *
     * @param  array<int, string>  $roles
     */
    private function syncRoleEnum(array $roles): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            Schema::table('users', function (Blueprint $table) use ($roles) {
                $table->enum('role', $roles)->default('customer')->change();
            });

            return;
        }

        $in = implode(', ', array_map(fn (string $role) => "'{$role}'", $roles));

        DB::statement('ALTER TABLE "users" DROP CONSTRAINT IF EXISTS "users_role_check"');
        DB::statement('ALTER TABLE "users" ALTER COLUMN "role" TYPE varchar(255)');
        DB::statement("ALTER TABLE \"users\" ALTER COLUMN \"role\" SET DEFAULT 'customer'");
        DB::statement("ALTER TABLE \"users\" ADD CONSTRAINT \"users_role_check\" CHECK (\"role\" IN ({$in}))");
    }
};
