<?php

namespace App\Models\Concerns;

use App\Enums\Field;
use Illuminate\Database\Eloquent\Builder;

/**
 * HasField — content that belongs to one portfolio field (developer, network, …).
 *
 * The `field` column defaults to 'developer' in the database, so rows created
 * without a field (and every row from before the 3-in-1 change) are Developer content.
 *
 *     Project::forField(Field::Network)->get()
 */
trait HasField
{
    public function initializeHasField(): void
    {
        $this->mergeFillable(['field']);
        $this->mergeCasts(['field' => Field::class]);
    }

    public function scopeForField(Builder $query, Field $field): Builder
    {
        return $query->where($this->qualifyColumn('field'), $field->value);
    }
}
