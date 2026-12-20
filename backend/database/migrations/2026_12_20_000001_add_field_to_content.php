<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 3-in-1 portfolio (docs/DESIGN-3IN1.md): content belongs to a field
 * (developer | network | security | iot — see App\Enums\Field).
 *
 * Additive only (shared dev/prod database, auto-migrated on deploy):
 *  • projects, certifications, timeline  field NOT NULL DEFAULT 'developer' — existing rows become Developer
 *                                        (timeline was later made shared: its column is unused)
 *  • profile, resume                     same, unique: one row per field
 *  • messages                            nullable: which field's page the message was sent from
 * No new tables, so the RLS SQL does not need re-running.
 */
return new class extends Migration
{
    private const LISTS = ['projects', 'certifications', 'timeline'];

    private const SINGLES = ['profile', 'resume'];

    public function up(): void
    {
        foreach (self::LISTS as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('field', 16)->default('developer');
                $table->index(['field', 'order']);
            });
        }

        foreach (self::SINGLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('field', 16)->default('developer');
                $table->unique('field');
            });
        }

        Schema::table('messages', fn (Blueprint $table) => $table->string('field', 16)->nullable());
    }

    public function down(): void
    {
        foreach (self::LISTS as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['field', 'order']);
                $table->dropColumn('field');
            });
        }

        foreach (self::SINGLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropUnique(['field']);
                $table->dropColumn('field');
            });
        }

        Schema::table('messages', fn (Blueprint $table) => $table->dropColumn('field'));
    }
};
