<?php

namespace App\Http\Controllers;

use App\Models\Certification;
use App\Enums\Field;
use App\Support\MediaRules;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CertificationController extends Controller
{
    // GET /api/certifications  (?field=network, default developer; ?drafts=1 as admin includes unpublished)
    public function index(Request $request)
    {
        return response()->json(
            Certification::query()
                ->forField($this->field($request))
                ->when(! $this->wantsDrafts($request), fn ($query) => $query->where('is_published', true))
                ->orderBy('order')
                ->orderBy('created_at', 'desc')
                ->get()
        );
    }

    // POST /api/certifications
    public function store(Request $request)
    {
        $certification = Certification::create($this->validated($request));

        return response()->json($certification->fresh(), 201);
    }

    // PUT /api/certifications/{id}  (partial updates allowed)
    public function update(Request $request, $id)
    {
        $certification = Certification::findOrFail($id);
        $certification->update($this->validated($request, updating: true));

        return response()->json($certification->fresh());
    }

    // DELETE /api/certifications/{id}  (HasMedia deletes the badge file too)
    public function destroy($id)
    {
        Certification::findOrFail($id)->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }

    // PUT /api/certifications/reorder
    public function reorder(Request $request)
    {
        return $this->saveOrder($request, Certification::class);
    }

    private function validated(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'title' => [$updating ? 'sometimes' : 'required', 'string', 'max:255'],
            'issuer' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'string', 'max:255'],
            'credential_url' => ['nullable', 'string', 'max:255'],
            'badge_url' => ['nullable', 'string', 'max:255'],
            'order' => ['nullable', 'integer'],
            'field' => ['sometimes', Field::rule()], // changing it moves the item to another field
            'is_published' => ['sometimes', 'boolean'],
            ...MediaRules::one('badge'),
            'badge.type' => ['required_with:badge', Rule::in(['image', 'document'])], // badge image or certificate PDF
        ]);
    }
}
