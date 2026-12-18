<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar_path')->nullable()->after('email');
            $table->string('pending_email')->nullable()->after('avatar_path');
            $table->string('pending_email_token', 64)->nullable()->index()->after('pending_email');
            $table->timestamp('pending_email_expires_at')->nullable()->after('pending_email_token');
            $table->text('two_factor_secret')->nullable()->after('pending_email_expires_at');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'avatar_path',
                'pending_email',
                'pending_email_token',
                'pending_email_expires_at',
                'two_factor_secret',
                'two_factor_confirmed_at',
            ]);
        });
    }
};
