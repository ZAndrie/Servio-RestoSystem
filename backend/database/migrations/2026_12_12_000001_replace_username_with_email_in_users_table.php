<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email', 120)->nullable()->after('name');
        });

        DB::table('users')
            ->select(['id', 'username'])
            ->orderBy('id')
            ->each(function (object $row): void {
                $localPart = preg_replace('/[^a-z0-9._-]+/', '', strtolower((string) $row->username)) ?: 'staff'.$row->id;
                DB::table('users')
                    ->where('id', $row->id)
                    ->update(['email' => $localPart.'@servio.local']);
            });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('email', 120)->nullable(false)->unique()->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_username_unique');
            $table->dropColumn('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 50)->nullable()->after('name');
        });

        DB::table('users')
            ->select(['id', 'email'])
            ->orderBy('id')
            ->each(function (object $row): void {
                $prefix = strstr((string) $row->email, '@', true) ?: 'staff'.$row->id;
                $clean = substr(preg_replace('/[^a-zA-Z0-9_-]+/', '_', $prefix) ?: 'staff'.$row->id, 0, 50);
                DB::table('users')
                    ->where('id', $row->id)
                    ->update(['username' => $clean]);
            });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('username', 50)->nullable(false)->unique()->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_email_unique');
            $table->dropColumn('email');
        });
    }
};
