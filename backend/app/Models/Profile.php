<?php

namespace App\Models;

use App\Enums\Field;
use App\Models\Concerns\HasField;
use App\Models\Concerns\HasMedia;
use App\Services\Media\MediaItem;
use Illuminate\Database\Eloquent\Model;

/**
 * Profile — "about the owner" content shown on the home page, /about, the terminal and the
 * command palette; one row per portfolio field. Edited in /admin/profile.
 * A field other than Developer is public once its profile row exists and is_published is true.
 * Basics and social links are shared: every row holds the same copy (see SHARED).
 */
class Profile extends Model
{
    use HasField, HasMedia;

    /** Columns shared by all fields (Basics + Social links); saving any field updates every row. */
    public const SHARED = ['name', 'handle', 'email', 'location', 'availability', 'avatar', 'social_links'];

    protected $table = 'profile';

    protected $fillable = [
        'name', 'handle', 'email', 'location', 'availability',
        'roles', 'about', 'avatar', 'skill_groups', 'social_links',
        'is_published', // set only through PUT /api/fields/{field}, not the profile form
    ];

    protected $casts = [
        'is_published' => 'boolean', // false = field hidden from visitors (never for Developer)
        'roles' => 'array',
        'about' => 'array',
        'avatar' => 'array',
        'skill_groups' => 'array',
        'social_links' => 'array',
    ];

    protected array $mediaColumns = ['avatar', 'skill_groups'];

    /**
     * Fields visitors can open, in menu order: Developer always (it has defaults), the others
     * once their profile is saved and while the admin hasn't hidden them.
     * Used by GET /api/fields and the sitemap, so both agree.
     *
     * @return list<Field>
     */
    public static function liveFields(): array
    {
        $saved = static::query()->where('is_published', true)->pluck('field')->map(fn (Field $field) => $field->value)->all();

        return array_values(array_filter(
            Field::cases(),
            fn (Field $field) => $field === Field::DEFAULT || in_array($field->value, $saved, true),
        ));
    }

    /** Skill icons are nested inside skill_groups, so collect them for HasMedia cleanup. */
    public function mediaIn(string $column, mixed $value): array
    {
        if ($column !== 'skill_groups') {
            return MediaItem::list($value);
        }

        return collect($value ?? [])
            ->flatMap(fn ($group) => $group['skills'] ?? [])
            ->pluck('icon_media')
            ->filter(fn ($item) => is_array($item))
            ->values()
            ->all();
    }
}
