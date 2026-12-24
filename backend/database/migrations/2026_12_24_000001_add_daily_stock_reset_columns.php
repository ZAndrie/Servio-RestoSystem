<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->unsignedInteger('default_daily_stock')->nullable()->after('daily_stock');
        });

        Schema::table('store_settings', function (Blueprint $table): void {
            $table->date('last_stock_reset_date')->nullable()->after('service_charge_rate');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table): void {
            $table->dropColumn('default_daily_stock');
        });

        Schema::table('store_settings', function (Blueprint $table): void {
            $table->dropColumn('last_stock_reset_date');
        });
    }
};
