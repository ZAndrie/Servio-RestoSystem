<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('restaurant_name', 120)->default('Servio Kitchen');
            $table->string('tagline', 160)->nullable()->default('Home-Style Filipino Dining');
            $table->string('branch_address', 255)->nullable();
            $table->string('contact_phone', 60)->nullable();
            $table->string('tin', 60)->nullable();
            $table->string('receipt_footer', 200)->default('Salamat po! Thank you for dining with us.');
            $table->boolean('vat_enabled')->default(true);
            $table->decimal('service_charge_rate', 5, 2)->default(0.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
    }
};
