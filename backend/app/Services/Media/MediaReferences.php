<?php

namespace App\Services\Media;

use App\Models\Certification;
use App\Models\Hobby;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Resume;
use Illuminate\Support\Collection;

/**
 * MediaReferences — which stored files the content currently uses.
 *
 * One file can be referenced by several rows: a profile copied from the Developer field
 * keeps the same avatar, and "Copy to field…" duplicates a project with its gallery
 * (docs/DESIGN-3IN1.md). So a file is deleted only when no row uses it any more.
 */
class MediaReferences
{
    /** Every model that stores media items (see HasMedia). */
    public const MODELS = [Project::class, Certification::class, Hobby::class, Profile::class, Resume::class];

    /** Every media item referenced by any row. */
    public static function all(): Collection
    {
        return collect(self::MODELS)->flatMap(fn (string $model) => $model::all()->flatMap->mediaItems());
    }

    /**
     * The given items minus those some row still references (same provider + key).
     * Call it after the change is saved, so the changed row's own new values count too.
     */
    public static function unused(array $items): array
    {
        if ($items === []) {
            return [];
        }

        $inUse = self::all()
            ->map(fn (array $item) => self::id($item))
            ->filter()
            ->flip();

        return array_values(array_filter($items, fn (array $item) => ! $inUse->has(self::id($item))));
    }

    private static function id(array $item): ?string
    {
        return empty($item['key']) ? null : ($item['provider'] ?? '').':'.$item['key'];
    }
}
