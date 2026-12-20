<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 3-in-1 portfolio: a field can be hidden from visitors without deleting its content.
 * profile.is_published (one profile row per field) — default true, so every existing
 * field stays public. Developer is always public (enforced by the API).
 * Additive only (shared dev/prod database, auto-migrated on deploy); no new table → no RLS step.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile', fn (Blueprint $table) => $table->boolean('is_published')->default(true));
    }

    public function down(): void
    {
        Schema::table('profile', fn (Blueprint $table) => $table->dropColumn('is_published'));
    }
};
