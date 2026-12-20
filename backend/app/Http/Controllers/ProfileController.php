<?php

namespace App\Http\Controllers;

use App\Enums\Field;
use App\Models\Profile;
use App\Support\MediaRules;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * ProfileController — the site owner's profile, one record per portfolio field.
 *
 * GET returns null until that field's profile is saved once from the admin; for Developer
 * the frontend then falls back to the defaults in src/config/profile.js. Other fields are
 * hidden until their profile is saved (see fields()).
 */
class ProfileController extends Controller
{
    /** Built-in icon file names shipped with the frontend, e.g. "vue-js.png" */
    private const ICON_KEY = 'regex:/^[a-z0-9-]+\.(png|svg)$/';

    // GET /api/profile  (?field=network; default developer)
    public function show(Request $request)
    {
        return response()->json(Profile::forField($this->field($request))->first());
    }

    // GET /api/fields  → ["developer", "network", …] in menu order
    // Developer is always live (it has defaults); other fields once their profile is saved.
    public function fields()
    {
        $saved = Profile::query()->pluck('field')->map(fn (Field $field) => $field->value)->all();

        return response()->json(collect(Field::cases())
            ->filter(fn (Field $field) => $field === Field::DEFAULT || in_array($field->value, $saved, true))
            ->map(fn (Field $field) => $field->value)
            ->values());
    }

    // PUT /api/profile?field=network  (whole document; default developer; saving makes the field live)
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

        $profile = Profile::updateOrCreate(['field' => $this->field($request)->value], $data);

        return response()->json($profile->fresh());
    }
}
