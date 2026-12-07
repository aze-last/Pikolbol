<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('court_id')->nullable()->constrained('courts')->nullOnDelete();
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->string('start_time', 5);
            $table->string('end_time', 5);
            $table->unsignedInteger('price_per_hour_centavos');
            $table->integer('priority')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_rules');
    }
};
