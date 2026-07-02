<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ConsentTemplate;
use App\Models\ConsentForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::with('consentTemplate')->orderBy('category')->orderBy('name')->get();
        $categories = $services->pluck('category')->filter()->unique()->values();
        $consentTemplates = ConsentTemplate::withCount('services')->orderBy('name')->get();

        return view('services.index', compact('services', 'categories', 'consentTemplates'));
    }

    public function consentTemplates()
    {
        $services = Service::orderBy('category')->orderBy('name')->get();
        $consentTemplates = ConsentTemplate::withCount('services')->orderBy('name')->get();

        return view('consent-templates.index', compact('services', 'consentTemplates'));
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

    public function storeConsentTemplate(Request $request)
    {
        $this->authorizeAdmin();
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'terms' => 'required|string|max:10000',
            'service_ids' => 'nullable|array',
            'service_ids.*' => 'integer|distinct|exists:services,id',
        ]);
        $template = ConsentTemplate::create([
            'name' => $validated['name'], 'terms' => $validated['terms'], 'is_active' => true,
        ]);
        Service::whereIn('id', $validated['service_ids'] ?? [])->update([
            'requires_consent' => true, 'consent_template_id' => $template->id,
        ]);

        return back()->with('success', 'Consent template created.');
    }

    public function updateConsentTemplate(Request $request, ConsentTemplate $template)
    {
        $this->authorizeAdmin();
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'terms' => 'required|string|max:10000',
            'is_active' => 'nullable|boolean',
            'service_ids' => 'nullable|array',
            'service_ids.*' => 'integer|distinct|exists:services,id',
        ]);
        $template->update([
            'name' => $validated['name'], 'terms' => $validated['terms'],
            'is_active' => $request->boolean('is_active'),
        ]);
        $selectedIds = collect($validated['service_ids'] ?? [])->map(fn ($id) => (int) $id);
        Service::where('consent_template_id', $template->id)
            ->whereNotIn('id', $selectedIds->all())
            ->update(['requires_consent' => false, 'consent_template_id' => null]);
        Service::whereIn('id', $selectedIds->all())
            ->update(['requires_consent' => true, 'consent_template_id' => $template->id]);

        return back()->with('success', 'Consent template updated. Existing signatures were not changed.');
    }

    public function destroyConsentTemplate(ConsentTemplate $template)
    {
        $this->authorizeAdmin();
        if (ConsentForm::where('consent_template_id', $template->id)->exists()) {
            return back()->with('error', 'This template has signed records and cannot be deleted. Mark it inactive instead.');
        }
        Service::where('consent_template_id', $template->id)
            ->update(['requires_consent' => false, 'consent_template_id' => null]);
        $template->delete();

        return back()->with('success', 'Consent template deleted.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'management']), 403);
    }
}
