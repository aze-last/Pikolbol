<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone')->unique()->after('name');
            $table->string('email')->nullable()->change();
            $table->string('role')->default('player')->after('password');
            $table->string('skill_level')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('skill_level');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['phone']);
            $table->dropColumn(['phone', 'role', 'skill_level', 'is_active']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
