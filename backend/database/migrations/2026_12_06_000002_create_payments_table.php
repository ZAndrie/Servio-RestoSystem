<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->enum('type', ['charge', 'refund'])->default('charge');
            $table->enum('payment_method', ['cash', 'gcash', 'card']);
            $table->decimal('amount', 10, 2);
            $table->decimal('tendered_amount', 10, 2);
            $table->decimal('change_amount', 10, 2)->default(0);
            $table->string('reference_no', 100)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->index();
            $table->timestamps();

            $table->index(['order_id', 'type'], 'payments_order_type_idx');
            $table->index(['type', 'paid_at'], 'payments_type_paid_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
