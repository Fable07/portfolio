<?php

namespace App\Http\Controllers;

use App\Enums\Field;
use App\Models\Profile;
use App\Support\MediaRules;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * ProfileController — the site owner's profile, one record per portfolio field.
 *
 * GET returns null until that field's profile is saved once from the admin; for Developer
 * the frontend then falls back to the defaults in src/config/profile.js. Other fields are
 * hidden until their profile is saved, or while the admin hides them (see fields(), publish()).
 * Basics and social links are shared by all fields (Profile::SHARED); roles, about and
 * skills belong to one field.
 */
class ProfileController extends Controller
{
    /** Built-in icon file names shipped with the frontend, e.g. "vue-js.png" */
    private const ICON_KEY = 'regex:/^[a-z0-9-]+\.(png|svg)$/';

    // GET /api/profile  (?field=network; default developer)
    // A hidden field's profile is only returned to a signed-in admin.
    public function show(Request $request)
    {
        $profile = Profile::forField($this->field($request))->first();
        if ($profile && ! $profile->is_published && ! auth('sanctum')->check()) {
            $profile = null;
        }

        return response()->json($profile);
    }

    // GET /api/fields  → ["developer", "network", …] in menu order
    // Developer is always live (it has defaults); other fields once their profile is saved,
    // unless the admin has hidden them (PUT /api/fields/{field}).
    public function fields()
    {
        $saved = Profile::query()->where('is_published', true)->pluck('field')->map(fn (Field $field) => $field->value)->all();

        return response()->json(collect(Field::cases())
            ->filter(fn (Field $field) => $field === Field::DEFAULT || in_array($field->value, $saved, true))
            ->map(fn (Field $field) => $field->value)
            ->values());
    }

    // PUT /api/fields/{field}  { is_published: bool }  (admin)
    // Show or hide a field without touching its content. The field needs a saved profile
    // (that is what publishes it the first time); Developer, the main site, can't be hidden.
    public function publish(Request $request, string $field)
    {
        $field = Field::tryFrom($field) ?? abort(404);
        $data = $request->validate(['is_published' => ['required', 'boolean']]);

        if ($field === Field::DEFAULT && ! $data['is_published']) {
            return response()->json(['message' => 'The Developer portfolio is the main site and cannot be hidden.'], 422);
        }

        $profile = Profile::forField($field)->first()
            ?? abort(404, "Save the {$field->value} profile first — saving it publishes the field.");
        $profile->update($data);

        return response()->json($profile->fresh());
    }

    // PUT /api/profile?field=network  (whole document; default developer; saving makes the field live)
    // The shared part (Basics + social links) is copied to every field's profile.
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'handle' => ['nullable', 'string', 'max:30', 'regex:/^[a-z0-9_-]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'location' => ['nullable', 'string', 'max:120'],
            'availability' => ['nullable', 'string', 'max:80'],

            'roles' => ['nullable', 'array', 'list', 'max:6'],
            'roles.*' => ['required', 'string', 'max:80'],

            'about' => ['nullable', 'array', 'list', 'max:10'],
            'about.*' => ['required', 'string', 'max:2000'],

            ...MediaRules::one('avatar'),
            // A video avatar shows its first frame and plays on hover
            'avatar.type' => ['required_with:avatar', Rule::in(['image', 'video'])],

            'skill_groups' => ['nullable', 'array', 'list', 'max:12'],
            'skill_groups.*.title' => ['required', 'string', 'max:60'],
            'skill_groups.*.skills' => ['present', 'array', 'list', 'max:40'],
            'skill_groups.*.skills.*.name' => ['required', 'string', 'max:60'],
            'skill_groups.*.skills.*.icon' => ['nullable', 'string', 'max:80', self::ICON_KEY],
            ...MediaRules::one('skill_groups.*.skills.*.icon_media'),
            'skill_groups.*.skills.*.icon_media.type' => ['required_with:skill_groups.*.skills.*.icon_media', Rule::in(['image'])],

            'social_links' => ['nullable', 'array', 'list', 'max:15'],
            'social_links.*.label' => ['required', 'string', 'max:40'],
            // Only web and email links — blocks javascript: and other schemes
            'social_links.*.href' => ['required', 'string', 'max:500', 'regex:/^(https?:\/\/|mailto:)\S+$/i'],
            'social_links.*.icon' => ['nullable', 'string', 'max:80', self::ICON_KEY],
        ]);

        $field = $this->field($request);
        $profile = DB::transaction(function () use ($field, $data) {
            $profile = Profile::updateOrCreate(['field' => $field->value], $data);

            // One by one (not a mass update) so HasMedia deletes a replaced photo once no row uses it
            $shared = Arr::only($data, Profile::SHARED);
            Profile::query()->whereKeyNot($profile->getKey())->get()->each->update($shared);

            return $profile;
        });

        return response()->json($profile->fresh());
    }
}
