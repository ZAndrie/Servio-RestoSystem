<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('code', 20)->unique();
            $table->string('address', 255)->nullable();
            $table->string('contact_phone', 60)->nullable();
            $table->string('tin', 60)->nullable();
            $table->boolean('vat_enabled')->default(true);
            $table->decimal('service_charge_rate', 5, 2)->default(0.00);
            $table->string('receipt_footer', 200)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->date('last_stock_reset_date')->nullable();
            $table->timestamps();
        });

        Schema::create('branch_menu_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->decimal('price', 10, 2)->nullable();
            $table->boolean('is_available')->nullable();
            $table->unsignedInteger('daily_stock')->nullable();
            $table->unsignedInteger('default_daily_stock')->nullable();
            $table->unsignedInteger('low_stock_threshold')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'menu_item_id']);
        });

        $now = now();
        $settings = Schema::hasTable('store_settings')
            ? DB::table('store_settings')->where('id', 1)->first()
            : null;

        $defaultBranchId = DB::table('branches')->insertGetId([
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'address' => $settings->branch_address ?? null,
            'contact_phone' => $settings->contact_phone ?? null,
            'tin' => $settings->tin ?? null,
            'vat_enabled' => $settings ? (bool) $settings->vat_enabled : true,
            'service_charge_rate' => $settings->service_charge_rate ?? 0.00,
            'receipt_footer' => $settings->receipt_footer ?? 'Salamat po! Thank you for dining with us.',
            'is_active' => true,
            'is_default' => true,
            'last_stock_reset_date' => $settings->last_stock_reset_date ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('branch_id')
                ->nullable()
                ->after('created_by')
                ->constrained('branches')
                ->nullOnDelete();
        });

        Schema::table('tables', function (Blueprint $table): void {
            $table->foreignId('branch_id')
                ->nullable()
                ->after('id')
                ->constrained('branches')
                ->restrictOnDelete();
        });

        DB::table('tables')->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);

        Schema::table('tables', function (Blueprint $table): void {
            $table->dropUnique(['table_number']);
            $table->unique(['branch_id', 'table_number']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('branch_id')
                ->nullable()
                ->after('id')
                ->constrained('branches')
                ->restrictOnDelete();
        });

        DB::table('orders')->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);

        Schema::table('shift_closeouts', function (Blueprint $table): void {
            $table->foreignId('branch_id')
                ->nullable()
                ->after('id')
                ->constrained('branches')
                ->restrictOnDelete();
        });

        DB::table('shift_closeouts')->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);
    }

    public function down(): void
    {
        Schema::table('shift_closeouts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::table('tables', function (Blueprint $table): void {
            $table->dropUnique(['branch_id', 'table_number']);
            $table->dropConstrainedForeignId('branch_id');
            $table->unique('table_number');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('branch_id');
        });

        Schema::dropIfExists('branch_menu_items');
        Schema::dropIfExists('branches');
    }
};
