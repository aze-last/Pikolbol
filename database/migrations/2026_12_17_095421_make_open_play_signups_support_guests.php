<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('open_play_signups', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('guest_name', 120)->nullable()->after('user_id');
            $table->string('guest_phone', 30)->nullable()->after('guest_name');
            $table->decimal('guest_skill_level', 3, 1)->nullable()->after('guest_phone');

            $table->unique(['session_id', 'guest_phone']);
        });
    }

    public function down(): void
    {
        Schema::table('open_play_signups', function (Blueprint $table): void {
            $table->dropUnique(['session_id', 'guest_phone']);
            $table->dropColumn(['guest_name', 'guest_phone', 'guest_skill_level']);
        });
    }
};
