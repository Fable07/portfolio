<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use App\Support\MediaRules;
use Illuminate\Http\Request;

class ResumeController extends Controller
{
    // GET /api/resume  (?field=network; default developer)
    public function show(Request $request)
    {
        $resume = Resume::forField($this->field($request))->first();

        return response()->json($resume ?? ['pdf_url' => null, 'pdf' => null]);
    }

    // PUT /api/resume?field=network  { pdf_url } and/or { pdf: MediaItem }  (default developer)
    public function update(Request $request)
    {
        $data = $request->validate([
            'pdf_url' => ['required_without:pdf', 'nullable', 'string', 'max:255'],
            ...MediaRules::one('pdf'),
        ]);

        // A pasted URL replaces a previously uploaded PDF (its file gets cleaned up)
        if (! array_key_exists('pdf', $data)) {
            $data['pdf'] = null;
        }

        $resume = Resume::updateOrCreate(['field' => $this->field($request)->value], $data);

        return response()->json($resume->fresh());
    }
}
