<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('court_id')->constrained('courts')->restrictOnDelete();
            $table->dateTime('slot_start');
            $table->timestamps();

            $table->unique(['court_id', 'slot_start']);
        });
    }

    public function down(): void
    {
        Schema::drop('booking_slots');
    }
};
