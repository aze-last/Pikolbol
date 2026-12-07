<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_items', function (Blueprint $table): void {
            $table->string('code')->nullable()->unique()->after('name');
        });

        $used = [];
        $items = DB::table('rental_items')->orderBy('id')->get(['id', 'name']);

        foreach ($items as $item) {
            $base = Str::slug((string) $item->name) ?: 'rental-item';
            $candidate = $base;
            $suffix = 2;

            while (in_array($candidate, $used, true)) {
                $candidate = "{$base}-{$suffix}";
                $suffix++;
            }

            $used[] = $candidate;
            DB::table('rental_items')->where('id', $item->id)->update(['code' => $candidate]);
        }
    }

    public function down(): void
    {
        Schema::table('rental_items', function (Blueprint $table): void {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
