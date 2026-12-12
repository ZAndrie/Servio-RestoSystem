<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->unsignedInteger('daily_stock')->nullable()->after('is_popular');
            $table->unsignedInteger('low_stock_threshold')->default(5)->after('daily_stock');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropColumn(['daily_stock', 'low_stock_threshold']);
        });
    }
};
