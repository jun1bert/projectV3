<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ConsentTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::with('consentTemplate')->orderBy('category')->orderBy('name')->get();
        $categories = $services->pluck('category')->filter()->unique()->values();
        $consentTemplates = $this->bladeForms($services);

        return view('services.index', compact('services', 'categories', 'consentTemplates'));
    }

    public function previewConsentForm(string $key)
    {
        $form = config("consent-forms.{$key}");
        abort_unless($form && view()->exists($form['view']), 404);

        return view('services.consent-preview', compact('key', 'form'));
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'duration' => 'nullable|integer|min:1',
            'session_count' => 'required|integer|min:1|max:100',
            'description' => 'nullable|string',
            'requires_consent' => 'nullable|boolean',
            'consent_template_id' => 'nullable|required_if:requires_consent,1|exists:consent_templates,id',
        ]);

        Service::create([
            'name' => $request->name,
            'category' => $request->category,
            'price' => $request->price,
            'duration' => $request->duration,
            'session_count' => $request->session_count,
            'description' => $request->description,
            'requires_consent' => $request->boolean('requires_consent'),
            'consent_template_id' => $request->boolean('requires_consent') ? $request->consent_template_id : null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Service created.');
    }

    public function update(Request $request, $id)
    {
        $this->authorizeAdmin();

        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'duration' => 'nullable|integer|min:1',
            'session_count' => 'required|integer|min:1|max:100',
            'description' => 'nullable|string',
            'requires_consent' => 'nullable|boolean',
            'consent_template_id' => 'nullable|required_if:requires_consent,1|exists:consent_templates,id',
            'is_active' => 'nullable|boolean',
        ]);

        $service = Service::findOrFail($id);

        $service->update([
            'name' => $request->name,
            'category' => $request->category,
            'price' => $request->price,
            'duration' => $request->duration,
            'session_count' => $request->session_count,
            'description' => $request->description,
            'requires_consent' => $request->boolean('requires_consent'),
            'consent_template_id' => $request->boolean('requires_consent') ? $request->consent_template_id : null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Service updated.');
    }

    public function destroy($id)
    {
        $this->authorizeAdmin();

        $service = Service::findOrFail($id);

        $service->delete();

        return back()->with('success', 'Service deleted.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'management']), 403);
    }

    private function bladeForms($services)
    {
        return ConsentTemplate::whereNotNull('form_key')->withCount('services')->orderBy('name')->get();
    }
}
