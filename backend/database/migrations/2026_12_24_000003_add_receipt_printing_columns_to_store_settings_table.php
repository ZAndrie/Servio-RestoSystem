<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('store_settings', 'receipt_print_mode')) {
                $table->string('receipt_print_mode', 24)->default('browser')->after('service_charge_rate');
            }
            if (! Schema::hasColumn('store_settings', 'auto_print_receipt')) {
                $table->boolean('auto_print_receipt')->default(false)->after('receipt_print_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $table): void {
            $columnsToDrop = [];
            if (Schema::hasColumn('store_settings', 'auto_print_receipt')) {
                $columnsToDrop[] = 'auto_print_receipt';
            }
            if (Schema::hasColumn('store_settings', 'receipt_print_mode')) {
                $columnsToDrop[] = 'receipt_print_mode';
            }
            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
