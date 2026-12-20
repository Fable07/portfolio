<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 3-in-1 portfolio: the profile's Basics (name, handle, email, location, availability, photo)
 * and Social links are now shared by every field; Roles, About and Skills stay per field.
 * The API keeps every profile row's shared columns in sync on save (Profile::SHARED); this
 * one-time step brings the existing rows in line with the Developer profile.
 * Data only, no schema change: copies Developer's values into the other fields' rows.
 * down() is a no-op (the old per-field values were blank or copies of Developer's).
 */
return new class extends Migration
{
    private const SHARED = ['name', 'handle', 'email', 'location', 'availability', 'avatar', 'social_links'];

    public function up(): void
    {
        $developer = DB::table('profile')->where('field', 'developer')->first(self::SHARED);
        if (! $developer) {
            return; // Developer never saved: nothing to share yet
        }

        DB::table('profile')->where('field', '!=', 'developer')->update((array) $developer);
    }

    public function down(): void
    {
        //
    }
};
