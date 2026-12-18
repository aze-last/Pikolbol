<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_rentals', function (Blueprint $table): void {
            $table->timestamp('added_at')->nullable()->after('start_at');
            $table->foreignId('added_by')->nullable()->after('added_at')->constrained('users')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->after('added_by')->constrained('payments')->nullOnDelete();
        });

        Schema::table('open_play_signups', function (Blueprint $table): void {
            $table->boolean('show_name_in_open_play')->default(false)->after('guest_skill_level');
        });
    }

    public function down(): void
    {
        Schema::table('booking_rentals', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_id');
            $table->dropConstrainedForeignId('added_by');
            $table->dropColumn('added_at');
        });

        Schema::table('open_play_signups', function (Blueprint $table): void {
            $table->dropColumn('show_name_in_open_play');
        });
    }
};
