<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Break circular FK between tables <-> orders before altering orders (prevents MariaDB 10.4 InnoDB crash).
        Schema::table('tables', function (Blueprint $table): void {
            $table->dropForeign(['active_order_id']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign(['table_id']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('table_id')->nullable()->change();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->enum('order_type', ['dine_in', 'takeout'])
                ->default('dine_in')
                ->after('order_ref');
            $table->string('customer_name', 100)
                ->nullable()
                ->after('table_id');
            $table->decimal('subtotal', 10, 2)
                ->default(0)
                ->after('payment_status');
            $table->enum('discount_type', ['none', 'senior', 'pwd', 'promo'])
                ->default('none')
                ->after('subtotal');
            $table->decimal('discount_amount', 10, 2)
                ->default(0)
                ->after('discount_type');
            $table->decimal('vat_amount', 10, 2)
                ->default(0)
                ->after('discount_amount');

            $table->index(['order_type', 'status'], 'orders_order_type_status_idx');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreign('table_id')
                ->references('id')
                ->on('tables')
                ->restrictOnDelete();
        });

        Schema::table('tables', function (Blueprint $table): void {
            $table->foreign('active_order_id')
                ->references('id')
                ->on('orders')
                ->nullOnDelete();
        });

        DB::table('orders')
            ->where('subtotal', 0)
            ->where('total', '>', 0)
            ->update(['subtotal' => DB::raw('total')]);
    }

    public function down(): void
    {
        Schema::table('tables', function (Blueprint $table): void {
            $table->dropForeign(['active_order_id']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_order_type_status_idx');
            $table->dropForeign(['table_id']);
            $table->dropColumn([
                'order_type',
                'customer_name',
                'subtotal',
                'discount_type',
                'discount_amount',
                'vat_amount',
            ]);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->unsignedBigInteger('table_id')->nullable(false)->change();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreign('table_id')
                ->references('id')
                ->on('tables')
                ->restrictOnDelete();
        });

        Schema::table('tables', function (Blueprint $table): void {
            $table->foreign('active_order_id')
                ->references('id')
                ->on('orders')
                ->nullOnDelete();
        });
    }
};
