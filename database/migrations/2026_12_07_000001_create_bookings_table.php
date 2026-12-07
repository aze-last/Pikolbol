<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('public_token', 64)->unique();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->foreignId('court_id')->constrained('courts')->restrictOnDelete();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->string('status');
            $table->string('source');
            $table->unsignedInteger('total_centavos');
            $table->unsignedInteger('paid_centavos')->default(0);
            $table->text('notes')->nullable();
            $table->dateTime('hold_expires_at')->nullable();
            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->index(['court_id', 'start_at']);
            $table->index(['user_id', 'start_at']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::drop('bookings');
    }
};
