<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_closeouts', function (Blueprint $table): void {
            $table->id();
            $table->date('shift_date');
            $table->foreignId('closed_by')->constrained('users')->restrictOnDelete();
            $table->decimal('opening_float', 10, 2)->default(0.00);
            $table->decimal('expected_cash', 10, 2)->default(0.00);
            $table->decimal('actual_cash', 10, 2)->default(0.00);
            $table->decimal('cash_variance', 10, 2)->default(0.00);
            $table->decimal('expected_gcash', 10, 2)->default(0.00);
            $table->decimal('expected_card', 10, 2)->default(0.00);
            $table->decimal('gross_sales', 10, 2)->default(0.00);
            $table->decimal('discounts_total', 10, 2)->default(0.00);
            $table->decimal('refunds_total', 10, 2)->default(0.00);
            $table->decimal('net_sales', 10, 2)->default(0.00);
            $table->unsignedInteger('order_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('closed_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_closeouts');
    }
};
