<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('open_play_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->foreignId('court_id')->constrained('courts')->restrictOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->unsignedInteger('max_players');
            $table->decimal('min_skill', 3, 1)->nullable();
            $table->decimal('max_skill', 3, 1)->nullable();
            $table->unsignedInteger('price_per_player_centavos')->default(0);
            $table->string('status')->default('scheduled');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'start_at']);
        });

        Schema::create('open_play_signups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('session_id')->constrained('open_play_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->default('joined');
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->unsignedInteger('paid_centavos')->default(0);
            $table->timestamps();

            $table->unique(['session_id', 'user_id']);
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dateTime('reminder_sent_at')->nullable()->after('cancelled_at');
            $table->dateTime('hold_reminder_sent_at')->nullable()->after('reminder_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn(['reminder_sent_at', 'hold_reminder_sent_at']);
        });

        Schema::dropIfExists('open_play_signups');
        Schema::dropIfExists('open_play_sessions');
    }
};
