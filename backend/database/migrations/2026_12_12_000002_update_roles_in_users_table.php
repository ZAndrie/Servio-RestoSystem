<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'waiter', 'hostess', 'cashier', 'kitchen') NOT NULL");
            DB::table('users')->where('role', 'waiter')->update(['role' => 'hostess']);
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'hostess', 'cashier', 'kitchen') NOT NULL");

            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::table('users')->where('role', 'waiter')->update(['role' => 'hostess']);
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'hostess', 'cashier', 'kitchen'))");

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 30)->change();
        });

        DB::table('users')->where('role', 'waiter')->update(['role' => 'hostess']);

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'hostess', 'cashier', 'kitchen'])->change();
        });
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'waiter', 'hostess', 'cashier', 'kitchen') NOT NULL");
            DB::table('users')->whereIn('role', ['hostess', 'cashier'])->update(['role' => 'waiter']);
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'waiter', 'kitchen') NOT NULL");

            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::table('users')->whereIn('role', ['hostess', 'cashier'])->update(['role' => 'waiter']);
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'waiter', 'kitchen'))");

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 30)->change();
        });

        DB::table('users')->whereIn('role', ['hostess', 'cashier'])->update(['role' => 'waiter']);

        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'waiter', 'kitchen'])->change();
        });
    }
};
