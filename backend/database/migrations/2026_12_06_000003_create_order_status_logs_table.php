<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamp('changed_at');

            $table->index(['order_id', 'changed_at'], 'order_status_logs_order_changed_at_idx');
            $table->index(['to_status', 'changed_at'], 'order_status_logs_status_changed_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');
    }
};
