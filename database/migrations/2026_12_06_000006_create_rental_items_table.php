<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('stock_total')->default(0);
            $table->unsignedInteger('price_per_block_centavos');
            $table->unsignedInteger('block_minutes')->default(60);
            $table->unsignedInteger('late_fee_per_block_centavos')->default(0);
            $table->unsignedInteger('deposit_centavos')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_items');
    }
};
