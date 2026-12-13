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
            $table->boolean('is_owner')
                ->default(false)
                ->after('role')
                ->index('users_is_owner_idx');
            $table->foreignId('created_by')
                ->nullable()
                ->after('must_change_password')
                ->constrained('users')
                ->nullOnDelete();
        });

        // Promote the earliest existing admin to System Admin (Owner) if one already exists.
        $firstAdminId = DB::table('users')
            ->where('role', 'admin')
            ->orderBy('id')
            ->value('id');

        if ($firstAdminId !== null) {
            DB::table('users')
                ->where('id', $firstAdminId)
                ->update(['is_owner' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
            $table->dropIndex('users_is_owner_idx');
            $table->dropColumn(['is_owner', 'created_by']);
        });
    }
};
