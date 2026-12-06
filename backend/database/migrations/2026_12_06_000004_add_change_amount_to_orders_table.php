<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('change_amount', 10, 2)
                ->nullable()
                ->after('amount_paid');
        });

        DB::table('orders')
            ->whereNotNull('amount_paid')
            ->update([
                'change_amount' => DB::raw('CASE WHEN amount_paid > total THEN ROUND(amount_paid - total, 2) ELSE 0 END'),
            ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('change_amount');
        });
    }
};
