@extends('layouts.dashboard')

@section('header', 'Consent Templates')
@section('subheader', 'Manage reusable consent terms and service assignments')
<title>{{ config('app.name') }} | Consent Templates</title>

@section('content')
<style>
    .theme-card { background: rgba(252,251,248,.97); border: 1px solid rgba(121,94,73,.32); box-shadow: 0 20px 52px rgba(77,64,55,.14); }
    .theme-field { width: 100%; border-radius: 14px; border: 1px solid rgba(121,94,73,.38); background: white; color: var(--ink); font-size: .875rem; outline: none; }
    .theme-field:focus { border-color: var(--desert-rock); box-shadow: 0 0 0 4px rgba(164,141,120,.16); }
    .theme-button { background: var(--desert-rock); color: white; }
    .theme-button:hover { background: #927865; }
</style>

@if(session('success'))<div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>@endif
@if(session('error'))<div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">{{ session('error') }}</div>@endif

<div class="mb-6"><h3 class="text-xl font-semibold text-[var(--ink)]">Consent Template Library</h3><p class="mt-1 text-sm text-[var(--muted)]">Signed consent records always retain their original wording.</p></div>

<div class="grid gap-5 xl:grid-cols-[minmax(300px,.8fr)_minmax(0,1.4fr)]">
    <form method="POST" action="{{ route('consent-templates.store') }}" class="theme-card h-fit space-y-4 rounded-2xl p-5">@csrf
        <div><h4 class="font-semibold text-[var(--ink)]">Create a consent template</h4><p class="mt-1 text-xs text-[var(--muted)]">One template can cover several related services.</p></div>
        <div><label class="mb-1 block text-xs font-semibold text-[var(--muted)]">Template name</label><input name="name" class="theme-field px-3 py-2.5" placeholder="Facial Treatment Consent" required></div>
        <div><label class="mb-1 block text-xs font-semibold text-[var(--muted)]">Terms shown to the client</label><textarea name="terms" rows="9" class="theme-field resize-y px-3 py-2.5" placeholder="Treatment risks, health disclosures, and aftercare agreement..." required></textarea></div>
        <div><label class="mb-1 block text-xs font-semibold text-[var(--muted)]">Services covered</label><div class="mt-2 grid max-h-56 gap-1 overflow-y-auto rounded-xl border border-[rgba(164,141,120,.2)] bg-white p-2 sm:grid-cols-2 xl:grid-cols-1">@foreach($services as $service)<label class="flex cursor-pointer items-start gap-2 rounded-lg p-2 text-xs hover:bg-[rgba(230,218,200,.3)]"><input type="checkbox" name="service_ids[]" value="{{ $service->id }}" class="mt-0.5 accent-[var(--desert-rock)]"><span><strong class="block text-[var(--ink)]">{{ $service->name }}</strong><span class="text-[10px] text-[var(--muted)]">{{ $service->category }}</span></span></label>@endforeach</div></div>
        <button class="theme-button w-full rounded-xl px-4 py-3 text-sm font-semibold">Save template</button>
    </form>

    <div class="space-y-3">
        <div class="flex items-center justify-between"><h4 class="font-semibold text-[var(--ink)]">Existing templates</h4><span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">{{ $consentTemplates->count() }}</span></div>
        @forelse($consentTemplates as $template)
        <details class="theme-card overflow-hidden rounded-2xl">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-5"><span><strong class="block text-sm text-[var(--ink)]">{{ $template->name }}</strong><span class="mt-1 block text-xs text-[var(--muted)]">Used by {{ $template->services_count }} service{{ $template->services_count === 1 ? '' : 's' }}</span></span><span class="rounded-full px-2 py-1 text-[10px] font-semibold {{ $template->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-600' }}">{{ $template->is_active ? 'Available' : 'Inactive' }}</span></summary>
            <form method="POST" action="{{ route('consent-templates.update', $template) }}" class="border-t border-[rgba(164,141,120,.16)] p-5">@csrf @method('PUT')
                <input name="name" value="{{ $template->name }}" class="theme-field px-3 py-2.5" required>
                <textarea name="terms" rows="6" class="theme-field mt-3 resize-y px-3 py-2.5" required>{{ $template->terms }}</textarea>
                <div class="mt-3"><div class="flex items-center justify-between"><label class="text-xs font-semibold text-[var(--muted)]">Services using this template</label><button type="button" class="select-all-template-services text-xs font-semibold text-[var(--desert-rock)]">Select all</button></div><div class="mt-2 grid max-h-56 gap-1 overflow-y-auto rounded-xl border border-[rgba(164,141,120,.2)] bg-white p-2 sm:grid-cols-2">@foreach($services as $service)<label class="flex cursor-pointer items-start gap-2 rounded-lg p-2 text-xs hover:bg-[rgba(230,218,200,.3)]"><input type="checkbox" name="service_ids[]" value="{{ $service->id }}" {{ (int) $service->consent_template_id === (int) $template->id ? 'checked' : '' }} class="template-service-choice mt-0.5 accent-[var(--desert-rock)]"><span><strong class="block text-[var(--ink)]">{{ $service->name }}</strong><span class="text-[10px] text-[var(--muted)]">{{ $service->category }}@if($service->consent_template_id && (int) $service->consent_template_id !== (int) $template->id) · assigned elsewhere @endif</span></span></label>@endforeach</div></div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3"><label class="flex items-center gap-2 text-xs font-semibold text-[var(--ink)]"><input type="checkbox" name="is_active" value="1" {{ $template->is_active ? 'checked' : '' }}> Available for future use</label><div class="flex flex-wrap gap-2"><button type="button" onclick="if(confirm('Delete this consent template? Services using it will no longer require consent.')) document.getElementById('deleteConsentTemplate{{ $template->id }}').submit()" class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">Delete</button><button type="button" class="cancel-template-edit rounded-lg border border-[rgba(164,141,120,.25)] bg-white px-3 py-2 text-xs font-semibold text-[var(--ink)]">Cancel</button><button class="theme-button rounded-lg px-3 py-2 text-xs font-semibold">Save changes</button></div></div>
            </form>
            <form id="deleteConsentTemplate{{ $template->id }}" method="POST" action="{{ route('consent-templates.destroy', $template) }}" class="hidden">@csrf @method('DELETE')</form>
        </details>
        @empty<div class="theme-card rounded-2xl p-8 text-center text-sm text-[var(--muted)]">No consent templates yet.</div>@endforelse
    </div>
</div>

<script>
document.querySelectorAll('.select-all-template-services').forEach(button => button.addEventListener('click', () => {
    const choices = Array.from(button.closest('form').querySelectorAll('.template-service-choice'));
    const shouldSelect = choices.some(choice => !choice.checked);
    choices.forEach(choice => choice.checked = shouldSelect);
    button.textContent = shouldSelect ? 'Clear all' : 'Select all';
}));
document.querySelectorAll('.cancel-template-edit').forEach(button => button.addEventListener('click', () => {
    const form = button.closest('form');
    form.reset();
    form.closest('details').open = false;
}));
</script>
@endsection
