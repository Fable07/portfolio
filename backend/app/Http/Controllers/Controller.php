<?php

namespace App\Http\Controllers;

use App\Enums\Field;
use App\Models\Concerns\HasField;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    /**
     * Save a new display order: PUT /api/{resource}/reorder  { order: [3, 1, 2] }
     * The first id gets order 0, the next 1, and so on.
     * For per-field content the request names the field (default developer) and every id
     * must belong to it, so reordering one field can never touch another field's items.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    protected function saveOrder(Request $request, string $model)
    {
        $ids = $request->validate([
            'order' => ['required', 'array', 'list', 'max:500'],
            'order.*' => ['integer', 'distinct'],
        ])['order'];

        if (in_array(HasField::class, class_uses_recursive($model), true)) {
            $field = $this->field($request);
            if ($model::whereKey($ids)->where('field', '!=', $field->value)->exists()) {
                throw ValidationException::withMessages(['order' => "Every item must belong to the {$field->value} field."]);
            }
        }

        foreach ($ids as $index => $id) {
            $model::whereKey($id)->update(['order' => $index]);
        }

        return response()->json(['message' => 'Reordered successfully']);
    }

    /**
     * Drafts are only included for a signed-in admin who asks for them (?drafts=1).
     * Public routes have no auth middleware, so the Sanctum guard is checked directly.
     */
    protected function wantsDrafts(Request $request): bool
    {
        return $request->boolean('drafts') && auth('sanctum')->check();
    }

    /**
     * The portfolio field a request is about (?field=network or a `field` body value).
     * Missing means Developer, so requests from before the 3-in-1 change keep working;
     * an unknown value is a 422.
     */
    protected function field(Request $request): Field
    {
        $value = $request->validate(['field' => ['sometimes', 'nullable', Field::rule()]])['field'] ?? null;

        return $value ? Field::from($value) : Field::DEFAULT;
    }
}
