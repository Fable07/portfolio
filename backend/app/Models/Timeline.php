<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Timeline extends Model
{
    // Shared by every portfolio field (owner decision 2026-12-20). The `field` column from the
    // 3-in-1 migration stays (additive-only database) but is unused: always 'developer'.

    // Migration created a singular "timeline" table (Laravel would guess "timelines")
    protected $table = 'timeline';

    /**
     * Fields that can be mass assigned
     */
    protected $fillable = [
        'type',         // 'education' or 'work'
        'title',
        'institution',
        'location',
        'start_date',
        'end_date',
        'description',
        'order',
    ];
}
