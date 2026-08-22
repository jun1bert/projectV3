@extends('layouts.dashboard')

@section('header', 'Service Management')
@section('subheader', 'Manage pricing, duration, and offerings')
<title><?= config('app.name') ?> | Service Management</title>
@section('content')

<style>
    .theme-card {
        background: rgba(252, 251, 248, .97);
        border: 1px solid rgba(121, 94, 73, .32);
        box-shadow: 0 20px 52px rgba(77, 64, 55, .14);
    }

    .theme-field {
        width: 100%;
        border-radius: 14px;
        border: 1px solid rgba(121, 94, 73, .38);
        background: rgba(255, 255, 255, .96);
        color: var(--ink);
        font-size: .875rem;
        outline: none;
    }

    .theme-field:focus {
        border-color: var(--desert-rock);
        box-shadow: 0 0 0 4px rgba(164, 141, 120, .16);
        background: #fff;
    }

    .theme-button { background: var(--desert-rock); color: #fff; }
    .theme-button:hover { background: #927865; }

    .muted-button {
        border: 1px solid rgba(164, 141, 120, .25);
        color: var(--ink);
        background: rgba(250, 249, 246, .8);
    }

    .muted-button:hover { background: rgba(230, 218, 200, .48); }
</style>

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h3 class="text-xl font-semibold text-[var(--ink)]">Service Catalog</h3>
        <p class="mt-1 text-sm text-[var(--muted)]">{{ $services->count() }} service{{ $services->count() !== 1 ? 's' : '' }} available</p>
    </div>

    <button type="button" onclick="openCreateModal()"
            class="theme-button inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold transition">
        Add Service
    </button>
</div>

<details class="theme-card mb-6 overflow-hidden rounded-2xl">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 marker:hidden">
        <div>
            <h3 class="font-semibold text-[var(--ink)]">Consent form previews</h3>
            <p class="mt-1 text-xs text-[var(--muted)]">Open any registered form exactly as the client will review it.</p>
        </div>
        <span class="rounded-full bg-[rgba(164,141,120,.14)] px-3 py-1 text-xs font-semibold text-[var(--desert-rock)]">{{ count(config('consent-forms')) }} forms</span>
    </summary>
    <div class="grid gap-2 border-t border-[rgba(164,141,120,.16)] p-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach(config('consent-forms') as $formKey => $consentForm)
            <a href="{{ route('consent-forms.preview', $formKey) }}" target="_blank" rel="noopener" class="rounded-xl border border-[rgba(164,141,120,.18)] bg-white/70 p-3 text-sm font-semibold text-[var(--ink)] transition hover:bg-[rgba(230,218,200,.32)]">
                {{ $consentForm['name'] }}
                <span class="mt-1 block text-[11px] font-medium text-[var(--muted)]">{{ $formKey }}</span>
            </a>
        @endforeach
    </div>
</details>

@if(false)
<details class="theme-card mb-6 overflow-hidden rounded-2xl">
    <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-4">
        <div><h3 class="font-semibold text-[var(--ink)]">Consent templates</h3><p class="mt-1 text-xs text-[var(--muted)]">Manage reusable terms. Signed records always keep their original wording.</p></div>
        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">{{ $consentTemplates->count() }} Blade forms</span>
    </summary>
    <div class="border-t border-[rgba(164,141,120,.16)] p-4">
        @if($consentTemplates->isNotEmpty())
        <div class="mb-4 rounded-xl border border-[rgba(164,141,120,.18)] bg-white/70 p-3"><label class="block text-xs font-semibold text-[var(--muted)]">Choose a consent form to manage</label><select id="consentTemplateJump" class="theme-field mt-1 px-3 py-2.5"><option value="">Select a consent form</option>@foreach($consentTemplates as $template)<option value="{{ $loop->index }}">{{ $template->name }} · {{ $template->services_count }} services</option>@endforeach</select></div>
        @endif
        <div class="mb-4 grid gap-2 sm:grid-cols-3">
            <div class="rounded-xl bg-[rgba(230,218,200,.25)] p-3"><strong class="text-xs text-[var(--ink)]">1. Create terms</strong><p class="mt-1 text-[11px] text-[var(--muted)]">Write one form for a treatment type.</p></div>
            <div class="rounded-xl bg-[rgba(230,218,200,.25)] p-3"><strong class="text-xs text-[var(--ink)]">2. Assign services</strong><p class="mt-1 text-[11px] text-[var(--muted)]">Choose the form while editing a service.</p></div>
            <div class="rounded-xl bg-[rgba(230,218,200,.25)] p-3"><strong class="text-xs text-[var(--ink)]">3. Client signs</strong><p class="mt-1 text-[11px] text-[var(--muted)]">Reception receives a clear checklist.</p></div>
        </div>
    <div class="grid gap-4 lg:grid-cols-[1fr_1.2fr]">
        <form method="POST" action="{{ route('consent-templates.store') }}" class="space-y-3 rounded-xl bg-white/70 p-4">
            @csrf
            <div><h4 class="text-sm font-semibold text-[var(--ink)]">Create a consent form</h4><p class="mt-1 text-xs text-[var(--muted)]">You can reuse it for several related services.</p></div>
            <div><label class="mb-1 block text-xs font-semibold text-[var(--muted)]">Form name</label><input name="name" class="theme-field px-3 py-2.5" placeholder="Example: Facial Treatment Consent" required></div>
            <div><label class="mb-1 block text-xs font-semibold text-[var(--muted)]">Terms shown to the client</label><textarea name="terms" rows="7" class="theme-field resize-y px-3 py-2.5" placeholder="Write the treatment risks, health disclosures, and aftercare agreement..." required></textarea></div>
            <div><label class="mb-1 block text-xs font-semibold text-[var(--muted)]">Services covered</label><p class="mb-2 text-[11px] text-[var(--muted)]">Check every service that should use this form.</p><div class="grid max-h-48 gap-1 overflow-y-auto rounded-xl border border-[rgba(164,141,120,.2)] bg-white p-2 sm:grid-cols-2">@foreach($services as $service)<label class="flex cursor-pointer items-start gap-2 rounded-lg p-2 text-xs hover:bg-[rgba(230,218,200,.3)]"><input type="checkbox" name="service_ids[]" value="{{ $service->id }}" class="mt-0.5 accent-[var(--desert-rock)]"><span><strong class="block text-[var(--ink)]">{{ $service->name }}</strong><span class="text-[10px] text-[var(--muted)]">{{ $service->category }}</span></span></label>@endforeach</div></div>
            <button class="theme-button w-full rounded-xl px-4 py-2.5 text-sm font-semibold">Save consent form</button>
        </form>
        <div class="space-y-3">
            @forelse($consentTemplates as $template)
            <details class="rounded-xl border border-[rgba(164,141,120,.18)] bg-white/70"><summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4"><span><strong class="block text-sm text-[var(--ink)]">{{ $template->name }}</strong><span class="mt-1 block text-xs text-[var(--muted)]">Used by {{ $template->services_count }} service{{ $template->services_count === 1 ? '' : 's' }}</span></span><span class="rounded-full px-2 py-1 text-[10px] font-semibold {{ $template->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-600' }}">{{ $template->is_active ? 'Available' : 'Inactive' }}</span></summary><form method="POST" action="{{ route('consent-templates.update', $template) }}" class="border-t border-[rgba(164,141,120,.16)] p-4">
                @csrf @method('PUT')
                <div class="flex items-center justify-between gap-3"><input name="name" value="{{ $template->name }}" class="theme-field px-3 py-2" required><span class="shrink-0 text-xs text-[var(--muted)]">{{ $template->services_count }} services</span></div>
                <textarea name="terms" rows="5" class="theme-field mt-3 resize-y px-3 py-2" required>{{ $template->terms }}</textarea>
                <div class="mt-3"><div class="flex items-center justify-between gap-3"><label class="text-xs font-semibold text-[var(--muted)]">Services using this form</label><button type="button" class="select-all-template-services text-[11px] font-semibold text-[var(--desert-rock)]">Select all</button></div><div class="mt-2 grid max-h-48 gap-1 overflow-y-auto rounded-xl border border-[rgba(164,141,120,.2)] bg-white p-2 sm:grid-cols-2">@foreach($services as $service)<label class="flex cursor-pointer items-start gap-2 rounded-lg p-2 text-xs hover:bg-[rgba(230,218,200,.3)]"><input type="checkbox" name="service_ids[]" value="{{ $service->id }}" {{ (int) $service->consent_template_id === (int) $template->id ? 'checked' : '' }} class="template-service-choice mt-0.5 accent-[var(--desert-rock)]"><span><strong class="block text-[var(--ink)]">{{ $service->name }}</strong><span class="text-[10px] text-[var(--muted)]">{{ $service->category }}@if($service->consent_template_id && (int) $service->consent_template_id !== (int) $template->id) · currently another form @endif</span></span></label>@endforeach</div></div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3"><label class="flex items-center gap-2 text-xs font-semibold text-[var(--ink)]"><input type="checkbox" name="is_active" value="1" {{ $template->is_active ? 'checked' : '' }}> Available for future use</label><div class="flex gap-2"><button type="button" onclick="if(confirm('Delete this consent form? Services using it will no longer require consent.')) document.getElementById('deleteConsentTemplate{{ $template->id }}').submit()" class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">Delete</button><button class="theme-button rounded-lg px-3 py-2 text-xs font-semibold">Save changes</button></div></div>
            </form><form id="deleteConsentTemplate{{ $template->id }}" method="POST" action="{{ route('consent-templates.destroy', $template) }}" class="hidden">@csrf @method('DELETE')</form></details>
            @empty
            <p class="rounded-xl bg-white/70 p-4 text-sm text-[var(--muted)]">Create your first consent template.</p>
            @endforelse
        </div></div>
    </div>
</details>
@endif

@if(session('success'))
<div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
    {{ session('success') }}
</div>
@endif
@if(session('error'))
<div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">{{ session('error') }}</div>
@endif

@php
    $servicesByCategory = $services->groupBy('category');
@endphp

@forelse($servicesByCategory as $category => $categoryServices)
    <details class="theme-card mb-5 overflow-hidden rounded-2xl">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 marker:hidden">
            <div>
                <h3 class="text-lg font-semibold text-[var(--ink)]">{{ $category }}</h3>
                <p class="mt-1 text-xs text-[var(--muted)]">
                    {{ $categoryServices->count() }} service{{ $categoryServices->count() === 1 ? '' : 's' }}
                    &bull; {{ $categoryServices->where('is_active', true)->count() }} active
                </p>
            </div>
            <span class="rounded-full bg-[rgba(164,141,120,.14)] px-3 py-1 text-xs font-semibold text-[var(--desert-rock)]">View</span>
        </summary>

        <div class="grid gap-4 border-t border-[rgba(164,141,120,.16)] p-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($categoryServices as $service)
                <article class="flex min-h-[190px] flex-col justify-between rounded-2xl border border-[rgba(164,141,120,.18)] bg-[rgba(250,249,246,.72)] p-5">
                    <div>
                        <h4 class="text-base font-semibold text-[var(--ink)]">{{ $service->name }}</h4>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                            <span class="font-semibold text-[var(--desert-rock)]">PHP {{ number_format($service->price, 2) }}</span>
                            <span class="h-1 w-1 rounded-full bg-[var(--soft-sandstone)]"></span>
                            <span class="text-[var(--muted)]">{{ $service->duration ? $service->duration.' mins' : 'No fixed duration' }}</span>
                            @if($service->session_count > 1)
                                <span class="rounded-full bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700">{{ $service->session_count }} sessions</span>
                            @endif
                            @if($service->requires_consent)
                                <span class="rounded-full bg-[rgba(164,141,120,.14)] px-2 py-0.5 text-xs font-semibold text-[var(--ink)]">{{ $service->consentTemplate?->name ?? 'Consent template missing' }}</span>
                            @endif
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $service->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-600' }}">
                                {{ $service->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>

                        @if($service->description)
                            <p class="mt-4 text-sm leading-relaxed text-[var(--muted)]">{{ $service->description }}</p>
                        @endif
                    </div>

                    <div class="mt-5 flex justify-end gap-2 border-t border-[rgba(164,141,120,.16)] pt-4">
                        <button type="button" onclick="openEditModal({{ $service }})" class="muted-button rounded-xl px-3 py-2 text-xs font-semibold transition">Edit</button>
                        <button type="button" onclick="openDeleteModal({{ $service->id }})" class="rounded-xl bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 ring-1 ring-rose-100 transition hover:bg-rose-100">Delete</button>
                    </div>
                </article>
            @endforeach
        </div>
    </details>
@empty
    <div class="theme-card col-span-full rounded-2xl px-5 py-16 text-center text-sm text-[var(--muted)]">
        No services yet.
    </div>
@endforelse

<div id="createModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closeCreateModal()" aria-label="Close create modal"></button>

        <div class="theme-card relative w-full max-w-md overflow-hidden rounded-2xl">
            <div class="flex items-center justify-between border-b border-[rgba(164,141,120,.16)] px-5 py-4">
                <h2 class="text-lg font-semibold text-[var(--ink)]">Add Service</h2>
                <button type="button" class="muted-button rounded-lg px-3 py-1.5 text-sm" onclick="closeCreateModal()">Close</button>
            </div>

            <form id="createForm" method="POST" action="{{ route('services.store') }}" class="space-y-4 px-5 py-5">
                @csrf

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Service name</label>
                    <input name="name" class="theme-field px-3 py-2.5" required placeholder="Deep Tissue Massage">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Category</label>
                    <select id="create_category_choice" class="theme-field px-3 py-2.5" required>
                        <option value="">Select a category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                        <option value="__new">Add new category</option>
                    </select>
                    <input id="create_category" type="hidden" name="category">
                    <input id="create_category_new" class="theme-field mt-2 hidden px-3 py-2.5" placeholder="Enter new category" autocomplete="off">
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Price</label>
                        <input name="price" type="number" step="0.01" class="theme-field px-3 py-2.5" required placeholder="0.00">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Duration <span class="font-normal">(optional)</span></label>
                        <input name="duration" type="number" min="1" class="theme-field px-3 py-2.5" placeholder="No fixed duration">
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Number of sessions</label>
                    <input name="session_count" type="number" min="1" max="100" value="1" class="theme-field px-3 py-2.5" required>
                    <p class="mt-1.5 text-xs text-[var(--muted)]">Use 1 for a regular service or 5/10 for a package.</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Description</label>
                    <textarea name="description" rows="3" class="theme-field resize-none px-3 py-2.5" placeholder="Optional"></textarea>
                </div>

                <label class="flex items-center gap-2 text-sm font-semibold text-[var(--ink)]">
                    <input id="create_requires_consent" type="checkbox" name="requires_consent" value="1" class="h-4 w-4 rounded accent-[var(--desert-rock)]">
                    Require client consent and signature
                </label>
                <div id="create_consent_template_field" class="hidden rounded-xl bg-amber-50/70 p-3">
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Consent template</label>
                    <select name="consent_template_id" class="theme-field px-3 py-2.5">
                        <option value="">Select a template</option>
                        @foreach($consentTemplates->where('is_active', true) as $template)<option value="{{ $template->id }}">{{ $template->name }}</option>@endforeach
                    </select>
                    <p class="mt-1 text-xs text-[var(--muted)]">Required when consent is enabled.</p>
                </div>

                <div class="grid gap-2 pt-2 sm:grid-cols-2">
                    <button type="button" class="muted-button rounded-xl px-4 py-2.5 text-sm font-semibold" onclick="closeCreateModal()">Cancel</button>
                    <button type="submit" class="theme-button rounded-xl px-4 py-2.5 text-sm font-semibold transition">Save Service</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="editModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closeEditModal()" aria-label="Close edit modal"></button>

        <div class="theme-card relative w-full max-w-md overflow-hidden rounded-2xl">
            <div class="flex items-center justify-between border-b border-[rgba(164,141,120,.16)] px-5 py-4">
                <h2 class="text-lg font-semibold text-[var(--ink)]">Edit Service</h2>
                <button type="button" class="muted-button rounded-lg px-3 py-1.5 text-sm" onclick="closeEditModal()">Close</button>
            </div>

            <form id="editForm" method="POST" class="space-y-4 px-5 py-5">
                @csrf
                @method('PUT')

                <div id="edit_consent_template_field" class="hidden rounded-xl bg-amber-50/70 p-3">
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Service name</label>
                    <input id="edit_name" name="name" class="theme-field px-3 py-2.5" required>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Category</label>
                    <select id="edit_category_choice" class="theme-field px-3 py-2.5" required>
                        <option value="">Select a category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                        <option value="__new">Add new category</option>
                    </select>
                    <input id="edit_category" type="hidden" name="category">
                    <input id="edit_category_new" class="theme-field mt-2 hidden px-3 py-2.5" placeholder="Enter new category" autocomplete="off">
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Price</label>
                        <input id="edit_price" name="price" type="number" step="0.01" class="theme-field px-3 py-2.5" required>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Duration <span class="font-normal">(optional)</span></label>
                        <input id="edit_duration" name="duration" type="number" min="1" class="theme-field px-3 py-2.5" placeholder="No fixed duration">
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Number of sessions</label>
                    <input id="edit_session_count" name="session_count" type="number" min="1" max="100" class="theme-field px-3 py-2.5" required>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Description</label>
                    <textarea id="edit_description" name="description" rows="3" class="theme-field resize-none px-3 py-2.5"></textarea>
                </div>

                <label class="flex items-center gap-2 text-sm font-semibold text-[var(--ink)]">
                    <input id="edit_requires_consent" type="checkbox" name="requires_consent" value="1" class="h-4 w-4 rounded accent-[var(--desert-rock)]">
                    Require client consent and signature
                </label>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Consent template</label>
                    <select id="edit_consent_template_id" name="consent_template_id" class="theme-field px-3 py-2.5">
                        <option value="">Select a template</option>
                        @foreach($consentTemplates as $template)<option value="{{ $template->id }}">{{ $template->name }}{{ $template->is_active ? '' : ' (inactive)' }}</option>@endforeach
                    </select>
                </div>

                <label class="flex items-center gap-2 text-sm font-semibold text-[var(--ink)]">
                    <input id="edit_is_active" type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded accent-[var(--desert-rock)]">
                    Available for new bookings
                </label>

                <div class="grid gap-2 pt-2 sm:grid-cols-2">
                    <button type="button" class="muted-button rounded-xl px-4 py-2.5 text-sm font-semibold" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="theme-button rounded-xl px-4 py-2.5 text-sm font-semibold transition">Update Service</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="deleteModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closeDeleteModal()" aria-label="Close delete modal"></button>

        <div class="theme-card relative w-full max-w-sm rounded-2xl p-5">
            <h2 class="text-lg font-semibold text-[var(--ink)]">Delete Service?</h2>
            <p class="mt-1 text-sm text-[var(--muted)]">The service will be removed from the catalog. Existing appointment history will be preserved.</p>

            <div class="mt-5 grid gap-2 sm:grid-cols-2">
                <button type="button" class="muted-button h-11 w-full rounded-xl px-4 text-sm font-semibold" onclick="closeDeleteModal()">Cancel</button>
                <form id="deleteForm" method="POST" class="w-full">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="h-11 w-full rounded-xl bg-rose-600 px-4 text-sm font-semibold text-white transition hover:bg-rose-700">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function lockBody(value) { document.body.style.overflow = value ? 'hidden' : ''; }
function openCreateModal() { document.getElementById('createModal').classList.remove('hidden'); lockBody(true); }
function closeCreateModal() { document.getElementById('createModal').classList.add('hidden'); lockBody(false); }

function syncCategoryField(prefix) {
    const choice = document.getElementById(`${prefix}_category_choice`);
    const hidden = document.getElementById(`${prefix}_category`);
    const custom = document.getElementById(`${prefix}_category_new`);
    if (!choice || !hidden || !custom) return;

    const usingCustom = choice.value === '__new';
    custom.classList.toggle('hidden', !usingCustom);
    custom.required = usingCustom;
    hidden.value = usingCustom ? custom.value.trim() : choice.value;
}

function setCategoryField(prefix, value) {
    const choice = document.getElementById(`${prefix}_category_choice`);
    const custom = document.getElementById(`${prefix}_category_new`);
    if (!choice || !custom) return;

    const hasOption = Array.from(choice.options).some(option => option.value === value);
    choice.value = hasOption ? value : '__new';
    custom.value = hasOption ? '' : value;
    syncCategoryField(prefix);
}

function openEditModal(service) {
    document.getElementById('editModal').classList.remove('hidden');
    lockBody(true);
    document.getElementById('editForm').action = `/services/${service.id}`;
    document.getElementById('edit_name').value = service.name;
    setCategoryField('edit', service.category);
    document.getElementById('edit_price').value = service.price;
    document.getElementById('edit_duration').value = service.duration ?? '';
    document.getElementById('edit_session_count').value = service.session_count ?? 1;
    document.getElementById('edit_description').value = service.description ?? '';
    document.getElementById('edit_requires_consent').checked = Boolean(service.requires_consent);
    document.getElementById('edit_consent_template_id').value = service.consent_template_id ?? '';
    toggleConsentTemplateField('edit');
    document.getElementById('edit_is_active').checked = Boolean(service.is_active);
}

function closeEditModal() { document.getElementById('editModal').classList.add('hidden'); lockBody(false); }

function openDeleteModal(id) {
    document.getElementById('deleteModal').classList.remove('hidden');
    lockBody(true);
    document.getElementById('deleteForm').action = `/services/${id}`;
}

function closeDeleteModal() { document.getElementById('deleteModal').classList.add('hidden'); lockBody(false); }

function toggleConsentTemplateField(prefix) {
    const checkbox = document.getElementById(`${prefix}_requires_consent`);
    const field = document.getElementById(`${prefix}_consent_template_field`);
    const select = field?.querySelector('select');
    field?.classList.toggle('hidden', !checkbox?.checked);
    if (select) select.required = Boolean(checkbox?.checked);
}
document.getElementById('create_requires_consent')?.addEventListener('change', () => toggleConsentTemplateField('create'));
document.getElementById('edit_requires_consent')?.addEventListener('change', () => toggleConsentTemplateField('edit'));
['create', 'edit'].forEach(prefix => {
    document.getElementById(`${prefix}_category_choice`)?.addEventListener('change', () => syncCategoryField(prefix));
    document.getElementById(`${prefix}_category_new`)?.addEventListener('input', () => syncCategoryField(prefix));
    document.getElementById(`${prefix}Form`)?.addEventListener('submit', () => syncCategoryField(prefix));
});
document.getElementById('consentTemplateJump')?.addEventListener('change', function () {
    if (this.value === '') return;
    const panels = this.closest('details').querySelectorAll('.space-y-3 > details');
    panels.forEach((panel, index) => { panel.open = index === Number(this.value); });
    panels[Number(this.value)]?.scrollIntoView({ behavior: 'smooth', block: 'center' });
});
document.querySelectorAll('.select-all-template-services').forEach(button => button.addEventListener('click', () => {
    const choices = Array.from(button.closest('form').querySelectorAll('.template-service-choice'));
    const shouldSelect = choices.some(choice => !choice.checked);
    choices.forEach(choice => { choice.checked = shouldSelect; });
    button.textContent = shouldSelect ? 'Clear all' : 'Select all';
}));
</script>

@endsection
