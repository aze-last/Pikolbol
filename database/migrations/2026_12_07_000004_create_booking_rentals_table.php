<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_rentals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('rental_item_id')->constrained('rental_items')->restrictOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            $table->unsignedInteger('qty');
            $table->unsignedInteger('price_centavos');
            $table->unsignedInteger('deposit_centavos')->default(0);
            $table->timestamp('deposit_refunded_at')->nullable();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('due_at');
            $table->string('status');
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->unsignedInteger('late_fee_centavos')->default(0);
            $table->boolean('fee_waived')->default(false);
            $table->unsignedInteger('charge_centavos')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['rental_item_id', 'status']);
            $table->index(['status', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_rentals');
    }
};
