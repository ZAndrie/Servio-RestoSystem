<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->index('created_at', 'orders_created_at_idx');
        });

        Schema::table('shift_closeouts', function (Blueprint $table): void {
            $table->index(['shift_date', 'closed_at'], 'shift_closeouts_date_closed_at_idx');
        });

        Schema::table('promos', function (Blueprint $table): void {
            $table->index('is_active', 'promos_is_active_idx');
        });
    }

    public function down(): void
    {
        Schema::table('promos', function (Blueprint $table): void {
            $table->dropIndex('promos_is_active_idx');
        });

        Schema::table('shift_closeouts', function (Blueprint $table): void {
            $table->dropIndex('shift_closeouts_date_closed_at_idx');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_created_at_idx');
        });
    }
};
