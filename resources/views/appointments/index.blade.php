@extends('layouts.dashboard')

@section('header', 'Appointments')
@section('subheader', 'Manage bookings, assignments, and payments')

@section('content')
<title><?= config('app.name') ?> | Appointments</title>
@php
    $role = auth()->user()->role;
    $canManage = in_array($role, ['admin', 'management', 'staff', 'reception']);
    $canAssign = in_array($role, ['admin', 'management', 'reception']);
    $canEdit = in_array($role, ['admin', 'management', 'reception']);
    $canCreateWalkIn = in_array($role, ['admin', 'management', 'reception']);
    $canProcessPayment = in_array($role, ['admin', 'management', 'reception']);

    $statusStyles = [
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'confirmed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'in_progress' => 'bg-blue-50 text-blue-700 ring-blue-200',
        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'rescheduled' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'completed' => 'bg-[var(--creamed-oat)] text-[var(--ink)] ring-[var(--soft-sandstone)]',
    ];
@endphp

@if(session('success') || session('error'))
<div id="pageToast"
     class="fixed top-4 right-4 z-[100] max-w-sm rounded-xl border px-4 py-3 text-sm shadow-lg
            {{ session('success') ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
    <div class="flex items-start gap-3">
        <span class="mt-1 h-2 w-2 rounded-full {{ session('success') ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
        <span>{{ session('success') ?? session('error') }}</span>
        <button type="button" class="ml-auto text-current/60 hover:text-current" onclick="this.closest('#pageToast').remove()">x</button>
    </div>
</div>
@endif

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
        transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
    }

    .theme-field:focus {
        border-color: var(--desert-rock);
        box-shadow: 0 0 0 4px rgba(164, 141, 120, .16);
        background: #fff;
    }

    input.theme-field[type="date"],
    input.theme-field[type="time"],
    select.theme-field {
        color: var(--ink);
        color-scheme: light;
        min-height: 42px;
        -webkit-text-fill-color: var(--ink);
        appearance: auto;
        -webkit-appearance: auto;
    }

    input.theme-field[type="date"]::-webkit-date-and-time-value,
    input.theme-field[type="time"]::-webkit-date-and-time-value {
        color: var(--ink);
        text-align: left;
    }

    .date-entry { display: grid; grid-template-columns: minmax(0, 1fr) 46px; gap: .5rem; }
    .date-picker-button { min-height: 42px; cursor: pointer; }

    .theme-button {
        background: var(--desert-rock);
        color: #fff;
    }

    .theme-button:hover {
        background: #927865;
    }

    .muted-button {
        border: 1px solid rgba(164, 141, 120, .25);
        color: var(--ink);
        background: rgba(250, 249, 246, .8);
    }

    .muted-button:hover {
        background: rgba(230, 218, 200, .48);
    }

    .soft-panel {
        background: linear-gradient(135deg, rgba(250,249,246,.94), rgba(244,241,234,.88));
        border: 1px solid rgba(164, 141, 120, .18);
    }

    .table-shell {
        background: rgba(252, 251, 248, .97);
        border: 1px solid rgba(121, 94, 73, .32);
        box-shadow: 0 20px 52px rgba(77, 64, 55, .14);
    }

    .staff-picker-hint { font-size: 10px; line-height: 1.25; color: var(--muted); }

    .staff-picker { position: relative; width: 168px; max-width: 100%; }
    .staff-picker-wide { width: 100%; }
    .staff-picker-trigger {
        display: flex;
        width: 100%;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        text-align: left;
    }
    .staff-picker-trigger span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .staff-picker-menu {
        position: absolute;
        z-index: 70;
        top: calc(100% + .35rem);
        left: 0;
        width: min(260px, 80vw);
        overflow: hidden;
        border: 1px solid rgba(164, 141, 120, .24);
        border-radius: .8rem;
        background: var(--feather-white);
        box-shadow: 0 16px 38px rgba(77, 64, 55, .18);
    }
    .staff-picker-options { max-height: 180px; overflow-y: auto; padding: .4rem; }
    .staff-picker-option { display: flex; cursor: pointer; align-items: center; gap: .55rem; border-radius: .55rem; padding: .5rem .55rem; font-size: .75rem; }
    .staff-picker-option:hover { background: rgba(230, 218, 200, .45); }
    .staff-picker-footer { display: flex; justify-content: flex-end; border-top: 1px solid rgba(164, 141, 120, .18); padding: .45rem; }
    #editAppointmentModal > div > .theme-card { overflow: visible; }
    .workflow-tab { border: 1px solid rgba(164,141,120,.2); background: rgba(250,249,246,.76); color: var(--muted); }
    .workflow-tab:hover { background: rgba(230,218,200,.35); color: var(--ink); }
    .workflow-tab-active { border-color: var(--desert-rock); background: var(--desert-rock); color: white; }
    .service-workspace { padding-right: .25rem; }
    .client-step-nav { border: 1px solid rgba(164,141,120,.2); background: rgba(250,249,246,.88); }
    .client-step-button { border: 1px solid rgba(164,141,120,.22); background: white; color: var(--muted); }
    .client-step-button[data-active="true"] { border-color: var(--desert-rock); background: var(--desert-rock); color: white; box-shadow: 0 10px 22px rgba(77,64,55,.16); }
    .client-step-button[data-complete="true"]:not([data-active="true"]) { border-color: rgba(16,185,129,.35); background: #ecfdf5; color: #047857; }
    .service-client-card { border: 1px solid rgba(164,141,120,.2); background: rgba(250,249,246,.7); scroll-margin-top: 1rem; }
    .service-client-card[data-active="true"] { border-color: var(--desert-rock); background: #fff; box-shadow: 0 18px 36px rgba(77,64,55,.16); }
    .service-client-number { background: rgba(164,141,120,.16); color: var(--desert-rock); }
    .service-client-card[data-active="true"] .service-client-number { background: var(--desert-rock); color: white; }
    .service-task { border-left: 3px solid rgba(164,141,120,.35); background: white; }
    .service-task[data-state="completed"] { border-left-color: #10b981; }
    .service-task[data-state="not_completed"] { border-left-color: #f59e0b; }
    .service-task[data-state="in_progress"] { border-left-color: #3b82f6; }
    .service-task[data-state="rescheduled"] { border-left-color: #8b5cf6; background: rgba(245,243,255,.78); }
    .service-task-editor { border-top: 1px solid rgba(164,141,120,.16); }

    #desktopTable { display: none; }
    @media (min-width: 1024px) {
        #desktopTable { display: block; }
        #mobileCards { display: none; }
    }

    .appointments-pagination nav > div:first-child {
        display: none;
    }

    .appointments-pagination nav > div:last-child {
        display: flex;
        justify-content: flex-end;
    }

    .appointments-pagination span[aria-current="page"] span {
        background: var(--desert-rock) !important;
        border-color: var(--desert-rock) !important;
        color: #fff !important;
    }

    .appointments-pagination a,
    .appointments-pagination span {
        border-color: rgba(164, 141, 120, .24) !important;
        color: var(--ink);
    }

    .appointments-pagination a:hover {
        background: rgba(230, 218, 200, .45) !important;
    }
</style>

<section class="space-y-5">
    <div class="soft-panel rounded-2xl p-4 md:p-5">
        <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_minmax(420px,700px)] xl:items-end">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[.18em] text-[var(--desert-rock)]">Appointment Desk</p>
                <div class="mt-2 flex flex-wrap items-end gap-x-4 gap-y-2">
                    <h2 class="text-2xl font-semibold text-[var(--ink)]">{{ $appointments->total() }} bookings</h2>
                    <p class="text-sm text-[var(--muted)]">
                        Page {{ $appointments->currentPage() }} of {{ $appointments->lastPage() }}
                    </p>
                </div>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-end">
                <form method="GET" action="{{ route('appointments.index') }}" class="flex min-w-0 flex-1 gap-2">
                    <input type="hidden" name="workflow" value="{{ $workflow }}">
                    <label class="min-w-0 flex-1"><span class="sr-only">Search appointments</span><input type="search" name="search" value="{{ request('search') }}" class="theme-field w-full px-4 py-2.5" placeholder="Search client, contact, or service"></label>
                    <button class="muted-button shrink-0 rounded-xl px-4 py-2.5 text-sm font-semibold">Search</button>
                </form>
                @if($canCreateWalkIn)
                <button type="button"
                        onclick="openWalkInModal()"
                        class="theme-button inline-flex shrink-0 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition">
                    <span aria-hidden="true" class="text-base leading-none">+</span> New walk-in
                </button>
                @endif
            </div>
        </div>

        <div class="mt-4 flex gap-2 overflow-x-auto pb-1">
            @foreach(['today' => 'Today', 'pending' => 'Pending', 'completed' => 'Completed', 'all' => 'All'] as $key => $label)
            <a href="{{ route('appointments.index', ['workflow' => $key]) }}" class="workflow-tab {{ $workflow === $key ? 'workflow-tab-active' : '' }} shrink-0 rounded-xl px-3 py-2 text-xs font-semibold">{{ $label }} <span class="ml-1 opacity-75">{{ $workflowCounts[$key] }}</span></a>
            @endforeach
        </div>
    </div>

    <div id="desktopTable" class="table-shell overflow-visible rounded-2xl">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-[rgba(164,141,120,.18)] bg-[rgba(230,218,200,.32)] text-xs uppercase tracking-wide text-[var(--muted)]">
                    <th class="px-5 py-3.5 text-left font-semibold">Client</th>
                    <th class="px-5 py-3.5 text-left font-semibold">Service</th>
                    <th class="px-5 py-3.5 text-left font-semibold">Schedule</th>
                    <th class="px-5 py-3.5 text-left font-semibold">Status</th>
                    @if($canManage)
                    <th class="px-5 py-3.5 text-left font-semibold">Actions</th>
                    @endif
                </tr>
            </thead>

            <tbody class="divide-y divide-[rgba(164,141,120,.14)]">
            @forelse($appointments as $appointment)
                <tr class="filter-row transition hover:bg-[rgba(230,218,200,.24)]"
                    data-search="{{ strtolower($appointment->full_name.' '.$appointment->contact_number.' '.($appointment->email ?? '').' '.$appointment->service_names.' '.$appointment->status.' '.($appointment->booking_type ?? 'online')) }}"
                    data-status="{{ $appointment->status }}"
                    data-price="{{ $appointment->services_total }}">
                    <td class="px-5 py-4 align-top">
                        <div class="flex items-start gap-3">
                            @if($appointment->client?->photo_url)
                            <img src="{{ $appointment->client->photo_url }}" alt="{{ $appointment->full_name }}" class="h-11 w-11 rounded-full object-cover ring-2 ring-[rgba(164,141,120,.2)]">
                            @else
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[rgba(164,141,120,.14)] text-sm font-bold text-[var(--desert-rock)]">{{ strtoupper(mb_substr($appointment->full_name, 0, 1)) }}</span>
                            @endif
                            <span class="min-w-0">
                                <p class="font-semibold text-[var(--ink)]">{{ $appointment->full_name }}</p>
                                <p class="mt-1 text-xs text-[var(--muted)]">{{ $appointment->contact_number }}</p>
                                @if($appointment->email)
                                <p class="mt-1 text-xs text-[var(--muted)]">{{ $appointment->email }}</p>
                                @endif
                            </span>
                        </div>
                    </td>

                    <td class="px-5 py-4 align-top">
                        <p class="font-medium text-[var(--ink)]">{{ $appointment->service_names }}</p>
                        <p class="mt-1 text-xs text-[var(--desert-rock)]">PHP {{ number_format($appointment->services_total, 2) }}</p>
                        <p class="mt-1 text-xs text-[var(--muted)]">{{ $appointment->party_size }} client{{ $appointment->party_size === 1 ? '' : 's' }}</p>
                        @if($appointment->party_size > 1)
                        <div class="mt-2 space-y-1 text-xs text-[var(--muted)]">
                            @foreach($appointment->participants as $participant)
                                <p><strong>{{ $participant->display_name }}:</strong> {{ $participant->services->pluck('name')->join(', ') }}</p>
                            @endforeach
                        </div>
                        @endif
                        @if($appointment->services->contains('requires_consent', true))
                        @php
                            $consentRequirements = collect($appointmentRecords[$appointment->id]['consent_requirements'] ?? []);
                            $signedConsentCount = $consentRequirements->where('signed', true)->count();
                        @endphp
                        <span class="mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1
                            {{ ($appointmentRecords[$appointment->id]['has_consent'] ?? false) ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-amber-200' }}">
                            {{ ($appointmentRecords[$appointment->id]['has_consent'] ?? false) ? 'All consent signed' : $signedConsentCount.' of '.$consentRequirements->count().' consent signed' }}
                        </span>
                        @endif
                    </td>

                    <td class="px-5 py-4 align-top">
                        <p class="font-medium text-[var(--ink)]">{{ $appointment->friendly_date }}</p>
                        <p class="mt-1 text-xs text-[var(--muted)]">{{ $appointment->formatted_time }}</p>
                    </td>

                    <td class="px-5 py-4 align-top">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $statusStyles[$appointment->status] ?? 'bg-stone-50 text-stone-700 ring-stone-200' }}">
                                {{ $appointment->friendly_status }}
                            </span>

                            @if(($appointment->payment_status ?? null) === 'paid')
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">Paid</span>
                            @elseif(($appointment->payment_status ?? null) === 'partially_paid')
                                <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">Partially paid</span>
                            @endif
                            @if($appointment->servicePackage)
                                <span class="inline-flex rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700 ring-1 ring-violet-200">{{ $appointment->servicePackage->remaining_sessions }} session(s) left</span>
                            @endif
                        </div>
                        <p class="mt-2 max-w-44 text-xs leading-5 text-[var(--muted)]">
                            {{ $appointment->assigned_staff_names }}
                        </p>
                        <div class="mt-2 flex flex-wrap gap-1">
                            @if($appointment->serviceAssignments->isEmpty() && !in_array($appointment->status, ['cancelled', 'completed']))<span class="rounded-full bg-amber-50 px-2 py-1 text-[10px] font-semibold text-amber-700">Needs staff</span>@endif
                            @if($appointment->services->contains('requires_consent', true) && !$appointment->consentForm)<span class="rounded-full bg-amber-50 px-2 py-1 text-[10px] font-semibold text-amber-700">Consent missing</span>@endif
                            @if($appointment->status === 'completed' && $appointment->payment_status !== 'paid')<span class="rounded-full bg-rose-50 px-2 py-1 text-[10px] font-semibold text-rose-700">Balance due</span>@endif
                        </div>
                    </td>

                    @if($canManage)
                    <td class="px-5 py-4 align-top">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($canEdit && $appointment->status === 'pending')
                            <button type="button" class="quick-status-btn theme-button rounded-xl px-3 py-2 text-xs font-semibold" data-id="{{ $appointment->id }}" data-status="confirmed">Confirm</button>
                            @endif
                            <button type="button"
                                    class="preview-btn muted-button rounded-xl px-3 py-2 text-xs font-semibold transition"
                                    data-id="{{ $appointment->id }}">
                                Preview
                            </button>
                            @if($canEdit)
                            <button type="button"
                                    class="edit-btn muted-button rounded-xl px-3 py-2 text-xs font-semibold transition"
                                    data-id="{{ $appointment->id }}">
                                Manage
                            </button>
                            @endif
                            @if($canEdit && $appointment->servicePackage)
                            <button type="button" class="package-session-btn rounded-xl bg-violet-50 px-3 py-2 text-xs font-semibold text-violet-700 ring-1 ring-violet-200" data-id="{{ $appointment->id }}">Package plan</button>
                            @endif

                            @php
                                $walkInReadyForPayment = ($appointment->booking_type ?? null) === 'walk-in'
                                    && ($appointmentRecords[$appointment->id]['has_consent'] ?? true)
                                    && in_array($appointment->status, ['confirmed', 'in_progress'], true);
                            @endphp
                            @if($canProcessPayment && ($appointment->status === 'completed' || $walkInReadyForPayment) && ($appointment->payment_status ?? null) !== 'paid')
                            <button type="button"
                                    class="pay-btn theme-button rounded-xl px-3 py-2 text-xs font-semibold transition"
                                    data-id="{{ $appointment->id }}">
                                Payment
                            </button>
                            @elseif($canProcessPayment && ($appointment->status === 'completed' || $walkInReadyForPayment) && ($appointment->payment_status ?? null) === 'paid' && $appointment->billing_invoice)
                            <a href="{{ route('invoices.receipt', $appointment->billing_invoice->id) }}"
                               target="_blank"
                               rel="noopener"
                               class="muted-button rounded-xl px-3 py-2 text-xs font-semibold transition">
                                Receipt
                            </a>
                            @if(($consentRecords[$appointment->id] ?? collect())->isNotEmpty())
                            <button type="button"
                                    class="consent-btn muted-button rounded-xl px-3 py-2 text-xs font-semibold transition"
                                    data-id="{{ $appointment->id }}">
                                View consent
                            </button>
                            @endif
                            @endif

                        </div>
                    </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $canManage ? 5 : 4 }}" class="px-5 py-16 text-center text-sm text-[var(--muted)]">
                        No appointments yet.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div id="mobileCards" class="grid gap-3">
        @forelse($appointments as $appointment)
        <article class="filter-row theme-card overflow-visible rounded-2xl"
                 data-search="{{ strtolower($appointment->full_name.' '.$appointment->contact_number.' '.($appointment->email ?? '').' '.$appointment->service_names.' '.$appointment->status.' '.($appointment->booking_type ?? 'online')) }}"
                 data-status="{{ $appointment->status }}"
                 data-price="{{ $appointment->services_total }}">
            <div class="border-b border-[rgba(164,141,120,.14)] bg-[rgba(230,218,200,.2)] p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-3">
                            @if($appointment->client?->photo_url)
                            <img src="{{ $appointment->client->photo_url }}" alt="{{ $appointment->full_name }}" class="h-11 w-11 rounded-full object-cover ring-2 ring-[rgba(164,141,120,.2)]">
                            @else
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[rgba(164,141,120,.14)] text-sm font-bold text-[var(--desert-rock)]">{{ strtoupper(mb_substr($appointment->full_name, 0, 1)) }}</span>
                            @endif
                            <span class="min-w-0">
                                <h3 class="truncate text-base font-semibold text-[var(--ink)]">{{ $appointment->full_name }}</h3>
                                <p class="mt-1 text-xs text-[var(--muted)]">{{ $appointment->contact_number }}</p>
                                @if($appointment->email)
                                <p class="mt-1 truncate text-xs text-[var(--muted)]">{{ $appointment->email }}</p>
                                @endif
                            </span>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-1">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $statusStyles[$appointment->status] ?? 'bg-stone-50 text-stone-700 ring-stone-200' }}">
                            {{ $appointment->friendly_status }}
                        </span>
                        @if(($appointment->payment_status ?? null) === 'paid')
                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">Paid</span>
                        @elseif(($appointment->payment_status ?? null) === 'partially_paid')
                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">Partially paid</span>
                        @endif
                        @if($appointment->servicePackage)
                            <span class="inline-flex rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700 ring-1 ring-violet-200">{{ $appointment->servicePackage->remaining_sessions }} session(s) left</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="grid gap-3 p-4 text-xs text-[var(--muted)]">
                <div class="grid grid-cols-[82px_1fr] gap-3">
                    <span>Service</span>
                    <span class="text-right font-medium text-[var(--ink)]">
                        {{ $appointment->service_names }}
                        @php
                            $mobileConsentRequirements = collect($appointmentRecords[$appointment->id]['consent_requirements'] ?? []);
                            $mobileSignedConsentCount = $mobileConsentRequirements->where('signed', true)->count();
                        @endphp
                        @if($appointment->services->contains('requires_consent', true))
                        <span class="mt-1 block text-xs font-semibold {{ ($appointmentRecords[$appointment->id]['has_consent'] ?? false) ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ ($appointmentRecords[$appointment->id]['has_consent'] ?? false) ? 'All consent signed' : $mobileSignedConsentCount.' of '.$mobileConsentRequirements->count().' consent signed' }}
                        </span>
                        @endif
                        @if($appointment->party_size > 1)
                        <div class="mt-2 space-y-1 text-xs font-normal text-[var(--muted)]">
                            @foreach($appointment->participants as $participant)
                                <p><strong>{{ $participant->display_name }}:</strong> {{ $participant->services->pluck('name')->join(', ') }}</p>
                            @endforeach
                        </div>
                        @endif
                    </span>
                </div>
                <div class="grid grid-cols-[82px_1fr] gap-3">
                    <span>Amount</span>
                    <span class="text-right font-medium text-[var(--desert-rock)]">PHP {{ number_format($appointment->services_total, 2) }}</span>
                </div>
                <div class="grid grid-cols-[82px_1fr] gap-3">
                    <span>Schedule</span>
                    <span class="text-right font-medium text-[var(--ink)]">{{ $appointment->friendly_date }} at {{ $appointment->formatted_time }}</span>
                </div>
                <div class="grid grid-cols-[82px_1fr] gap-3">
                    <span>Staff</span>
                    <span class="text-right font-medium text-[var(--ink)]">{{ $appointment->assigned_staff_names }}</span>
                </div>
            </div>

            @if($canManage)
            <div class="grid gap-2 border-t border-[rgba(164,141,120,.16)] p-4 sm:grid-cols-2">
                @if($canEdit && $appointment->status === 'pending')
                <button type="button" class="quick-status-btn theme-button rounded-xl px-3 py-2.5 text-xs font-semibold" data-id="{{ $appointment->id }}" data-status="confirmed">Confirm appointment</button>
                @endif
                <button type="button"
                        class="preview-btn muted-button rounded-xl px-3 py-2.5 text-xs font-semibold transition"
                        data-id="{{ $appointment->id }}">
                    Preview
                </button>
                @if($canEdit)
                <button type="button"
                        class="edit-btn muted-button rounded-xl px-3 py-2.5 text-xs font-semibold transition"
                        data-id="{{ $appointment->id }}">
                    Manage
                </button>
                @endif
                @if($canEdit && $appointment->servicePackage)
                <button type="button" class="package-session-btn rounded-xl bg-violet-50 px-3 py-2.5 text-xs font-semibold text-violet-700 ring-1 ring-violet-200" data-id="{{ $appointment->id }}">Package plan</button>
                @endif

                @php
                    $mobileWalkInReadyForPayment = ($appointment->booking_type ?? null) === 'walk-in'
                        && ($appointmentRecords[$appointment->id]['has_consent'] ?? true)
                        && in_array($appointment->status, ['confirmed', 'in_progress'], true);
                @endphp
                @if($canProcessPayment && ($appointment->status === 'completed' || $mobileWalkInReadyForPayment) && ($appointment->payment_status ?? null) !== 'paid')
                <button type="button"
                        class="pay-btn theme-button rounded-xl px-3 py-2.5 text-xs font-semibold transition"
                        data-id="{{ $appointment->id }}">
                    Payment
                </button>
                @elseif($canProcessPayment && ($appointment->status === 'completed' || $mobileWalkInReadyForPayment) && ($appointment->payment_status ?? null) === 'paid' && $appointment->billing_invoice)
                <a href="{{ route('invoices.receipt', $appointment->billing_invoice->id) }}"
                   target="_blank"
                   rel="noopener"
                   class="muted-button rounded-xl px-3 py-2.5 text-center text-xs font-semibold transition">
                    Receipt
                </a>
                @if(($consentRecords[$appointment->id] ?? collect())->isNotEmpty())
                <button type="button"
                        class="consent-btn muted-button rounded-xl px-3 py-2.5 text-center text-xs font-semibold transition"
                        data-id="{{ $appointment->id }}">
                    View consent
                </button>
                @endif
                @endif

            </div>
            @endif
        </article>
        @empty
        <div class="theme-card rounded-2xl px-5 py-16 text-center text-sm text-[var(--muted)]">
            No appointments yet.
        </div>
        @endforelse
    </div>

    @if($appointments->hasPages())
    <div class="theme-card rounded-2xl px-4 py-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-[var(--muted)]">
                Showing {{ $appointments->firstItem() }} to {{ $appointments->lastItem() }} of {{ $appointments->total() }} appointments
            </p>

            <div class="appointments-pagination">
                {{ $appointments->onEachSide(1)->links() }}
            </div>
        </div>
    </div>
    @endif
</section>

@if($canCreateWalkIn)
<div id="walkInModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closeWalkIn()" aria-label="Close walk-in modal"></button>

        <div class="theme-card relative my-4 max-h-[94vh] w-full max-w-2xl overflow-y-auto rounded-2xl">
            <div class="flex items-center justify-between border-b border-[rgba(164,141,120,.16)] px-5 py-4">
                <div>
                    <h2 class="text-lg font-semibold text-[var(--ink)]">New Walk-in</h2>
                    <p class="text-xs text-[var(--muted)]">Create a same-day appointment from the desk.</p>
                </div>
                <button type="button" class="muted-button rounded-lg px-3 py-1.5 text-sm" onclick="closeWalkIn()">Close</button>
            </div>

            <form id="walkInForm" class="space-y-4 px-5 py-5">
                @csrf
                <input type="hidden" name="client_id" id="walkInClientId">

                <div class="flex items-center gap-3"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-[var(--desert-rock)] text-xs font-bold text-white">1</span><div><h3 class="text-sm font-semibold text-[var(--ink)]">Client</h3><p class="text-[11px] text-[var(--muted)]">Search returning clients or enter new details.</p></div></div>

                <div class="relative">
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Full name</label>
                    <input type="text" id="walkInFullName" name="full_name" class="theme-field px-3 py-2.5" autocomplete="off" required>
                    <div id="walkInClientSuggestions" class="absolute z-50 mt-1 hidden max-h-64 w-full overflow-y-auto rounded-xl border border-[rgba(164,141,120,.24)] bg-[var(--feather-white)] p-1 shadow-xl"></div>
                    <p id="walkInClientHint" class="mt-1.5 text-xs text-[var(--muted)]">Type at least 2 characters to find a returning client.</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Contact number</label>
                    <input type="text" id="walkInContactNumber" name="contact_number" class="theme-field px-3 py-2.5" placeholder="09XXXXXXXXX" required>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Email address <span class="font-normal">(optional)</span></label>
                    <input type="email" id="walkInEmail" name="email" class="theme-field px-3 py-2.5" placeholder="client@example.com">
                </div>

                <div class="flex items-center gap-3 border-t border-[rgba(164,141,120,.14)] pt-4"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-[var(--desert-rock)] text-xs font-bold text-white">2</span><div><h3 class="text-sm font-semibold text-[var(--ink)]">Services</h3><p class="text-[11px] text-[var(--muted)]">Filter by category, then select one or more services.</p></div></div>

                <div id="walkInPackageSection" class="hidden">
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Existing package <span class="font-normal">(optional)</span></label>
                    <select id="walkInServicePackage" name="service_package_id" class="theme-field px-3 py-2.5">
                        <option value="">Start a new service/package</option>
                    </select>
                    <p class="mt-1.5 text-xs text-[var(--muted)]">Choose a package to use one of the client’s remaining sessions.</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Service category</label>
                    <select id="walkInServiceCategory" class="theme-field px-3 py-2.5" required>
                        <option value="">Select a category</option>
                        @foreach(($services ?? collect())->pluck('category')->unique() as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Service</label>
                    <div id="walkInService" class="grid max-h-64 gap-2 overflow-y-auto rounded-xl border border-[rgba(164,141,120,.25)] bg-[rgba(250,249,246,.92)] p-2 sm:grid-cols-2">
                        @foreach($services ?? [] as $service)
                        <label class="walk-in-service-option flex cursor-pointer items-start gap-3 rounded-lg border border-transparent p-2.5 transition hover:bg-white" data-category="{{ $service->category }}">
                            <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" class="walk-in-service-choice mt-1 rounded border-[var(--soft-sandstone)]"
                                   data-category="{{ $service->category }}" data-requires-consent="{{ $service->requires_consent ? '1' : '0' }}" data-duration="{{ $service->duration }}" data-price="{{ $service->price }}" data-session-count="{{ $service->session_count }}">
                            <span class="min-w-0 flex-1"><strong class="block text-xs text-[var(--ink)]">{{ $service->name }}</strong><span class="mt-1 block text-[10px] text-[var(--muted)]">{{ $service->category }}</span></span>
                            <strong class="shrink-0 text-xs text-[var(--desert-rock)]">PHP {{ number_format($service->price, 2) }}</strong>
                        </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-[var(--muted)]">Tap every service the client wants. Packages must be booked alone.</p>
                    <div id="walkInServiceSummary" class="mt-2 rounded-lg bg-[rgba(230,218,200,.3)] px-3 py-2 text-xs font-semibold text-[var(--ink)]">No services selected</div>
                </div>

                <div class="flex items-center gap-3 border-t border-[rgba(164,141,120,.14)] pt-4"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-[var(--desert-rock)] text-xs font-bold text-white">3</span><div><h3 class="text-sm font-semibold text-[var(--ink)]">Visit</h3><p class="text-[11px] text-[var(--muted)]">Set the party size, schedule, and optional initial staff.</p></div></div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Number of clients</label>
                        <input type="number" id="walkInPartySize" name="party_size" min="1" max="10" value="1" class="theme-field px-3 py-2.5" required>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Date</label>
                        <div class="date-entry">
                            <input type="text" id="walkInDate" name="date" value="{{ now()->toDateString() }}" class="theme-field px-3 py-2.5" inputmode="numeric" pattern="\d{4}-\d{2}-\d{2}" placeholder="YYYY-MM-DD" required>
                            <input type="date" value="{{ now()->toDateString() }}" class="theme-field date-picker-button px-2 py-2.5" aria-label="Pick walk-in date" data-date-picker-for="walkInDate">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Time</label>
                        <select id="walkInTime" name="time" class="theme-field px-3 py-2.5" required>
                            <option value="">Select time</option>
                            @for($minutes = 9 * 60; $minutes <= 19 * 60; $minutes += 30)
                                @php($slot = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60))
                                <option value="{{ $slot }}">{{ \Carbon\Carbon::createFromFormat('H:i', $slot)->format('g:i A') }}</option>
                            @endfor
                        </select>
                    </div>
                </div>

                @if($canAssign)
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Initial staff <span class="font-normal">(optional)</span></label>
                    <select multiple size="4" id="walkInAssignedTo" name="assigned_staff_ids[]" class="theme-field max-h-32 px-3 py-2.5">
                        @foreach($staff ?? [] as $member)
                        <option value="{{ $member->id }}">{{ $member->name }}</option>
                        @endforeach
                    </select>
                    <p class="staff-picker-hint mt-1.5">Applied initially to every selected service. Use Manage afterward to assign different staff per client or service.</p>
                </div>
                @endif

                <div id="walkInConsentSection" class="hidden rounded-2xl border border-rose-200 bg-rose-50/60 p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#c98fa0] text-lg font-bold text-white">!</span>
                        <div>
                            <h3 class="text-sm font-bold text-[var(--ink)]">Client consent required</h3>
                            <p class="mt-1 text-xs leading-relaxed text-[var(--muted)]">One or more selected services require a consent form. Create the appointment first, then open it and click <strong class="text-[var(--ink)]">Complete Consent</strong>. The full service-specific form will open for the client to fill out, read, and sign in the shop.</p>
                            <p id="walkInConsentHint" class="mt-2 text-xs font-semibold text-[#a86678]">Consent must be completed before treatment begins.</p>
                        </div>
                    </div>
                </div>

                <div class="grid gap-2 pt-2 sm:grid-cols-2">
                    <button type="button" class="muted-button rounded-xl px-4 py-2.5 text-sm font-semibold" onclick="closeWalkIn()">Cancel</button>
                    <button type="submit" id="walkInSubmitBtn" class="theme-button rounded-xl px-4 py-2.5 text-sm font-semibold transition">Create appointment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if($canEdit)
<div id="packageSessionModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closePackageSessionModal()" aria-label="Close package plan"></button>
        <div class="theme-card relative w-full max-w-xl overflow-hidden rounded-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-[rgba(164,141,120,.16)] px-5 py-4">
                <div><h2 class="text-lg font-semibold text-[var(--ink)]">Package Session Plan</h2><p id="packageSessionMeta" class="mt-1 text-xs text-[var(--muted)]"></p></div>
                <button type="button" class="muted-button rounded-lg px-3 py-1.5 text-sm" onclick="closePackageSessionModal()">Close</button>
            </div>
            <div class="px-5 py-5">
                <div class="rounded-xl bg-violet-50 p-4 ring-1 ring-violet-100">
                    <div class="flex items-center justify-between gap-3"><span class="text-xs font-semibold uppercase tracking-wide text-violet-700">Progress</span><strong id="packageSessionProgress" class="text-sm text-violet-800"></strong></div>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-violet-100"><div id="packageSessionProgressBar" class="h-full rounded-full bg-violet-500"></div></div>
                </div>
                <div id="packageSessionTimeline" class="mt-5 space-y-3"></div>
                <form id="packageSessionForm" class="mt-5 space-y-4 border-t border-[rgba(164,141,120,.16)] pt-5">
                    <input type="hidden" id="packageSessionPackageId">
                    <div id="packageSessionFields">
                        <h3 class="text-sm font-semibold text-[var(--ink)]">Schedule next session</h3>
                        <p class="mt-1 text-xs text-[var(--muted)]">A package cannot have two active sessions on the same date.</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2"><div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Date</label><div class="date-entry"><input id="packageSessionDate" type="text" class="theme-field px-3 py-2.5" inputmode="numeric" pattern="\d{4}-\d{2}-\d{2}" placeholder="YYYY-MM-DD" required><input type="date" min="{{ now()->toDateString() }}" class="theme-field date-picker-button px-2 py-2.5" aria-label="Pick package session date" data-date-picker-for="packageSessionDate"></div></div><div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Time</label><select id="packageSessionTime" class="theme-field px-3 py-2.5" required><option value="">Select a time</option>@for($minutes = 9 * 60; $minutes <= 19 * 60; $minutes += 30)@php($slot = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60))<option value="{{ $slot }}">{{ \Carbon\Carbon::createFromFormat('H:i', $slot)->format('g:i A') }}</option>@endfor</select></div></div>
                        <div class="mt-3"><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Session notes <span class="font-normal">(optional)</span></label><textarea id="packageSessionNotes" rows="2" class="theme-field resize-none px-3 py-2.5"></textarea></div>
                        <button type="submit" id="packageSessionSubmit" class="theme-button mt-4 w-full rounded-xl px-4 py-3 text-sm font-semibold">Schedule next session</button>
                    </div>
                    <p id="packageSessionUnavailable" class="hidden rounded-xl bg-stone-100 p-4 text-center text-sm text-stone-600">All package sessions are already completed or reserved.</p>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

<div id="previewModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closePreviewModal()" aria-label="Close preview modal"></button>

        <div class="theme-card relative max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-[rgba(164,141,120,.16)] px-5 py-4">
                <div>
                    <h2 class="text-lg font-semibold text-[var(--ink)]">Appointment Preview</h2>
                    <p id="previewModalMeta" class="mt-1 text-xs text-[var(--muted)]"></p>
                </div>
                <button type="button" class="muted-button rounded-lg px-3 py-1.5 text-sm" onclick="closePreviewModal()">Close</button>
            </div>

            <div class="grid gap-3 px-5 py-5 sm:grid-cols-2">
                <div class="rounded-xl bg-[rgba(230,218,200,.28)] p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Client</p>
                    <p id="previewClient" class="mt-1 font-semibold text-[var(--ink)]"></p>
                    <p id="previewContact" class="mt-1 text-sm text-[var(--muted)]"></p>
                    <p id="previewEmail" class="mt-1 text-sm text-[var(--muted)]"></p>
                </div>
                <div class="rounded-xl bg-[rgba(230,218,200,.28)] p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Service</p>
                    <p id="previewService" class="mt-1 font-semibold text-[var(--ink)]"></p>
                    <p id="previewAmount" class="mt-1 text-sm text-[var(--desert-rock)]"></p>
                </div>
                <div class="rounded-xl bg-[rgba(230,218,200,.28)] p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Schedule</p>
                    <p id="previewSchedule" class="mt-1 font-semibold text-[var(--ink)]"></p>
                    <p id="previewBooking" class="mt-1 text-sm text-[var(--muted)]"></p>
                </div>
                <div class="rounded-xl bg-[rgba(230,218,200,.28)] p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Status</p>
                    <p id="previewStatus" class="mt-1 font-semibold capitalize text-[var(--ink)]"></p>
                    <p id="previewAssigned" class="mt-1 text-sm text-[var(--muted)]"></p>
                </div>
                <div class="rounded-xl border border-[rgba(164,141,120,.18)] bg-white p-4 sm:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Service assignments</p>
                    <div id="previewServiceAssignments" class="mt-3 space-y-3"></div>
                </div>
                <div class="rounded-xl bg-[rgba(230,218,200,.28)] p-4 sm:col-span-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Notes</p>
                    <p id="previewNotes" class="mt-1 text-sm leading-relaxed text-[var(--ink)]"></p>
                </div>
                <div class="rounded-xl border border-[rgba(164,141,120,.18)] bg-white p-4 sm:col-span-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Client Consent</p>
                        <span id="previewConsentStatus" class="rounded-full px-2.5 py-1 text-xs font-semibold"></span>
                    </div>
                    <p id="previewConsentMeta" class="mt-2 text-xs text-[var(--muted)]"></p>
                    <div id="previewConsentDetails" class="mt-4 hidden space-y-4">
                        <div>
                            <p class="text-xs font-semibold text-[var(--muted)]">Recorded terms</p>
                            <p id="previewConsentText" class="mt-1 whitespace-pre-line rounded-xl bg-[rgba(230,218,200,.28)] p-3 text-sm leading-relaxed text-[var(--ink)]"></p>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-[var(--muted)]">Client signature</p>
                            <div class="mt-1 rounded-xl border border-[rgba(164,141,120,.18)] bg-white p-3">
                                <img id="previewConsentSignature" src="" alt="Client consent signature" class="max-h-40 w-full object-contain">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($canEdit)
<div id="editAppointmentModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closeEditAppointmentModal()" aria-label="Close edit appointment modal"></button>

        <div class="theme-card relative my-3 w-full max-w-4xl overflow-visible rounded-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-[rgba(164,141,120,.16)] px-5 py-4">
                <div>
                    <h2 class="text-lg font-semibold text-[var(--ink)]">Manage Appointment</h2>
                    <p class="text-xs text-[var(--muted)]">Assign the work, track each service, then update booking details if needed.</p>
                </div>
                <button type="button" class="muted-button rounded-lg px-3 py-1.5 text-sm" onclick="closeEditAppointmentModal()">Close</button>
            </div>

            <form id="editAppointmentForm" class="space-y-4 px-5 py-5">
                @csrf
                <input type="hidden" name="appointment_id" id="edit_appointment_id">

                <div id="editOperationalBanner" class="flex flex-col gap-3 rounded-xl border border-[rgba(164,141,120,.2)] bg-[rgba(230,218,200,.22)] p-3 sm:flex-row sm:items-center sm:justify-between">
                    <div><span class="text-[10px] font-semibold uppercase tracking-wider text-[var(--muted)]">Booking status</span><p id="editOperationalStatus" class="mt-0.5 text-sm font-semibold capitalize text-[var(--ink)]"></p><p id="editOperationalHint" class="mt-1 text-xs text-[var(--muted)]"></p></div>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        <button type="button" id="cancelAppointmentFromManage" class="rounded-xl bg-rose-50 px-4 py-2.5 text-xs font-semibold text-rose-700 ring-1 ring-rose-200">Cancel appointment</button>
                        <button type="button" id="confirmAppointmentFromManage" class="theme-button hidden rounded-xl px-4 py-2.5 text-xs font-semibold">Confirm appointment</button>
                    </div>
                </div>

                <details id="editBookingDetails" class="rounded-xl border border-[rgba(164,141,120,.2)] bg-white/60">
                    <summary class="cursor-pointer list-none px-4 py-3 text-sm font-semibold text-[var(--ink)]">Booking details <span class="float-right hidden text-xs font-normal text-[var(--muted)] sm:inline">Edit client, schedule or status</span></summary>
                    <div class="space-y-4 border-t border-[rgba(164,141,120,.14)] p-4">

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Full name</label>
                        <input id="edit_full_name" name="full_name" class="theme-field px-3 py-2.5" required>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Contact number</label>
                        <input id="edit_contact_number" name="contact_number" class="theme-field px-3 py-2.5" required>
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Email address <span class="font-normal">(optional)</span></label>
                    <input id="edit_email" type="email" name="email" class="theme-field px-3 py-2.5" placeholder="client@example.com">
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Number of clients</label>
                        <input id="edit_party_size" type="number" name="party_size" min="1" max="10" class="theme-field px-3 py-2.5" required>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-3"><div><label class="block text-xs font-semibold text-[var(--muted)]">Booked services</label><p id="editServiceSummary" class="mt-1 text-xs text-[var(--ink)]"></p></div><button type="button" id="toggleServiceCatalog" class="muted-button shrink-0 rounded-lg px-3 py-2 text-xs font-semibold">Change services</button></div>
                    <div id="editServiceCatalog" class="mt-3 hidden">
                    <select id="edit_service_id" name="service_ids[]" multiple size="5" class="theme-field px-3 py-2.5" required>
                        @foreach($services ?? [] as $service)
                        <option value="{{ $service->id }}" data-duration="{{ $service->duration }}">{{ $service->name }}</option>
                        @endforeach
                    </select>
                    </div>
                    <p id="editServiceLockHint" class="mt-1 hidden text-xs text-amber-700">Service cannot be changed after payment.</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Date</label>
                        <div class="date-entry">
                            <input id="edit_date" type="text" name="date" class="theme-field px-3 py-2.5" inputmode="numeric" pattern="\d{4}-\d{2}-\d{2}" placeholder="YYYY-MM-DD" required>
                            <input type="date" class="theme-field date-picker-button px-2 py-2.5" aria-label="Pick appointment date" data-date-picker-for="edit_date">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Time</label>
                        <input id="edit_time" type="time" name="time" min="09:00" max="19:00" step="1800" class="theme-field px-3 py-2.5" required>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Overall booking status</label>
                        <select id="edit_status" name="status" class="theme-field px-3 py-2.5" required>
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="in_progress" disabled>In progress — controlled by services</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="completed" disabled>Completed automatically after all services</option>
                            <option value="rescheduled" disabled>Rescheduled — moved to a new appointment</option>
                        </select>
                        <p class="mt-1 text-[11px] text-[var(--muted)]">Reception confirms or cancels a booking. Completion is calculated from its services.</p>
                    </div>
                </div>
                    </div>
                </details>

                <div id="editGuidedWorkflowSection">
                    <div class="mb-2 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div><label class="block text-sm font-semibold text-[var(--ink)]">Guided service workflow</label><p class="mt-1 text-xs text-[var(--muted)]">Complete each step in order: assign staff, collect consent, then deliver the service.</p></div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" id="addServiceFromWorkflow" class="theme-button rounded-lg px-3 py-2 text-xs font-semibold">Add service</button>
                            <span id="editAssignmentProgress" class="text-xs font-semibold text-[var(--desert-rock)]"></span>
                        </div>
                    </div>
                    <div id="addServicePanel" class="mb-3 hidden rounded-xl border border-[rgba(164,141,120,.2)] bg-white/70 p-3">
                        <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto]">
                            <select id="additional_service_id" class="theme-field px-3 py-2 text-sm">
                                <option value="">Select additional service</option>
                            </select>
                            <button type="button" id="appendAdditionalService" class="theme-button rounded-lg px-3 py-2 text-xs font-semibold">Add to appointment</button>
                        </div>
                    </div>
                    <div class="mb-3 grid gap-2 sm:grid-cols-3">
                        <div id="workflowAssignStep" class="rounded-xl border border-[rgba(164,141,120,.2)] bg-white px-3 py-2"><span class="text-[10px] font-bold uppercase text-[var(--muted)]">1 · Assign staff</span><p id="workflowAssignStatus" class="mt-1 text-xs font-semibold text-[var(--ink)]">Select staff for each service</p><button type="button" id="workflowAssignAction" class="theme-button mt-2 rounded-lg px-2.5 py-1.5 text-[11px] font-semibold">Assign staff</button></div>
                        <div class="rounded-xl border border-[rgba(164,141,120,.2)] bg-white px-3 py-2"><span class="text-[10px] font-bold uppercase text-[var(--muted)]">2 · Client consent</span><p id="workflowConsentStatus" class="mt-1 text-xs font-semibold text-[var(--ink)]">Available after assignment</p><div class="mt-2 flex gap-2"><button type="button" id="workflowConsentStep" class="sign-consent-btn theme-button rounded-lg px-2.5 py-1.5 text-[11px] font-semibold disabled:cursor-not-allowed disabled:opacity-50">Complete consent</button><button type="button" id="workflowViewConsent" class="consent-btn muted-button hidden rounded-lg px-2.5 py-1.5 text-[11px] font-semibold">View consent</button></div></div>
                        <div id="workflowServiceStep" class="rounded-xl border border-[rgba(164,141,120,.2)] bg-white px-3 py-2 opacity-50"><span class="text-[10px] font-bold uppercase text-[var(--muted)]">3 · Service</span><p class="mt-1 text-xs font-semibold text-[var(--ink)]">Start after consent</p></div>
                    </div>
                    <div id="editServiceAssignments" class="service-workspace space-y-3"></div>
                </div>

                <div id="editNotesSection">
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Notes</label>
                    <textarea id="edit_notes" name="notes" rows="3" class="theme-field resize-none px-3 py-2.5"></textarea>
                </div>

                <div class="grid gap-2 pt-2 sm:grid-cols-2">
                    <button type="button" class="muted-button rounded-xl px-4 py-2.5 text-sm font-semibold" onclick="closeEditAppointmentModal()">Cancel</button>
                    <button type="submit" id="editAppointmentSubmitBtn" class="theme-button rounded-xl px-4 py-2.5 text-sm font-semibold transition">Save changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<div id="completeServiceConfirmModal" class="fixed inset-0 hidden" style="z-index: 9999;" role="dialog" aria-modal="true" aria-labelledby="completeServiceConfirmTitle">
    <div class="flex min-h-full items-center justify-center p-4">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" data-completion-cancel aria-label="Cancel completion"></button>
        <div class="theme-card relative w-full max-w-md rounded-2xl p-5 shadow-2xl">
            <div class="flex h-11 w-11 items-center justify-center rounded-full bg-amber-50 text-xl text-amber-700">✓</div>
            <h2 id="completeServiceConfirmTitle" class="mt-4 text-lg font-semibold text-[var(--ink)]">Complete this service?</h2>
            <p class="mt-2 text-sm leading-relaxed text-[var(--muted)]"><strong id="completeServiceConfirmName" class="text-[var(--ink)]"></strong> will be marked completed. This may also complete the whole appointment.</p>
            <p class="mt-3 rounded-xl bg-[rgba(230,218,200,.28)] px-3 py-2 text-xs font-medium text-[var(--muted)]">Please confirm only after the service has actually finished.</p>
            <div class="mt-5 grid grid-cols-2 gap-2">
                <button type="button" class="muted-button rounded-xl px-4 py-2.5 text-sm font-semibold" data-completion-cancel>Go back</button>
                <button type="button" id="confirmServiceCompletion" class="theme-button rounded-xl px-4 py-2.5 text-sm font-semibold">Confirm completion</button>
            </div>
        </div>
    </div>
</div>

<div id="storeConsentModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closeStoreConsent()" aria-label="Close consent form"></button>
        <div class="theme-card relative w-full max-w-2xl rounded-2xl p-5">
            <div class="mb-4 flex items-start justify-between gap-3"><div><p class="text-[10px] font-semibold uppercase tracking-[.18em] text-[var(--desert-rock)]">Reception checklist</p><h2 class="mt-1 text-lg font-semibold text-[var(--ink)]">Client consent</h2><p id="storeConsentClient" class="mt-1 text-xs text-[var(--muted)]"></p></div><button type="button" onclick="closeStoreConsent()" class="muted-button rounded-lg px-3 py-1.5 text-sm">Close</button></div>
            <form id="storeConsentForm">
                <input type="hidden" id="storeConsentAppointmentId">
                <div id="storeConsentSection" class="rounded-2xl border border-[rgba(164,141,120,.22)] bg-[rgba(250,249,246,.8)] p-4">
                    <div id="storeConsentProgress" class="mb-4 rounded-xl bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800"></div>
                    <div id="storeConsentChoice"><div class="flex items-center gap-2"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-[var(--desert-rock)] text-[10px] font-bold text-white">1</span><label class="text-xs font-semibold text-[var(--ink)]">Choose the client and consent form</label></div><select id="storeConsentRequirement" class="theme-field mt-2 px-3 py-2.5"></select></div>
                    @foreach(config('consent-forms') as $consentForm)
                        @include($consentForm['view'])
                    @endforeach
                    <div id="storeConsentDefaultSigningArea">
                        <div id="storeConsentSigningControls">
                            <div class="mt-4"><p class="text-xs font-semibold text-[var(--ink)]">Consent &amp; acknowledgement</p><div class="mt-2 rounded-xl bg-white p-3"><p id="storeConsentServices" class="text-xs font-semibold text-[var(--desert-rock)]"></p><p id="storeConsentTerms" class="mt-2 max-h-48 overflow-y-auto whitespace-pre-line text-sm leading-relaxed text-[var(--ink)]"></p></div></div>
                            <label class="mt-3 flex items-start gap-2 rounded-xl border border-[rgba(164,141,120,.18)] bg-white/70 p-3 text-xs font-medium text-[var(--ink)]"><input id="storeConsentAccepted" type="checkbox" class="mt-0.5 h-4 w-4 accent-[var(--desert-rock)]"> <span>The client confirms that they have read, understood, and accepted these terms.</span></label>
                            <div class="mt-4 flex items-center gap-2"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-[var(--desert-rock)] text-[10px] font-bold text-white">3</span><p class="text-xs font-semibold text-[var(--ink)]">Ask the client to sign below</p></div>
                            <div class="mt-2 rounded-xl border border-[rgba(164,141,120,.22)] bg-white p-2"><canvas id="storeConsentCanvas" class="h-36 w-full touch-none rounded-lg bg-white"></canvas></div>
                            <input type="hidden" id="storeConsentSignature">
                            <div class="mt-2 flex justify-between gap-3"><p id="storeConsentHint" class="text-xs text-amber-700"></p><button type="button" onclick="clearStoreConsentSignature()" class="text-xs font-semibold text-[var(--desert-rock)]">Clear signature</button></div>
                        </div>
                    </div>
                </div>
                <div class="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" onclick="closeStoreConsent()" class="muted-button rounded-xl px-4 py-3 text-sm font-semibold">Cancel</button>
                    <button type="submit" id="storeConsentSubmit" class="theme-button rounded-xl px-4 py-3 text-sm font-semibold">Save this consent</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="consentViewModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closeConsentView()" aria-label="Close consent modal"></button>

        <div class="theme-card relative w-full max-w-2xl overflow-hidden rounded-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-[rgba(164,141,120,.16)] px-5 py-4">
                <div>
                    <h2 class="text-lg font-semibold text-[var(--ink)]">Signed Consent</h2>
                    <p id="consentViewMeta" class="mt-1 text-xs text-[var(--muted)]"></p>
                </div>
                <button type="button" class="muted-button rounded-lg px-3 py-1.5 text-sm" onclick="closeConsentView()">Close</button>
            </div>

            <div class="space-y-4 px-5 py-5">
                <select id="consentViewRecord" class="theme-field hidden px-3 py-2.5"></select>
                <div id="consentViewFacial" class="hidden overflow-hidden rounded-2xl border border-rose-100 bg-[#fffdfc]">
                    <div class="bg-rose-50/60 px-5 py-5 text-center">
                        <img src="{{ asset('images/martinis-logo.png') }}" alt="Martinis & Manicures" class="mx-auto h-14 w-auto object-contain">
                        <h3 class="mt-3 text-lg font-bold uppercase tracking-wide text-[#d69cab]">Facial Treatment Consent Form</h3>
                    </div>
                    <div class="space-y-5 p-5">
                        <div><h4 class="border-b border-rose-100 pb-2 text-sm font-bold">Client Information</h4><dl id="consentViewClientInfo" class="mt-3 grid gap-3 text-sm sm:grid-cols-2"></dl></div>
                        <div><h4 class="border-b border-rose-100 pb-2 text-sm font-bold">Medical &amp; Skin History</h4><dl id="consentViewHistory" class="mt-3 space-y-2 text-sm"></dl></div>
                    </div>
                </div>
                <div id="consentViewFilledForm" class="hidden overflow-hidden rounded-2xl border border-rose-100 bg-[#fffdfc]">
                    <div class="bg-rose-50/60 px-5 py-5 text-center"><img src="{{ asset('images/martinis-logo.png') }}" alt="Martinis & Manicures" class="mx-auto h-14 w-auto"><h3 id="consentViewFormTitle" class="mt-3 text-lg font-bold uppercase tracking-wide text-[#d69cab]"></h3></div>
                    <div class="space-y-5 p-4 sm:p-6"><dl id="consentViewFormClient" class="grid gap-3 text-sm sm:grid-cols-2"></dl><div><h4 class="border-b border-rose-100 pb-2 text-sm font-bold">Completed Form Details</h4><dl id="consentViewFormDetails" class="mt-3 grid gap-2 text-sm sm:grid-cols-2"></dl></div></div>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Consent text</p>
                    <p id="consentViewText" class="mt-2 rounded-xl bg-[rgba(230,218,200,.3)] p-4 text-sm leading-relaxed text-[var(--ink)]"></p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Signature</p>
                    <div class="mt-2 rounded-xl border border-[rgba(164,141,120,.18)] bg-white p-3">
                        <img id="consentViewSignature" src="" alt="Client signature" class="max-h-56 w-full object-contain">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="paymentModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-end justify-center p-4 sm:items-center">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closePayment()" aria-label="Close payment modal"></button>

        <div class="theme-card relative w-full max-w-lg overflow-hidden rounded-2xl">
            <div class="flex items-center justify-between border-b border-[rgba(164,141,120,.16)] px-5 py-4">
                <div>
                    <h2 class="text-lg font-semibold text-[var(--ink)]">Process Payment</h2>
                    <p class="text-xs text-[var(--muted)]">Accept a full payment or record an installment.</p>
                </div>
                <button type="button" class="muted-button rounded-lg px-3 py-1.5 text-sm" onclick="closePayment()">Close</button>
            </div>

            <form id="paymentForm" class="space-y-4 px-5 py-5">
                @csrf
                <input type="hidden" name="appointment_id" id="payment_appointment_id">

                <div class="rounded-xl border border-[rgba(164,141,120,.18)] bg-[rgba(230,218,200,.32)] p-4 text-sm">
                    <div class="flex justify-between gap-4 text-[var(--muted)]">
                        <span>Service</span>
                        <span id="pm_service_price" class="font-semibold text-[var(--ink)]">PHP 0.00</span>
                    </div>
                    <div id="pm_existing_add_ons_row" class="mt-2 hidden justify-between gap-4 text-[var(--muted)]">
                        <span>Existing add-ons</span>
                        <span id="pm_existing_add_ons" class="font-semibold text-[var(--ink)]">PHP 0.00</span>
                    </div>
                    <div id="pm_new_add_ons_row" class="mt-2 hidden justify-between gap-4 rounded-lg bg-[rgba(230,218,200,.28)] px-3 py-2 text-[var(--ink)]">
                        <span class="font-semibold">New add-ons</span>
                        <span id="pm_new_add_ons" class="font-semibold">PHP 0.00</span>
                    </div>
                    <div id="pm_membership_fee_row" class="mt-2 hidden justify-between gap-4 rounded-lg bg-emerald-50 px-3 py-2 text-emerald-800">
                        <span id="pm_membership_fee_label" class="font-semibold">Membership fee</span>
                        <span id="pm_membership_fee_amount" class="font-semibold">PHP 0.00</span>
                    </div>
                    <div id="pm_membership_row" class="mt-2 hidden justify-between gap-4 rounded-lg bg-emerald-50 px-3 py-2 text-emerald-800">
                        <span id="pm_membership_name" class="font-semibold">Membership</span>
                        <span id="pm_membership_discount" class="font-semibold"></span>
                    </div>
                    <div id="pm_discount_row" class="mt-2 hidden justify-between gap-4 rounded-lg bg-amber-50 px-3 py-2 text-amber-800">
                        <span id="pm_discount_label" class="font-semibold">Discount</span>
                        <span id="pm_discount_amount" class="font-semibold">-PHP 0.00</span>
                    </div>
                    <div class="mt-3 flex justify-between gap-4 border-t border-[rgba(164,141,120,.18)] pt-3">
                        <span class="font-semibold text-[var(--ink)]">Total</span>
                        <span id="pm_total" class="font-bold text-[var(--desert-rock)]">PHP 0.00</span>
                    </div>
                    <div class="mt-2 flex justify-between gap-4 text-[var(--muted)]">
                        <span>Already paid</span>
                        <span id="pm_paid" class="font-semibold text-[var(--ink)]">PHP 0.00</span>
                    </div>
                    <div class="mt-2 flex justify-between gap-4 text-[var(--muted)]">
                        <span>Remaining balance</span>
                        <span id="pm_balance" class="font-semibold text-rose-700">PHP 0.00</span>
                    </div>
                    <div class="mt-2 flex justify-between gap-4 text-[var(--muted)]">
                        <span>Clients</span>
                        <span id="pm_clients" class="font-semibold text-[var(--ink)]">1</span>
                    </div>
                    <div class="mt-2 flex justify-between gap-4 text-[var(--muted)]">
                        <span>Client services</span>
                        <span class="font-semibold text-[var(--ink)]">Priced individually</span>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-3"><div><label class="block text-xs font-semibold text-[var(--muted)]">Product add-ons <span class="font-normal">(optional)</span></label><p class="mt-1 text-[11px] text-[var(--muted)]">Added to this invoice only. Stock is not tracked.</p></div><button type="button" id="addPaymentAddOn" class="muted-button shrink-0 rounded-lg px-3 py-2 text-xs font-semibold">+ Add item</button></div>
                    <div id="paymentAddOnRows" class="mt-3 space-y-2"></div>
                    <div id="paymentAddOnSummary" class="mt-2 hidden justify-between rounded-lg bg-[rgba(230,218,200,.28)] px-3 py-2 text-xs"><span>New add-ons</span><strong id="paymentAddOnTotal" class="text-[var(--desert-rock)]">PHP 0.00</strong></div>
                </div>

                <div>
                    <div id="paymentVariablePricing" class="space-y-3"></div>
                </div>

                <div id="paymentMembershipAvailBox" class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3">
                    <label class="flex items-start gap-2 text-sm font-semibold text-emerald-900">
                        <input id="payment_avail_membership" name="avail_membership" value="1" type="checkbox" class="mt-1 accent-emerald-700">
                        <span>Client avails membership now</span>
                    </label>
                    <div id="paymentMembershipFields" class="mt-3 hidden space-y-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Membership plan</label>
                            <select id="payment_membership_plan_id" name="membership_plan_id" class="theme-field px-3 py-2.5">
                                <option value="">Select membership</option>
                                @foreach($membershipPlans as $plan)
                                    <option value="{{ $plan->id }}"
                                            data-price="{{ $plan->price }}"
                                            data-discount-type="{{ $plan->discount_type }}"
                                            data-discount-value="{{ $plan->discount_value }}">
                                        {{ $plan->name }} - PHP {{ number_format($plan->price, 2) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Membership amount</label>
                                <input id="payment_membership_price_paid" name="membership_price_paid" type="number" min="0" step="0.01" class="theme-field px-3 py-2.5">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Valid until</label>
                                <input id="payment_membership_expires_at" name="membership_expires_at" type="date" class="theme-field px-3 py-2.5">
                            </div>
                        </div>
                        <p class="text-xs text-emerald-800">The membership discount will apply to this service payment, and the membership fee is added to the amount due.</p>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Discount</label><select name="discount_type" id="payment_discount_type" class="theme-field px-3 py-2.5"><option value="none">No discount</option><option value="percent">Percentage (%)</option><option value="fixed">Fixed amount (PHP)</option></select></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Discount value</label><input type="number" name="discount_value" id="payment_discount_value" min="0" step="0.01" value="0" class="theme-field px-3 py-2.5"></div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Payment type</label>
                    <select name="payment_type" id="payment_type" class="theme-field px-3 py-2.5" required>
                        <option value="full">Full remaining balance</option>
                        <option value="per_client">Pay selected client(s)</option>
                        <option value="partial">Partial payment</option>
                    </select>
                </div>

                <div id="paymentClientCountField" class="hidden">
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Select client(s) paying now</label>
                    <input type="hidden" name="client_count" id="payment_client_count" value="1">
                    <div id="paymentParticipantChoices" class="space-y-2"></div>
                    <p id="paymentClientHint" class="mt-1 text-xs text-[var(--muted)]"></p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Amount to collect</label>
                    <input type="number" name="amount" id="payment_amount" min="0.01" step="0.01" class="theme-field px-3 py-2.5" readonly required>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Payment method</label>
                    <select name="method" id="payment_method" class="theme-field px-3 py-2.5" required>
                        <option value="">Select method</option>
                        <option value="cash">Cash</option>
                        <option value="gcash">GCash</option>
                        <option value="card">Credit/Debit Card</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Notes</label>
                    <textarea name="notes" rows="2" class="theme-field resize-none px-3 py-2.5" placeholder="Optional"></textarea>
                </div>

                <div class="grid gap-2 pt-2 sm:grid-cols-2">
                    <button type="button" class="muted-button rounded-xl px-4 py-2.5 text-sm font-semibold" onclick="closePayment()">Cancel</button>
                    <button type="submit" id="paymentSubmitBtn" class="theme-button rounded-xl px-4 py-2.5 text-sm font-semibold transition">Confirm payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const csrfToken = @json(csrf_token());
const paymentModal = document.getElementById('paymentModal');
const paymentForm = document.getElementById('paymentForm');
const walkInModal = document.getElementById('walkInModal');
const consentRecords = @json($consentRecords);
const appointmentRecords = @json($appointmentRecords);
const staffRecords = @json(($staff ?? collect())->map(fn ($member) => ['id' => $member->id, 'name' => $member->name])->values());
const canEditAssignments = @json($canEdit);
const membershipPlanRecords = @json($membershipPlanRecords);
let currentServicePrice = 0;
let currentInvoiceTotal = 0;
let currentInvoicePaid = 0;
let currentInvoiceBalance = 0;
let currentPaymentAppointment = null;
let paymentAddOnIndex = 0;

document.addEventListener('change', (event) => {
    const picker = event.target.closest('[data-date-picker-for], [data-date-picker-for-class]');
    if (!picker) return;

    const target = picker.dataset.datePickerFor
        ? document.getElementById(picker.dataset.datePickerFor)
        : picker.closest('.date-entry')?.querySelector(`.${picker.dataset.datePickerForClass}`);

    if (target) target.value = picker.value;
});

document.addEventListener('input', (event) => {
    if (!event.target.matches('input[pattern="\\d{4}-\\d{2}-\\d{2}"]')) return;

    const picker = event.target.closest('.date-entry')?.querySelector('input[type="date"]');
    if (picker && /^\d{4}-\d{2}-\d{2}$/.test(event.target.value)) {
        picker.value = event.target.value;
    }
});

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    }[char]));
}

function enhanceStaffPicker(select) {
    if (!select || select.dataset.enhanced === 'true') return;
    select.dataset.enhanced = 'true';
    select.classList.add('hidden');

    const picker = document.createElement('div');
    picker.className = 'staff-picker staff-picker-wide';
    picker.innerHTML = `
        <button type="button" class="staff-picker-trigger theme-field px-3 py-2.5 text-xs" aria-expanded="false">
            <span>Select staff</span><b aria-hidden="true">⌄</b>
        </button>
        <div class="staff-picker-menu hidden">
            <div class="staff-picker-options"></div>
        </div>`;
    select.insertAdjacentElement('afterend', picker);

    const trigger = picker.querySelector('.staff-picker-trigger');
    const menu = picker.querySelector('.staff-picker-menu');
    const options = picker.querySelector('.staff-picker-options');

    function updateSummary() {
        const names = Array.from(select.selectedOptions).map((option) => option.textContent.trim());
        trigger.querySelector('span').textContent = names.length === 0
            ? 'Unassigned'
            : names.length <= 2 ? names.join(', ') : `${names.length} staff selected`;
        picker.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
            checkbox.checked = Array.from(select.selectedOptions).some((option) => option.value === checkbox.value);
        });
    }

    Array.from(select.options).forEach((option) => {
        const label = document.createElement('label');
        label.className = 'staff-picker-option';
        label.innerHTML = `<input type="checkbox" value="${escapeHtml(option.value)}" class="rounded border-[var(--soft-sandstone)]"> <span>${escapeHtml(option.textContent)}</span>`;
        label.querySelector('input').addEventListener('change', (event) => {
            option.selected = event.target.checked;
            updateSummary();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        options.appendChild(label);
    });

    trigger.addEventListener('click', () => {
        const opening = menu.classList.contains('hidden');
        document.querySelectorAll('.staff-picker-menu').forEach((other) => other.classList.add('hidden'));
        menu.classList.toggle('hidden', !opening);
        trigger.setAttribute('aria-expanded', opening ? 'true' : 'false');
    });

    select._updateStaffPicker = updateSummary;
    updateSummary();
}

document.querySelectorAll('select[multiple][name="assigned_staff_ids[]"]').forEach(enhanceStaffPicker);
document.addEventListener('click', (event) => {
    if (event.target.closest('.staff-picker')) return;
    document.querySelectorAll('.staff-picker-menu').forEach((menu) => menu.classList.add('hidden'));
});

function showToast(message, type = 'error') {
    document.getElementById('pageToast')?.remove();

    const toast = document.createElement('div');
    toast.id = 'pageToast';
    toast.className = `fixed top-4 right-4 z-[100] max-w-sm rounded-xl border px-4 py-3 text-sm shadow-lg ${
        type === 'success'
            ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
            : 'border-rose-200 bg-rose-50 text-rose-800'
    }`;
    toast.innerHTML = `
        <div class="flex items-start gap-3">
            <span class="mt-1 h-2 w-2 rounded-full ${type === 'success' ? 'bg-emerald-500' : 'bg-rose-500'}"></span>
            <span>${escapeHtml(message)}</span>
            <button type="button" class="ml-auto text-current/60 hover:text-current" onclick="this.closest('#pageToast').remove()">x</button>
        </div>
    `;

    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 5000);
}

function money(value) {
    return `PHP ${(Number(value) || 0).toFixed(2)}`;
}

function setBodyLock(isLocked) {
    document.body.style.overflow = isLocked ? 'hidden' : '';
}

function openWalkInModal() {
    walkInModal?.classList.remove('hidden');
    const date = document.getElementById('walkInDate');
    if (date && !date.value) date.value = new Date().toISOString().slice(0, 10);
    setBodyLock(true);
    resizeWalkInSignatureCanvas();
    setTimeout(() => document.getElementById('walkInFullName')?.focus(), 50);
}

function closeWalkIn() {
    walkInModal?.classList.add('hidden');
    setBodyLock(false);
    clearWalkInSignature();
    closeClientSuggestions();
}

const walkInClientId = document.getElementById('walkInClientId');
const walkInFullName = document.getElementById('walkInFullName');
const walkInContactNumber = document.getElementById('walkInContactNumber');
const walkInEmail = document.getElementById('walkInEmail');
const walkInServiceCategory = document.getElementById('walkInServiceCategory');
const walkInService = document.getElementById('walkInService');
const walkInPartySize = document.getElementById('walkInPartySize');
const walkInServicePackage = document.getElementById('walkInServicePackage');
const walkInPackageSection = document.getElementById('walkInPackageSection');
const walkInClientSuggestions = document.getElementById('walkInClientSuggestions');
const walkInClientHint = document.getElementById('walkInClientHint');
let clientSearchTimer;
let fillingClient = false;

function selectedWalkInServices() {
    return Array.from(walkInService?.querySelectorAll('.walk-in-service-choice:checked') || []);
}

function updateWalkInServiceSummary() {
    const selected = selectedWalkInServices();
    const partySize = Math.max(1, Number(walkInPartySize?.value) || 1);
    const perClient = selected.reduce((sum, option) => sum + Number(option.dataset.price || 0), 0);
    const summary = document.getElementById('walkInServiceSummary');
    if (!summary) return;
    summary.textContent = selected.length
        ? `${selected.length} service${selected.length === 1 ? '' : 's'} · ${money(perClient * partySize)} estimated total${partySize > 1 ? ` for ${partySize} clients` : ''}`
        : 'No services selected';
}

function filterWalkInServices(category) {
    if (!walkInService) return;

    walkInService.querySelectorAll('.walk-in-service-option').forEach((option) => {
        const checkbox = option.querySelector('.walk-in-service-choice');
        const visible = Boolean(category) && (option.dataset.category === category || checkbox.checked);
        option.classList.toggle('hidden', !visible);
    });
}

filterWalkInServices('');
walkInServiceCategory?.addEventListener('change', () => {
    if (walkInServicePackage) walkInServicePackage.value = '';
    filterWalkInServices(walkInServiceCategory.value);
    toggleWalkInConsent();
});
walkInService?.addEventListener('change', (event) => {
    if (!event.target.classList.contains('walk-in-service-choice')) return;
    if (event.target.checked && Number(event.target.dataset.sessionCount || 1) > 1) {
        walkInService.querySelectorAll('.walk-in-service-choice').forEach(input => { if (input !== event.target) input.checked = false; });
    } else if (event.target.checked) {
        walkInService.querySelectorAll('.walk-in-service-choice[data-session-count]').forEach(input => {
            if (Number(input.dataset.sessionCount || 1) > 1) input.checked = false;
        });
    }
    walkInService.querySelectorAll('.walk-in-service-choice').forEach(input => {
        input.closest('.walk-in-service-option')?.classList.toggle('border-[var(--desert-rock)]', input.checked);
        input.closest('.walk-in-service-option')?.classList.toggle('bg-white', input.checked);
    });
    event.target.closest('.walk-in-service-option')?.classList.toggle('border-[var(--desert-rock)]', event.target.checked);
    event.target.closest('.walk-in-service-option')?.classList.toggle('bg-white', event.target.checked);
    updateWalkInServiceSummary();
    toggleWalkInConsent();
});
walkInPartySize?.addEventListener('input', updateWalkInServiceSummary);
updateWalkInServiceSummary();

walkInServicePackage?.addEventListener('change', () => {
    const option = walkInServicePackage.options[walkInServicePackage.selectedIndex];
    if (!option?.value) return;

    walkInServiceCategory.value = option.dataset.category;
    filterWalkInServices(option.dataset.category);
    walkInService.querySelectorAll('.walk-in-service-choice').forEach(input => {
        input.checked = input.value === option.dataset.serviceId;
        input.closest('.walk-in-service-option')?.classList.toggle('border-[var(--desert-rock)]', input.checked);
        input.closest('.walk-in-service-option')?.classList.toggle('bg-white', input.checked);
    });
    updateWalkInServiceSummary();
    toggleWalkInConsent();
});

function closeClientSuggestions() {
    walkInClientSuggestions?.classList.add('hidden');
}

function selectExistingClient(client) {
    fillingClient = true;
    walkInClientId.value = client.id;
    walkInFullName.value = client.full_name;
    walkInContactNumber.value = client.contact_number;
    walkInEmail.value = client.email || '';
    populateClientPackages(client.service_packages || []);
    walkInClientHint.textContent = `Returning client selected · ${client.appointments_count} previous visit${client.appointments_count === 1 ? '' : 's'}`;
    walkInClientHint.className = 'mt-1.5 text-xs font-semibold text-emerald-700';
    closeClientSuggestions();
    fillingClient = false;
}

function populateClientPackages(packages) {
    if (!walkInServicePackage || !walkInPackageSection) return;

    walkInServicePackage.innerHTML = '<option value="">Start a new service/package</option>';
    packages.forEach((servicePackage) => {
        const option = document.createElement('option');
        option.value = servicePackage.id;
        option.dataset.serviceId = servicePackage.service_id;
        option.dataset.category = servicePackage.service?.category || '';
        option.textContent = `${servicePackage.service?.name || 'Package'} - ${servicePackage.available_sessions} session(s) available`;
        walkInServicePackage.appendChild(option);
    });
    walkInPackageSection.classList.toggle('hidden', packages.length === 0);
}

function useNewClient() {
    walkInClientId.value = '';
    populateClientPackages([]);
    walkInClientHint.textContent = 'New client — a client record will be created with these details.';
    walkInClientHint.className = 'mt-1.5 text-xs font-semibold text-[var(--desert-rock)]';
    closeClientSuggestions();
}

async function searchPreviousClients(search) {
    if (search.length < 2) {
        closeClientSuggestions();
        return;
    }

    try {
        const response = await fetch(`/clients/search?q=${encodeURIComponent(search)}`, {
            headers: { 'Accept': 'application/json' },
        });
        if (!response.ok) return;
        const clients = await response.json();

        walkInClientSuggestions.innerHTML = '';
        clients.forEach((client) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'block w-full rounded-lg px-3 py-2.5 text-left transition hover:bg-[rgba(230,218,200,.45)]';
            button.innerHTML = `
                <span class="flex items-center gap-3">
                    ${client.photo_url ? `<img src="${escapeHtml(client.photo_url)}" alt="" class="h-10 w-10 rounded-full object-cover">` : `<span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[rgba(164,141,120,.14)] text-xs font-bold text-[var(--desert-rock)]">${escapeHtml(client.full_name.slice(0, 1).toUpperCase())}</span>`}
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-[var(--ink)]">${escapeHtml(client.full_name)}</span>
                        <span class="mt-0.5 block text-xs text-[var(--muted)]">${escapeHtml(client.contact_number)}${client.email ? ` · ${escapeHtml(client.email)}` : ''} · ${client.appointments_count} visit${client.appointments_count === 1 ? '' : 's'}</span>
                    </span>
                </span>`;
            button.addEventListener('click', () => selectExistingClient(client));
            walkInClientSuggestions.appendChild(button);
        });

        const newButton = document.createElement('button');
        newButton.type = 'button';
        newButton.className = 'mt-1 block w-full border-t border-[rgba(164,141,120,.18)] px-3 py-2.5 text-left text-xs font-semibold text-[var(--desert-rock)] hover:bg-[rgba(230,218,200,.35)]';
        newButton.textContent = `Create new client “${search}”`;
        newButton.addEventListener('click', useNewClient);
        walkInClientSuggestions.appendChild(newButton);
        walkInClientSuggestions.classList.remove('hidden');
    } catch (_) {
        closeClientSuggestions();
    }
}

[walkInFullName, walkInContactNumber, walkInEmail].forEach((input) => {
    input?.addEventListener('input', () => {
        if (fillingClient) return;
        if (walkInClientId.value) useNewClient();
        clearTimeout(clientSearchTimer);
        const search = input.value.trim();
        clientSearchTimer = setTimeout(() => searchPreviousClients(search), 300);
    });
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('#walkInClientSuggestions') && !event.target.closest('#walkInFullName') && !event.target.closest('#walkInContactNumber') && !event.target.closest('#walkInEmail')) {
        closeClientSuggestions();
    }
});

function walkInRequiresConsent() {
    return selectedWalkInServices().some(option => option.dataset.requiresConsent === '1');
}

function toggleWalkInConsent() {
    const section = document.getElementById('walkInConsentSection');
    if (!section) return;

    section.classList.toggle('hidden', !walkInRequiresConsent());
    document.getElementById('walkInConsentHint').textContent = walkInRequiresConsent()
        ? 'Consent must be completed before treatment begins.'
        : '';
}

function closePayment() {
    paymentModal.classList.add('hidden');
    setBodyLock(false);
    const button = document.getElementById('paymentSubmitBtn');
    if (button) {
        button.disabled = false;
        button.textContent = 'Confirm payment';
    }
}

function calculatePaymentTotal(totalValue = currentServicePrice, paidValue = 0, balanceValue = totalValue) {
    const total = Number(totalValue) || 0;
    const paid = Number(paidValue) || 0;
    const balance = Number(balanceValue) || 0;
    currentInvoiceTotal = total;
    currentInvoicePaid = paid;
    currentInvoiceBalance = balance;
    document.getElementById('pm_service_price').textContent = money(currentServicePrice);
    document.getElementById('pm_total').textContent = money(total);
    document.getElementById('pm_paid').textContent = money(paid);
    document.getElementById('pm_balance').textContent = money(balance);
    document.getElementById('payment_type').value = 'full';
    document.getElementById('payment_amount').readOnly = true;
    document.getElementById('payment_amount').value = balance.toFixed(2);
}

function newPaymentAddOnTotal() {
    return Array.from(document.querySelectorAll('[data-payment-add-on-row]')).reduce((sum, row) => {
        const quantity = Math.max(0, Number(row.querySelector('[data-add-on-quantity]').value) || 0);
        const price = Math.max(0, Number(row.querySelector('[data-add-on-price]').value) || 0);
        return sum + quantity * price;
    }, 0);
}

function currentMembershipPaymentAmount() {
    if (document.getElementById('payment_type')?.value === 'per_client') {
        return selectedParticipantMembershipTotal();
    }

    return document.getElementById('payment_avail_membership')?.checked
        ? Math.max(0, Number(document.getElementById('payment_membership_price_paid')?.value) || 0)
        : 0;
}

function participantMembershipDiscount(input) {
    const total = Number(input.dataset.total || input.dataset.balance || 0);
    const activeType = input.dataset.membershipDiscountType || '';
    const activeValue = Number(input.dataset.membershipDiscountValue || 0);
    const row = input.closest('[data-payment-participant-row]');
    const planSelect = row?.querySelector('[data-participant-membership-plan]');
    const avail = row?.querySelector('[data-participant-membership-avail]')?.checked;
    const plan = avail && planSelect?.value
        ? membershipPlanRecords.find(item => String(item.id) === String(planSelect.value))
        : null;
    const type = plan?.discount_type || activeType;
    const value = Number(plan?.discount_value ?? activeValue);

    if (type === 'percent') return total * Math.min(100, value) / 100;
    if (type === 'fixed') return Math.min(total, value);
    return 0;
}

function selectedParticipantMembershipTotal() {
    return Array.from(document.querySelectorAll('.payment-participant:checked')).reduce((sum, input) => {
        const row = input.closest('[data-payment-participant-row]');
        const enabled = row?.querySelector('[data-participant-membership-avail]')?.checked;
        const price = Number(row?.querySelector('[data-participant-membership-price]')?.value || 0);
        return sum + (enabled ? Math.max(0, price) : 0);
    }, 0);
}

function selectedParticipantNetTotal() {
    return Array.from(document.querySelectorAll('.payment-participant:checked')).reduce((sum, input) => {
        return sum + Math.max(0, Number(input.dataset.balance || 0) - participantMembershipDiscount(input));
    }, 0);
}

function updatePaymentAddOnTotals() {
    const addOnTotal = newPaymentAddOnTotal();
    const membershipTotal = currentMembershipPaymentAmount();
    const total = currentInvoiceTotal + addOnTotal + membershipTotal;
    const balance = currentInvoiceBalance + addOnTotal + membershipTotal;
    document.getElementById('paymentAddOnSummary').classList.toggle('hidden', addOnTotal <= 0);
    document.getElementById('paymentAddOnSummary').classList.toggle('flex', addOnTotal > 0);
    document.getElementById('paymentAddOnTotal').textContent = money(addOnTotal);
    document.getElementById('pm_new_add_ons_row').classList.toggle('hidden', addOnTotal <= 0);
    document.getElementById('pm_new_add_ons_row').classList.toggle('flex', addOnTotal > 0);
    document.getElementById('pm_new_add_ons').textContent = money(addOnTotal);
    document.getElementById('pm_membership_fee_row').classList.toggle('hidden', membershipTotal <= 0);
    document.getElementById('pm_membership_fee_row').classList.toggle('flex', membershipTotal > 0);
    document.getElementById('pm_membership_fee_amount').textContent = money(membershipTotal);
    document.getElementById('pm_total').textContent = money(total);
    document.getElementById('pm_balance').textContent = money(balance);
    const paymentType = document.getElementById('payment_type').value;
    if (paymentType === 'full') document.getElementById('payment_amount').value = balance.toFixed(2);
    if (paymentType === 'per_client') {
        const participantTotal = selectedParticipantNetTotal();
        document.getElementById('payment_amount').value = (participantTotal + addOnTotal + membershipTotal).toFixed(2);
    }
}

function updateVariablePaymentTotal() {
    if (!currentPaymentAppointment) return;
    let serviceTotal = Number(currentPaymentAppointment.billing_service_total || 0);
    (currentPaymentAppointment.pricing_services || []).forEach(service => {
        const count = Math.max(1, Number(service.count) || 1);
        const bookedPrice = Number(service.unit_price) || 0;
        if (service.pricing_mode === 'quantity') {
            const units = Math.max(1, Number(document.querySelector(`[name="service_quantities[${service.id}]"]`)?.value) || 1);
            serviceTotal += count * bookedPrice * (units - 1);
        } else {
            const manual = Math.max(0, Number(document.querySelector(`[name="manual_prices[${service.id}]"]`)?.value) || 0);
            serviceTotal += count * (manual - bookedPrice);
        }
    });
    const discountType = document.getElementById('payment_discount_type').value;
    const discountValue = Math.max(0, Number(document.getElementById('payment_discount_value').value) || 0);
    const discount = discountType === 'percent' ? serviceTotal * Math.min(100, discountValue) / 100 : (discountType === 'fixed' ? Math.min(serviceTotal, discountValue) : 0);
    document.getElementById('pm_discount_row').classList.toggle('hidden', discount <= 0);
    document.getElementById('pm_discount_row').classList.toggle('flex', discount > 0);
    document.getElementById('pm_discount_label').textContent = discountType === 'percent'
        ? `Discount (${Math.min(100, discountValue).toFixed(2)}%)`
        : 'Discount';
    document.getElementById('pm_discount_amount').textContent = `-${money(discount)}`;
    currentServicePrice = serviceTotal;
    currentInvoiceTotal = serviceTotal - discount + Number(currentPaymentAppointment.billing_add_on_total || 0);
    currentInvoiceBalance = Math.max(0, currentInvoiceTotal - Number(currentPaymentAppointment.billing_paid || 0));
    document.getElementById('pm_service_price').textContent = money(serviceTotal);
    document.getElementById('pm_total').textContent = money(currentInvoiceTotal);
    document.getElementById('pm_balance').textContent = money(currentInvoiceBalance);
    updatePaymentAddOnTotals();
}

document.getElementById('paymentVariablePricing')?.addEventListener('input', updateVariablePaymentTotal);
document.getElementById('payment_discount_type')?.addEventListener('change', updateVariablePaymentTotal);
document.getElementById('payment_discount_value')?.addEventListener('input', updateVariablePaymentTotal);

function togglePaymentMembershipFields() {
    const enabled = document.getElementById('payment_avail_membership')?.checked;
    document.getElementById('paymentMembershipFields')?.classList.toggle('hidden', !enabled);
    ['payment_membership_plan_id', 'payment_membership_price_paid', 'payment_membership_expires_at'].forEach(id => {
        const field = document.getElementById(id);
        if (field) field.required = Boolean(enabled);
    });
    if (!enabled && currentPaymentAppointment) {
        const membership = currentPaymentAppointment.membership || null;
        document.getElementById('payment_discount_type').value = membership?.discount_type || 'none';
        document.getElementById('payment_discount_value').value = membership ? Number(membership.discount_value || 0).toFixed(2) : '0';
        updateVariablePaymentTotal();
    }
}

document.getElementById('payment_avail_membership')?.addEventListener('change', togglePaymentMembershipFields);
document.getElementById('payment_membership_plan_id')?.addEventListener('change', function () {
    const selected = this.selectedOptions[0];
    document.getElementById('payment_membership_price_paid').value = selected?.dataset.price || '';
    document.getElementById('pm_membership_fee_label').textContent = selected?.value
        ? `Membership fee (${selected.textContent.trim().split(' - PHP ')[0]})`
        : 'Membership fee';
    if (selected?.dataset.discountType) {
        document.getElementById('payment_discount_type').value = selected.dataset.discountType;
        document.getElementById('payment_discount_value').value = Number(selected.dataset.discountValue || 0).toFixed(2);
    }
    updateVariablePaymentTotal();
});
document.getElementById('payment_membership_price_paid')?.addEventListener('input', updatePaymentAddOnTotals);

document.getElementById('addPaymentAddOn')?.addEventListener('click', () => {
    const index = paymentAddOnIndex++;
    document.getElementById('paymentAddOnRows').insertAdjacentHTML('beforeend', `
        <div data-payment-add-on-row class="grid gap-2 rounded-xl border border-[rgba(164,141,120,.18)] bg-white/60 p-3 sm:grid-cols-[minmax(0,1fr)_75px_110px_auto]">
            <input name="add_ons[${index}][name]" class="theme-field px-3 py-2 text-xs" placeholder="Product name" required>
            <input name="add_ons[${index}][quantity]" data-add-on-quantity type="number" min="1" max="100" value="1" class="theme-field px-3 py-2 text-xs" aria-label="Quantity" required>
            <input name="add_ons[${index}][unit_price]" data-add-on-price type="number" min="0.01" step="0.01" class="theme-field px-3 py-2 text-xs" placeholder="Price" aria-label="Unit price" required>
            <button type="button" data-remove-add-on class="rounded-lg px-2 py-2 text-xs font-semibold text-rose-700">Remove</button>
        </div>`);
});

document.getElementById('paymentAddOnRows')?.addEventListener('input', updatePaymentAddOnTotals);
document.getElementById('paymentAddOnRows')?.addEventListener('click', event => {
    const button = event.target.closest('[data-remove-add-on]');
    if (!button) return;
    button.closest('[data-payment-add-on-row]').remove();
    updatePaymentAddOnTotals();
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('.pay-btn');
    if (!button) return;

    const appointment = appointmentRecords[button.dataset.id];
    if (!appointment) return;
    currentPaymentAppointment = appointment;
    document.getElementById('paymentVariablePricing').innerHTML = (appointment.pricing_services || []).map(service => service.pricing_mode === 'quantity'
        ? `<div class="rounded-xl border p-3"><label class="text-xs font-semibold">${escapeHtml(service.name)} quantity (${money(service.unit_price)} each)</label><p class="mt-1 text-[11px] text-[var(--muted)]">Enter how many ${escapeHtml(service.quantity_unit || 'items')} were used.</p><input type="number" name="service_quantities[${service.id}]" min="0.01" max="1000" step="0.01" value="1" class="theme-field mt-2 w-full px-3 py-2.5" required></div>`
        : `<div class="rounded-xl border p-3"><label class="text-xs font-semibold">${escapeHtml(service.name)} final price</label><p class="mt-1 text-[11px] text-[var(--muted)]">Starting price: ${money(service.unit_price)}. Enter the confirmed price${service.name === 'Removal Charges' ? '; use PHP 75 for the 50% previous-work removal rate' : ''}.</p><input type="number" name="manual_prices[${service.id}]" min="0" step="0.01" value="${Number(service.unit_price).toFixed(2)}" class="theme-field mt-2 w-full px-3 py-2.5" required></div>`).join('');
    const membership = appointment.membership || null;
    document.getElementById('payment_discount_type').value = membership?.discount_type || 'none';
    document.getElementById('payment_discount_value').value = membership ? Number(membership.discount_value || 0).toFixed(2) : '0';
    document.getElementById('pm_membership_row').classList.toggle('hidden', !membership);
    document.getElementById('pm_membership_row').classList.toggle('flex', Boolean(membership));
    if (membership) {
        document.getElementById('pm_membership_name').textContent = `${membership.name} (${membership.starts_at} to ${membership.expires_at})`;
        document.getElementById('pm_membership_discount').textContent = membership.discount_type === 'percent'
            ? `${Number(membership.discount_value).toFixed(2)}% off`
            : `${money(Number(membership.discount_value))} off`;
    }
    document.getElementById('payment_avail_membership').checked = false;
    document.getElementById('paymentMembershipAvailBox')?.classList.remove('hidden');
    document.getElementById('payment_membership_plan_id').value = '';
    document.getElementById('payment_membership_price_paid').value = '';
    document.getElementById('payment_membership_expires_at').value = '';
    document.getElementById('pm_membership_fee_label').textContent = 'Membership fee';
    togglePaymentMembershipFields();
    currentServicePrice = Number(appointment.billing_service_total || appointment.billing_total || 0);
    document.getElementById('payment_appointment_id').value = appointment.id;
    calculatePaymentTotal(appointment.billing_total, appointment.billing_paid, appointment.billing_balance);
    const existingAddOnTotal = Number(appointment.billing_add_on_total || 0);
    document.getElementById('pm_existing_add_ons').textContent = money(existingAddOnTotal);
    document.getElementById('pm_existing_add_ons_row').classList.toggle('hidden', existingAddOnTotal <= 0);
    document.getElementById('pm_existing_add_ons_row').classList.toggle('flex', existingAddOnTotal > 0);
    document.getElementById('paymentAddOnRows').innerHTML = '';
    paymentAddOnIndex = 0;
    updatePaymentAddOnTotals();
    updateVariablePaymentTotal();
    document.getElementById('pm_clients').textContent = appointment.party_size || 1;
    const unpaidParticipants = (appointment.participants || []).filter(participant => Number(participant.paid) + 0.009 < Number(participant.total));
    document.getElementById('paymentParticipantChoices').innerHTML = unpaidParticipants.map(participant => `
        <div data-payment-participant-row class="rounded-xl border border-[rgba(164,141,120,.2)] bg-white/60 p-3">
            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" name="participant_ids[]" value="${participant.id}" data-total="${Number(participant.total || 0)}" data-balance="${Math.max(0, Number(participant.total) - Number(participant.paid))}" data-membership-discount-type="${participant.membership?.discount_type || ''}" data-membership-discount-value="${participant.membership?.discount_value || 0}" class="payment-participant mt-1">
                <span class="min-w-0 flex-1"><strong class="block text-sm text-[var(--ink)]">${escapeHtml(participant.name)}</strong><span class="block truncate text-xs text-[var(--muted)]">${escapeHtml(participant.services)}</span>${participant.membership ? `<span class="mt-1 block text-xs font-semibold text-emerald-700">${escapeHtml(participant.membership.name)} discount applies</span>` : ''}</span>
                <strong class="text-sm text-[var(--desert-rock)]">${money(Math.max(0, Number(participant.total) - Number(participant.paid)))}</strong>
            </label>
            <div class="mt-3 hidden rounded-lg bg-emerald-50 p-3" data-participant-membership-fields>
                <label class="flex items-start gap-2 text-xs font-semibold text-emerald-900">
                    <input type="checkbox" name="participant_memberships[${participant.id}][avail]" value="1" data-participant-membership-avail class="mt-0.5 accent-emerald-700">
                    <span>${escapeHtml(participant.name)} avails membership now</span>
                </label>
                <div class="mt-3 hidden grid gap-2" data-participant-membership-inputs>
                    <select name="participant_memberships[${participant.id}][membership_plan_id]" data-participant-membership-plan class="theme-field px-3 py-2 text-xs">
                        <option value="">Select membership</option>
                        ${membershipPlanRecords.map(plan => `<option value="${plan.id}" data-price="${plan.price}">${escapeHtml(plan.name)} - ${money(plan.price)}</option>`).join('')}
                    </select>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <input name="participant_memberships[${participant.id}][membership_price_paid]" data-participant-membership-price type="number" min="0" step="0.01" class="theme-field px-3 py-2 text-xs" placeholder="Membership paid">
                        <input name="participant_memberships[${participant.id}][membership_expires_at]" data-participant-membership-expires type="date" class="theme-field px-3 py-2 text-xs">
                    </div>
                </div>
            </div>
        </div>`).join('');
    document.getElementById('payment_client_count').value = 1;
    document.getElementById('paymentClientHint').textContent = `${unpaidParticipants.length} client(s) with a remaining balance`;
    document.getElementById('paymentClientCountField').classList.add('hidden');
    paymentModal.classList.remove('hidden');
    setBodyLock(true);
});

document.getElementById('payment_type')?.addEventListener('change', (event) => {
    const amount = document.getElementById('payment_amount');
    const appointment = appointmentRecords[document.getElementById('payment_appointment_id').value];
    const balance = currentInvoiceBalance + newPaymentAddOnTotal() + currentMembershipPaymentAmount();
    const partial = event.target.value === 'partial';
    const perClient = event.target.value === 'per_client';
    document.getElementById('paymentClientCountField').classList.toggle('hidden', !perClient);
    document.getElementById('paymentMembershipAvailBox')?.classList.toggle('hidden', perClient);
    amount.readOnly = !partial;
    amount.value = partial ? '' : (perClient ? '0.00' : balance.toFixed(2));
    if (partial) amount.focus();
    updatePaymentAddOnTotals();
});

document.getElementById('paymentParticipantChoices')?.addEventListener('change', () => {
    const selected = Array.from(document.querySelectorAll('.payment-participant:checked'));
    document.querySelectorAll('[data-payment-participant-row]').forEach(row => {
        const checked = row.querySelector('.payment-participant')?.checked;
        row.querySelector('[data-participant-membership-fields]')?.classList.toggle('hidden', !checked);
        if (!checked) {
            const avail = row.querySelector('[data-participant-membership-avail]');
            if (avail) avail.checked = false;
            row.querySelector('[data-participant-membership-inputs]')?.classList.add('hidden');
        }
    });
    document.getElementById('payment_client_count').value = Math.max(1, selected.length);
    document.getElementById('payment_amount').value = (selectedParticipantNetTotal() + newPaymentAddOnTotal() + currentMembershipPaymentAmount()).toFixed(2);
    updatePaymentAddOnTotals();
});

document.getElementById('paymentParticipantChoices')?.addEventListener('input', event => {
    if (!event.target.matches('[data-participant-membership-price]')) return;
    updatePaymentAddOnTotals();
});

document.getElementById('paymentParticipantChoices')?.addEventListener('change', event => {
    const row = event.target.closest('[data-payment-participant-row]');
    if (!row) return;
    if (event.target.matches('[data-participant-membership-avail]')) {
        row.querySelector('[data-participant-membership-inputs]')?.classList.toggle('hidden', !event.target.checked);
    }
    if (event.target.matches('[data-participant-membership-plan]')) {
        const option = event.target.selectedOptions[0];
        const price = row.querySelector('[data-participant-membership-price]');
        if (price) price.value = option?.dataset.price || '';
    }
    updatePaymentAddOnTotals();
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('.preview-btn');
    if (!button) return;

    openPreviewModal(button.dataset.id);
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('.edit-btn');
    if (!button) return;

    openEditAppointmentModal(button.dataset.id);
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('.package-session-btn');
    if (!button) return;
    openPackageSessionModal(button.dataset.id);
});

function openPackageSessionModal(appointmentId) {
    const appointment = appointmentRecords[appointmentId];
    const packageRecord = appointment?.package;
    if (!appointment || !packageRecord) return;

    const completed = Number(packageRecord.used_sessions || 0);
    const total = Math.max(1, Number(packageRecord.total_sessions || 1));
    document.getElementById('packageSessionPackageId').value = packageRecord.id;
    document.getElementById('packageSessionMeta').textContent = `${appointment.full_name} · ${appointment.service_name}`;
    document.getElementById('packageSessionProgress').textContent = `${completed} of ${total} completed`;
    document.getElementById('packageSessionProgressBar').style.width = `${Math.min(100, (completed / total) * 100)}%`;
    document.getElementById('packageSessionTimeline').innerHTML = (packageRecord.sessions || []).map((session, index) => {
        const completedSession = session.status === 'completed';
        const cancelled = session.status === 'cancelled';
        return `<div class="flex items-start gap-3 rounded-xl border border-[rgba(164,141,120,.18)] bg-white/60 p-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold ${completedSession ? 'bg-emerald-100 text-emerald-700' : cancelled ? 'bg-rose-100 text-rose-700' : 'bg-violet-100 text-violet-700'}">${index + 1}</span>
            <div class="min-w-0 flex-1"><div class="flex flex-wrap items-center justify-between gap-2"><strong class="text-sm text-[var(--ink)]">${escapeHtml(session.date)} at ${escapeHtml(session.time)}</strong><span class="rounded-full px-2 py-1 text-[10px] font-semibold capitalize ${completedSession ? 'bg-emerald-50 text-emerald-700' : cancelled ? 'bg-rose-50 text-rose-700' : 'bg-violet-50 text-violet-700'}">${escapeHtml(String(session.status).replace('_', ' '))}</span></div><p class="mt-1 text-xs text-[var(--muted)]">Appointment #${session.id}${session.consumed ? ' · Session consumed' : ''}</p></div>
        </div>`;
    }).join('') || '<p class="text-sm text-[var(--muted)]">No sessions recorded yet.</p>';

    const available = packageRecord.can_schedule_next === true;
    document.getElementById('packageSessionFields').classList.toggle('hidden', !available);
    const unavailable = document.getElementById('packageSessionUnavailable');
    unavailable.textContent = Number(packageRecord.available_sessions || 0) < 1
        ? 'All package sessions are already completed or reserved.'
        : 'Complete or cancel the current session before scheduling the next one.';
    unavailable.classList.toggle('hidden', available);
    document.getElementById('packageSessionDate').value = '';
    document.getElementById('packageSessionTime').value = '';
    document.getElementById('packageSessionNotes').value = '';
    document.getElementById('packageSessionModal').classList.remove('hidden');
    setBodyLock(true);
}

function closePackageSessionModal() {
    document.getElementById('packageSessionModal')?.classList.add('hidden');
    setBodyLock(false);
}

document.getElementById('packageSessionForm')?.addEventListener('submit', async event => {
    event.preventDefault();
    const button = document.getElementById('packageSessionSubmit');
    button.disabled = true;
    button.textContent = 'Scheduling...';
    try {
        const packageId = document.getElementById('packageSessionPackageId').value;
        const response = await fetch(`/service-packages/${packageId}/appointments`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({
                date: document.getElementById('packageSessionDate').value,
                time: document.getElementById('packageSessionTime').value,
                notes: document.getElementById('packageSessionNotes').value,
            }),
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Unable to schedule the next session.');
        window.location.reload();
    } catch (error) {
        showToast(error.message || 'Unable to schedule the next session.');
        button.disabled = false;
        button.textContent = 'Schedule next session';
    }
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('.sign-consent-btn');
    if (!button) return;
    const appointment = appointmentRecords[button.dataset.id];
    const unsignedRequirements = (appointment?.consent_requirements || []).filter(item => !item.signed);
    const requirements = unsignedRequirements.filter(item => item.staff_name);
    if (!requirements.length) {
        showToast(unsignedRequirements.length ? 'Assign staff to the service that needs consent first.' : 'All required consent forms are already signed.', unsignedRequirements.length ? 'error' : 'success');
        return;
    }
    document.getElementById('storeConsentAppointmentId').value = button.dataset.id;
    const selector = document.getElementById('storeConsentRequirement');
    selector.innerHTML = requirements.map((item, index) => `<option value="${index}">${escapeHtml(item.participant_name)} — ${escapeHtml(item.service_name || item.template_name)}</option>`).join('');
    selector._requirements = requirements;
    selector._totalRequirements = appointment.consent_requirements.length;
    selector._signedRequirements = appointment.consent_requirements.filter(item => item.signed).length;
    document.getElementById('storeConsentChoice').classList.toggle('hidden', requirements.length === 1);
    updateStoreConsentRequirement();
    document.getElementById('storeConsentSection').classList.remove('hidden');
    document.getElementById('storeConsentModal').classList.remove('hidden');
    setBodyLock(true);
    setTimeout(resizeStoreConsentCanvas, 50);
});

function updateStoreConsentRequirement() {
    const selector = document.getElementById('storeConsentRequirement');
    const requirement = selector?._requirements?.[Number(selector.value || 0)];
    if (!requirement) return;
    document.getElementById('storeConsentClient').textContent = `${requirement.participant_name} — ${requirement.service_name || requirement.template_name}`;
    document.getElementById('storeConsentProgress').textContent = `${selector._signedRequirements} of ${selector._totalRequirements} completed · ${selector._requirements.length} remaining`;
    document.getElementById('storeConsentServices').textContent = `Covers: ${requirement.services}`;
    const treatmentLabel = document.getElementById('storeConsentTreatment');
    if (treatmentLabel) treatmentLabel.textContent = requirement.services;
    document.getElementById('storeConsentTerms').textContent = requirement.terms;
    document.querySelectorAll('[data-consent-form]').forEach(form => {
        const active = form.dataset.consentForm === requirement.form_key;
        form.classList.toggle('hidden', !active);
        form.querySelectorAll('input, textarea, select').forEach(field => field.disabled = !active);
    });
    const appointment = appointmentRecords[document.getElementById('storeConsentAppointmentId').value];
    document.getElementById('storeConsentFullName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('storeConsentContact').value = appointment?.contact_number || '';
    document.getElementById('storeConsentEmail').value = appointment?.email || '';
    document.getElementById('glutathioneClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('glutathioneContact').value = appointment?.contact_number || '';
    document.getElementById('glutathionePrintedName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('cherryLipsClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('cherryLipsContact').value = appointment?.contact_number || '';
    document.getElementById('cherryLipsPrintedName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('lashClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('laserClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('laserContact').value = appointment?.contact_number || '';
    document.getElementById('lashLiftClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('massageClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('massageContact').value = appointment?.contact_number || '';
    document.getElementById('nailClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('saunaClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('saunaContact').value = appointment?.contact_number || '';
    document.getElementById('tcaClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('tcaContact').value = appointment?.contact_number || '';
    document.getElementById('waxingClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('vampireClientName').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('vampireContact').value = appointment?.contact_number || '';
    document.getElementById('vampireSignature').value = requirement.participant_name || appointment?.full_name || '';
    document.getElementById('vampireAppointmentDate').value = appointment?.date || '';
    const vampireProvider = document.getElementById('vampireProviderSignature');
    vampireProvider.value = requirement.staff_name || '';
    vampireProvider.readOnly = Boolean(requirement.staff_name);
    vampireProvider.placeholder = requirement.staff_name ? '' : 'Enter provider name';
    const genericForm = document.querySelector(`[data-consent-form="${requirement.form_key}"][data-generic-consent-form="1"]`);
    if (genericForm) {
        genericForm.querySelector('[data-generic-client-name]').value = requirement.participant_name || appointment?.full_name || '';
        genericForm.querySelector('[data-generic-contact-number]').value = appointment?.contact_number || '';
        const staffField = genericForm.querySelector('[data-generic-staff-signature]');
        staffField.value = requirement.staff_name || '';
        staffField.readOnly = Boolean(requirement.staff_name);
        staffField.placeholder = requirement.staff_name ? '' : 'Enter staff name';
    }
    ['lashStaffSignature','lashLiftStaffSignature','laserTherapistSignature','massageTherapistSignature','nailStaffSignature','saunaStaffSignature','tcaStaffSignature','waxingStaffSignature'].forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field) {
            field.value = requirement.staff_name || '';
            field.readOnly = Boolean(requirement.staff_name);
            field.placeholder = requirement.staff_name ? '' : 'Enter staff or therapist name';
        }
    });
    document.getElementById('storeConsentAccepted').checked = false;
    const signingArea = document.getElementById(requirement.form_key === 'cherry-lips-rejuvenation-lip-booster'
        ? 'cherryLipsSigningArea'
        : 'storeConsentDefaultSigningArea');
    const signingControls = document.getElementById('storeConsentSigningControls');
    if (signingControls.parentElement !== signingArea) signingArea.append(signingControls);
    clearStoreConsentSignature();
    if (!document.getElementById('storeConsentModal').classList.contains('hidden')) resizeStoreConsentCanvas();
}
document.getElementById('storeConsentRequirement')?.addEventListener('change', updateStoreConsentRequirement);

const storeConsentCanvas = document.getElementById('storeConsentCanvas');
const storeConsentContext = storeConsentCanvas?.getContext('2d');
let storeConsentDrawing = false;

function resizeStoreConsentCanvas() {
    if (!storeConsentCanvas || !storeConsentContext) return;
    const width = Math.max(storeConsentCanvas.getBoundingClientRect().width, 320);
    storeConsentCanvas.width = width; storeConsentCanvas.height = 144;
    storeConsentContext.lineWidth = 2; storeConsentContext.lineCap = 'round'; storeConsentContext.strokeStyle = '#4d4037';
}
function storeConsentPoint(event) { const rect = storeConsentCanvas.getBoundingClientRect(); const source = event.touches?.[0] ?? event; return { x: source.clientX - rect.left, y: source.clientY - rect.top }; }
function startStoreConsent(event) { event.preventDefault(); storeConsentDrawing = true; const point = storeConsentPoint(event); storeConsentContext.beginPath(); storeConsentContext.moveTo(point.x, point.y); }
function drawStoreConsent(event) { if (!storeConsentDrawing) return; event.preventDefault(); const point = storeConsentPoint(event); storeConsentContext.lineTo(point.x, point.y); storeConsentContext.stroke(); document.getElementById('storeConsentSignature').value = storeConsentCanvas.toDataURL('image/png'); }
function stopStoreConsent() { storeConsentDrawing = false; }
function clearStoreConsentSignature() { storeConsentContext?.clearRect(0, 0, storeConsentCanvas.width, storeConsentCanvas.height); document.getElementById('storeConsentSignature').value = ''; }
function closeStoreConsent() {
    document.getElementById('storeConsentModal').classList.add('hidden');
    document.getElementById('storeConsentAccepted').checked = false;
    document.getElementById('storeConsentHint').textContent = '';
    setBodyLock(false);
    clearStoreConsentSignature();
}
storeConsentCanvas?.addEventListener('mousedown', startStoreConsent); storeConsentCanvas?.addEventListener('mousemove', drawStoreConsent); window.addEventListener('mouseup', stopStoreConsent);
storeConsentCanvas?.addEventListener('touchstart', startStoreConsent, { passive: false }); storeConsentCanvas?.addEventListener('touchmove', drawStoreConsent, { passive: false }); window.addEventListener('touchend', stopStoreConsent);

document.getElementById('storeConsentForm')?.addEventListener('submit', async event => {
    event.preventDefault();
    const accepted = document.getElementById('storeConsentAccepted')?.checked;
    const signature = document.getElementById('storeConsentSignature').value;
    if (!accepted || !signature) { document.getElementById('storeConsentHint').textContent = 'Acceptance and signature are required.'; return; }
    const id = document.getElementById('storeConsentAppointmentId').value;
    const selector = document.getElementById('storeConsentRequirement');
    const requirement = selector?._requirements?.[Number(selector.value || 0)];
    if (!requirement) return;
    const isFacialForm = requirement.form_key === 'facial-treatment';
    let intakeDetails = null;
    let clientInformation = null;
    if (isFacialForm) {
    intakeDetails = {
        date_of_birth: document.getElementById('storeConsentDob').value,
        emergency_contact: document.getElementById('storeConsentEmergency').value,
        details: document.getElementById('storeConsentDetails').value,
    };
    clientInformation = {
        full_name: document.getElementById('storeConsentFullName').value.trim(),
        contact_number: document.getElementById('storeConsentContact').value.trim(),
        email: document.getElementById('storeConsentEmail').value.trim() || null,
    };
    if (!clientInformation.full_name || !clientInformation.contact_number) { document.getElementById('storeConsentHint').textContent = 'Full name and contact number are required.'; return; }
    for (const key of ['pregnant_or_breastfeeding', 'allergies', 'uses_prescription_skincare', 'skin_conditions', 'recent_facial_procedures']) {
        const choice = document.querySelector(`input[name="intake_${key}"]:checked`);
        if (!choice) { document.getElementById('storeConsentHint').textContent = 'Please answer every medical and skin history question.'; return; }
        intakeDetails[key] = choice.value === '1';
    }
    } else if (requirement.form_key === 'glutathione-treatment-consent' || requirement.form_key === 'cherry-lips-rejuvenation-lip-booster') {
        const form = document.querySelector(`[data-consent-form="${requirement.form_key}"]`);
        const data = new FormData(document.getElementById('storeConsentForm'));
        const healthConditions = data.getAll('health_conditions[]');
        clientInformation = {
            full_name: form.querySelector('[name="client_name"]').value.trim(),
            contact_number: form.querySelector('[name="contact_no"]').value.trim(),
            email: null,
        };
        intakeDetails = {
            date_of_birth: form.querySelector('[name="date_of_birth"]').value,
            health_conditions: healthConditions,
            other_medical_conditions: data.get('other_medical_conditions') || '',
            photo_consent_medical: data.has('photo_consent_medical'),
            photo_consent_marketing: data.has('photo_consent_marketing'),
            printed_name: form.querySelector('[name="printed_name"]').value.trim(),
        };
        if (!clientInformation.full_name || !clientInformation.contact_number || !intakeDetails.printed_name) {
            document.getElementById('storeConsentHint').textContent = requirement.form_key === 'glutathione-treatment-consent'
                ? 'Please complete all required Glutathione consent fields.'
                : 'Please complete all required consent fields.';
            form?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
    } else if (requirement.form_key === 'lash-extensions-consent') {
        clientInformation = { full_name: document.getElementById('lashClientName').value.trim(), contact_number: appointmentRecords[id]?.contact_number || '', email: appointmentRecords[id]?.email || null };
        intakeDetails = { acknowledged: document.getElementById('lashAcknowledged').checked, staff_signature: document.getElementById('lashStaffSignature').value.trim(), signed_date: new Date().toISOString().slice(0, 10) };
        if (!clientInformation.full_name || !intakeDetails.acknowledged || !intakeDetails.staff_signature) {
            document.getElementById('storeConsentHint').textContent = 'Client acknowledgement and staff signature are required.';
            return;
        }
    } else if (requirement.form_key === 'laser-treatment-consent') {
        const data = new FormData(document.getElementById('storeConsentForm'));
        clientInformation = { full_name: document.getElementById('laserClientName').value.trim(), contact_number: document.getElementById('laserContact').value.trim(), email: data.get('laser_email') || null };
        intakeDetails = { age: data.get('laser_age'), date_of_birth: data.get('laser_birthdate'), address: data.get('laser_address'), emergency_contact: data.get('laser_emergency_contact'), treatment_types: data.getAll('laser_treatment_types[]'), treatment_other: data.get('laser_treatment_other') || '', health_conditions: data.getAll('laser_health_conditions[]'), health_other: data.get('laser_health_other') || '', acknowledged: document.getElementById('laserAcknowledged').checked, therapist_signature: document.getElementById('laserTherapistSignature').value.trim(), signed_date: new Date().toISOString().slice(0,10) };
        if (!clientInformation.full_name || !clientInformation.contact_number || !intakeDetails.age || !intakeDetails.acknowledged || !intakeDetails.therapist_signature || (!intakeDetails.treatment_types.length && !intakeDetails.treatment_other)) { document.getElementById('storeConsentHint').textContent = 'Please complete all required laser consent fields and select a treatment type.'; return; }
    } else if (requirement.form_key === 'lash-lift-brow-lamination-consent') {
        clientInformation = { full_name: document.getElementById('lashLiftClientName').value.trim(), contact_number: appointmentRecords[id]?.contact_number || '', email: appointmentRecords[id]?.email || null };
        intakeDetails = { acknowledged: document.getElementById('lashLiftAcknowledged').checked, staff_signature: document.getElementById('lashLiftStaffSignature').value.trim(), signed_date: new Date().toISOString().slice(0,10) };
        if (!clientInformation.full_name || !intakeDetails.acknowledged || !intakeDetails.staff_signature) { document.getElementById('storeConsentHint').textContent = 'Client acknowledgement and staff signature are required.'; return; }
    } else if (requirement.form_key === 'massage-waiver-health-declaration') {
        const data = new FormData(document.getElementById('storeConsentForm'));
        clientInformation = { full_name: document.getElementById('massageClientName').value.trim(), contact_number: document.getElementById('massageContact').value.trim(), email: data.get('massage_email') || null };
        intakeDetails = { age:data.get('massage_age'), date_of_birth:data.get('massage_birthdate'), address:data.get('massage_address'), emergency_contact:data.get('massage_emergency_name'), emergency_relationship:data.get('massage_emergency_relationship'), emergency_contact_number:data.get('massage_emergency_number'), health_conditions:data.getAll('massage_health_conditions[]'), health_other:data.get('massage_health_other')||'', optional_consents:data.getAll('massage_optional_consents[]'), acknowledged:document.getElementById('massageAcknowledged').checked, therapist_signature:document.getElementById('massageTherapistSignature').value.trim(), signed_date:new Date().toISOString().slice(0,10) };
        if (!clientInformation.full_name || !clientInformation.contact_number || !intakeDetails.age || !intakeDetails.acknowledged || !intakeDetails.therapist_signature) { document.getElementById('storeConsentHint').textContent='Please complete all required massage waiver fields.'; return; }
    } else if (requirement.form_key === 'nail-services-consent') {
        clientInformation = { full_name:document.getElementById('nailClientName').value.trim(), contact_number:appointmentRecords[id]?.contact_number || '', email:appointmentRecords[id]?.email || null };
        intakeDetails = { acknowledged:document.getElementById('nailAcknowledged').checked, staff_signature:document.getElementById('nailStaffSignature').value.trim(), signed_date:new Date().toISOString().slice(0,10) };
        if (!clientInformation.full_name || !intakeDetails.acknowledged || !intakeDetails.staff_signature) { document.getElementById('storeConsentHint').textContent='Client acknowledgement and staff signature are required.'; return; }
    } else if (requirement.form_key === 'sauna-consent-waiver') {
        const data = new FormData(document.getElementById('storeConsentForm'));
        clientInformation={full_name:document.getElementById('saunaClientName').value.trim(),contact_number:document.getElementById('saunaContact').value.trim(),email:data.get('sauna_email')||null};
        intakeDetails={age:data.get('sauna_age'),address:data.get('sauna_address'),emergency_contact:data.get('sauna_emergency_name'),emergency_contact_number:data.get('sauna_emergency_number'),health_conditions:data.getAll('sauna_health_conditions[]'),health_other:data.get('sauna_health_other')||'',session_minutes:data.get('sauna_session_minutes'),acknowledged:document.getElementById('saunaAcknowledged').checked,staff_signature:document.getElementById('saunaStaffSignature').value.trim(),signed_date:new Date().toISOString().slice(0,10)};
        if(!clientInformation.full_name||!clientInformation.contact_number||!intakeDetails.age||!intakeDetails.session_minutes||!intakeDetails.acknowledged||!intakeDetails.staff_signature){document.getElementById('storeConsentHint').textContent='Please complete all required sauna waiver fields.';return;}
    } else if (requirement.form_key === 'tca-chemical-peel-consent') {
        const data = new FormData(document.getElementById('storeConsentForm'));
        clientInformation={full_name:document.getElementById('tcaClientName').value.trim(),contact_number:document.getElementById('tcaContact').value.trim(),email:data.get('tca_email')||null};
        intakeDetails={age:data.get('tca_age'),treatment_areas:data.getAll('tca_treatment_areas[]'),treatment_other:data.get('tca_treatment_other')||'',health_disclosure:data.get('tca_health_disclosure')||'',acknowledged:document.getElementById('tcaAcknowledged').checked,staff_signature:document.getElementById('tcaStaffSignature').value.trim(),signed_date:new Date().toISOString().slice(0,10)};
        if(!clientInformation.full_name||!clientInformation.contact_number||!intakeDetails.age||(!intakeDetails.treatment_areas.length&&!intakeDetails.treatment_other)||!intakeDetails.acknowledged||!intakeDetails.staff_signature){document.getElementById('storeConsentHint').textContent='Please complete all required TCA Chemical Peel consent fields and select a treatment area.';return;}
    } else if (requirement.form_key === 'waxing-consent') {
        clientInformation={full_name:document.getElementById('waxingClientName').value.trim(),contact_number:appointmentRecords[id]?.contact_number||'',email:appointmentRecords[id]?.email||null};
        intakeDetails={acknowledged:document.getElementById('waxingAcknowledged').checked,staff_signature:document.getElementById('waxingStaffSignature').value.trim(),signed_date:new Date().toISOString().slice(0,10)};
        if(!clientInformation.full_name||!intakeDetails.acknowledged||!intakeDetails.staff_signature){document.getElementById('storeConsentHint').textContent='Client acknowledgement and staff signature are required.';return;}
    } else if (requirement.form_key === 'vampire-facial') {
        const data = new FormData(document.getElementById('storeConsentForm'));
        clientInformation={full_name:document.getElementById('vampireClientName').value.trim(),contact_number:document.getElementById('vampireContact').value.trim(),email:appointmentRecords[id]?.email||null};
        intakeDetails={date_of_birth:data.get('vampire_date_of_birth')||null,contraindications:data.getAll('vampire_contraindications[]'),other_condition:data.has('vampire_other_condition'),other_condition_details:data.get('vampire_other_condition_details')||'',aftercare_agreement:document.getElementById('vampireAftercareAgreement').checked,e_signature:document.getElementById('vampireSignature').value.trim(),appointment_date:data.get('vampire_appointment_date')||null,treatment_notes:data.get('vampire_treatment_notes')||'',provider_signature:document.getElementById('vampireProviderSignature').value.trim(),signed_date:new Date().toISOString().slice(0,10)};
        if(!clientInformation.full_name||!clientInformation.contact_number||!intakeDetails.date_of_birth||!intakeDetails.appointment_date||!intakeDetails.aftercare_agreement||!intakeDetails.e_signature||!intakeDetails.provider_signature){document.getElementById('storeConsentHint').textContent='Please complete all required Vampire Facial consent fields, including date of birth.';return;}
    } else {
        const form = document.querySelector(`[data-consent-form="${requirement.form_key}"][data-generic-consent-form="1"]`);
        if (!form) { document.getElementById('storeConsentHint').textContent = 'This consent form is not available.'; return; }
        clientInformation = {
            full_name: form.querySelector('[data-generic-client-name]').value.trim(),
            contact_number: form.querySelector('[data-generic-contact-number]').value.trim(),
            email: appointmentRecords[id]?.email || null,
        };
        intakeDetails = {
            date_of_birth: form.querySelector('[data-generic-birthdate]').value || null,
            emergency_contact_number: form.querySelector('[data-generic-emergency-number]').value.trim() || null,
            details: form.querySelector('[data-generic-notes]').value.trim() || '',
            acknowledged: form.querySelector('[data-generic-acknowledged]').checked,
            staff_signature: form.querySelector('[data-generic-staff-signature]').value.trim(),
            signed_date: new Date().toISOString().slice(0,10),
        };
        if (!clientInformation.full_name || !clientInformation.contact_number || !intakeDetails.acknowledged || !intakeDetails.staff_signature) {
            document.getElementById('storeConsentHint').textContent = 'Full name, contact number, acknowledgement, and staff signature are required.';
            return;
        }
    }
    const response = await fetch(`/appointments/${id}/consent`, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ consent_accepted: true, consent_signature: signature, participant_id: requirement.participant_id, service_id: requirement.service_id, consent_template_id: requirement.template_id, client_information: clientInformation, intake_details: intakeDetails }) });
    const data = await response.json();
    if (!response.ok || !data.success) { document.getElementById('storeConsentHint').textContent = data.message || 'Unable to save consent.'; return; }
    window.location.reload();
});

document.addEventListener('click', (event) => {
    const button = event.target.closest('.consent-btn');
    if (!button) return;

    const records = consentRecords[button.dataset.id] || [];
    if (!records.length) return;
    const selector = document.getElementById('consentViewRecord');
    selector._records = records;
    selector.innerHTML = records.map((record, index) => `<option value="${index}">${escapeHtml(record.participant)} — ${escapeHtml(record.service)}</option>`).join('');
    selector.classList.toggle('hidden', records.length < 2);
    selector.value = '0';
    updateConsentViewRecord();
    document.getElementById('consentViewModal').classList.remove('hidden');
    setBodyLock(true);
});

function updateConsentViewRecord() {
    const selector = document.getElementById('consentViewRecord');
    const record = selector?._records?.[Number(selector.value || 0)];
    if (!record) return;
    const consentEmail = record.email ? ` - ${record.email}` : '';
    document.getElementById('consentViewMeta').textContent = `${record.participant} - ${record.contact}${consentEmail} - ${record.service} - Signed ${record.signed_at}`;
    document.getElementById('consentViewText').textContent = record.consent_text;
    document.getElementById('consentViewSignature').src = record.signature_url;
    const facial = record.form_key === 'facial-treatment' && record.intake_details;
    document.getElementById('consentViewFacial').classList.toggle('hidden', !facial);
    if (facial) {
        const details = record.intake_details;
        document.getElementById('consentViewClientInfo').innerHTML = [
            ['Full name', record.name], ['Date of birth', details.date_of_birth],
            ['Contact number', record.contact], ['Email address', record.email || 'Not provided'],
            ['Emergency contact', details.emergency_contact], ['Treatment', record.service],
        ].map(([label, value]) => `<div><dt class="text-xs font-semibold text-[var(--muted)]">${escapeHtml(label)}</dt><dd class="mt-1 font-semibold text-[var(--ink)]">${escapeHtml(value || 'Not provided')}</dd></div>`).join('');
        const questions = {
            pregnant_or_breastfeeding: 'Pregnant or breastfeeding?', allergies: 'Any allergies?',
            uses_prescription_skincare: 'Using Retinol, Accutane, or prescription skincare?',
            skin_conditions: 'Any skin conditions?', recent_facial_procedures: 'Recent facial treatments, peels, or laser procedures?',
        };
        document.getElementById('consentViewHistory').innerHTML = Object.entries(questions).map(([key, label]) => `<div class="flex justify-between gap-3 rounded-lg bg-white px-3 py-2"><dt>${escapeHtml(label)}</dt><dd class="font-bold ${details[key] ? 'text-rose-700' : 'text-emerald-700'}">${details[key] ? 'Yes' : 'No'}</dd></div>`).join('') + `<div class="rounded-lg bg-white px-3 py-2"><dt class="font-semibold">Details</dt><dd class="mt-1 whitespace-pre-line text-[var(--muted)]">${escapeHtml(details.details || 'None provided')}</dd></div>`;
    }
    const filledForm = !facial && record.form_key && record.intake_details;
    document.getElementById('consentViewFilledForm').classList.toggle('hidden', !filledForm);
    if (filledForm) {
        const titles = {
            'cherry-lips-rejuvenation-lip-booster':'Cherry Lips Rejuvenation/Lip booster',
            'glutathione-treatment-consent':'Glutathione Treatment Consent & Waiver Form', 'lash-extensions-consent':'Lash Extensions Consent & Waiver',
            'laser-treatment-consent':'Laser Treatment Consent & Waiver Form', 'lash-lift-brow-lamination-consent':'Lash Lift & Brow Lamination Consent',
            'massage-waiver-health-declaration':'Massage Waiver & Health Declaration Form', 'nail-services-consent':'Nail Services Consent & Waiver',
            'sauna-consent-waiver':'Sauna Consent & Liability Waiver Form', 'tca-chemical-peel-consent':'TCA Chemical Peel Consent Form',
            'waxing-consent':'Waxing Consent & Waiver', 'vampire-facial':'Vampire Facial (PRP Microneedling) Consent'
        };
        document.getElementById('consentViewFormTitle').textContent = titles[record.form_key] || record.service;
        document.getElementById('consentViewFormClient').innerHTML = [['Full name',record.name],['Contact number',record.contact],['Email',record.email||'Not provided'],['Signed',record.signed_at],['Service / Form',record.service]].map(([k,v])=>`<div class="rounded-lg bg-white px-3 py-2"><dt class="text-xs font-semibold text-[var(--muted)]">${escapeHtml(k)}</dt><dd class="mt-1 font-semibold">${escapeHtml(v||'Not provided')}</dd></div>`).join('');
        const labels = {date_of_birth:'Date of birth',age:'Age',address:'Address',emergency_contact:'Emergency contact',emergency_contact_number:'Emergency contact number',emergency_relationship:'Emergency relationship',health_conditions:'Health conditions',contraindications:'Contraindications',other_medical_conditions:'Other medical conditions',health_other:'Other health conditions',other_condition:'Other condition checked',other_condition_details:'Other condition details',treatment_types:'Treatment types',treatment_areas:'Treatment areas',treatment_other:'Other treatment',treatment_notes:'Treatment notes',health_disclosure:'Health disclosure',optional_consents:'Optional consents',session_minutes:'Recommended session minutes',photo_consent_medical:'Medical photo consent',photo_consent_marketing:'Marketing photo consent',printed_name:'Printed name',staff_signature:'Staff signature',therapist_signature:'Therapist signature',provider_signature:'Provider signature',e_signature:'E-signature',aftercare_agreement:'Aftercare agreement',appointment_date:'Appointment date',acknowledged:'Acknowledged',signed_date:'Date signed'};
        const optionSets = {
            'glutathione-treatment-consent': { health_conditions:['pregnant_breastfeeding','asthma','kidney_disease','liver_disease','heart_condition','diabetes','allergies','taking_medications'] },
            'cherry-lips-rejuvenation-lip-booster': { health_conditions:['pregnant_breastfeeding','asthma','kidney_disease','liver_disease','heart_condition','diabetes','allergies','taking_medications'] },
            'laser-treatment-consent': { treatment_types:['Diode Laser Hair Removal','Carbon Laser Facial','Skin Rejuvenation Laser'], health_conditions:['Pregnant / breastfeeding','High blood pressure','Diabetes','Skin disease or infection','Keloid or poor wound healing history','Taking photosensitizing medications','Recent sun exposure / tanning','Epilepsy or seizures','Allergies to skincare products'] },
            'massage-waiver-health-declaration': { health_conditions:['Pregnant','High blood pressure','Heart condition','Diabetes','Cancer or undergoing treatment','Recent surgery (last 6–12 months)','Skin allergies or skin disease','Varicose veins','Epilepsy or seizures','Back pain or chronic pain','Allergic to oils, lotions, or fragrances'], optional_consents:['Essential oils / aromatherapy','Deep tissue soreness understood','Additional recommended treatments'] },
            'sauna-consent-waiver': { health_conditions:['High blood pressure','Heart condition','Diabetes','Pregnancy','Asthma or breathing condition','Skin condition or open wounds','Fever or infection','Epilepsy / seizures','Low/high blood pressure episodes'] },
            'tca-chemical-peel-consent': { treatment_areas:['Face','Underarms (UA)','Groin Area','Buttocks','Neck & Nape','Arms','Legs','Full Body'] },
            'vampire-facial': { contraindications:['Pregnancy or breastfeeding','Active skin infection (bacterial, viral, or fungal)','Active acne or rosacea flare-up','Blood disorders or bleeding tendency','Use of blood thinners (e.g., aspirin, warfarin, etc.)','History of keloid scarring','Autoimmune disease','Cancer or undergoing cancer treatment','Diabetes (uncontrolled)','Herpes simplex (active breakout)','Hepatitis, HIV, or other communicable diseases','Recent facial surgery or chemical peel (within the last 3 months)','Use of Accutane/isotretinoin (within the last 6 months)'] }
        };
        const friendlyOptions = {pregnant_breastfeeding:'Pregnant or breastfeeding',asthma:'Asthma',kidney_disease:'Kidney disease',liver_disease:'Liver disease',heart_condition:'Heart condition',diabetes:'Diabetes',allergies:'Allergies to medications or supplements',taking_medications:'Currently taking medications'};
        document.getElementById('consentViewFormDetails').innerHTML = Object.entries(record.intake_details).map(([key,value]) => {
            const allOptions = optionSets[record.form_key]?.[key];
            if (allOptions) {
                const selected = new Set(Array.isArray(value) ? value : []);
                return `<div class="rounded-lg bg-white px-3 py-3 sm:col-span-2"><dt class="text-xs font-semibold text-[var(--muted)]">${escapeHtml(labels[key] || key.replaceAll('_',' '))}</dt><dd class="mt-2 grid gap-2 sm:grid-cols-2">${allOptions.map(option => `<span class="flex items-start gap-2 text-sm"><span class="font-bold ${selected.has(option) ? 'text-emerald-700' : 'text-stone-400'}">${selected.has(option) ? '☑' : '☐'}</span><span>${escapeHtml(friendlyOptions[option] || option)}</span></span>`).join('')}</dd></div>`;
            }
            const shown = Array.isArray(value) ? (value.join(', ') || 'None selected') : typeof value === 'boolean' ? (value ? '☑ Checked' : '☐ Unchecked') : (value || 'Not provided');
            return `<div class="rounded-lg bg-white px-3 py-2"><dt class="text-xs font-semibold text-[var(--muted)]">${escapeHtml(labels[key] || key.replaceAll('_',' '))}</dt><dd class="mt-1 break-words font-semibold text-[var(--ink)]">${escapeHtml(String(shown))}</dd></div>`;
        }).join('');
    }
}
document.getElementById('consentViewRecord')?.addEventListener('change', updateConsentViewRecord);

function closeConsentView() {
    document.getElementById('consentViewModal').classList.add('hidden');
    document.getElementById('consentViewSignature').src = '';
    setBodyLock(false);
}

function openPreviewModal(id) {
    const appointment = appointmentRecords[id];
    if (!appointment) return;

    document.getElementById('previewModalMeta').textContent = `#${appointment.id} - ${appointment.booking_type}`;
    document.getElementById('previewClient').textContent = appointment.full_name;
    document.getElementById('previewContact').textContent = appointment.contact_number;
    document.getElementById('previewEmail').textContent = appointment.email || 'Email not provided';
    document.getElementById('previewService').textContent = appointment.service_name;
    document.getElementById('previewAmount').textContent = money(appointment.service_price);
    document.getElementById('previewSchedule').textContent = `${appointment.date} at ${appointment.display_time}`;
    document.getElementById('previewBooking').textContent = `Booking: ${appointment.booking_type}`;
    document.getElementById('previewStatus').textContent = appointment.status;
    document.getElementById('previewAssigned').textContent = `Staff: ${appointment.assigned_staff}`;
    document.getElementById('previewServiceAssignments').innerHTML = (appointment.participants || []).map(participant => `
        <div class="rounded-xl bg-[rgba(230,218,200,.22)] p-3">
            <p class="text-sm font-semibold text-[var(--ink)]">${escapeHtml(participant.name)}</p>
            <div class="mt-2 space-y-2">${(participant.service_items || []).map(service => {
                const status = service.status || 'scheduled';
                const canTrack = false;
                return `<div class="rounded-lg bg-white/80 p-2" data-service-delivery-card>
                    <div class="flex items-start justify-between gap-3 text-xs"><span class="text-[var(--muted)]">${escapeHtml(service.name)}<span class="mt-0.5 block capitalize">${escapeHtml(String(status).replace('_', ' '))}${service.scheduled_date ? ` · ${escapeHtml(service.scheduled_date)} ${escapeHtml(service.scheduled_time || '')}` : ''}</span>${status === 'rescheduled' ? `<span class="mt-1 block font-semibold text-violet-700">Moved to appointment #${escapeHtml(service.rescheduled_to_appointment_id || '—')} · Original service locked</span>` : ''}</span><strong class="text-right text-[var(--ink)]">${escapeHtml((service.staff_names || []).join(', ') || (status === 'rescheduled' ? 'Moved' : 'Needs assignment'))}</strong></div>
                    ${canTrack ? `<div class="mt-2 grid gap-2 border-t border-[rgba(164,141,120,.12)] pt-2 sm:grid-cols-[1fr_auto]">
                        <select class="theme-field service-status-select px-2 py-1.5 text-xs" data-original-status="${escapeHtml(status)}"><option value="scheduled" ${status === 'scheduled' ? 'selected' : ''}>Scheduled</option><option value="completed" ${status === 'completed' ? 'selected' : ''}>Completed</option><option value="not_completed" ${status === 'not_completed' ? 'selected' : ''}>Not completed</option></select>
                        <button type="button" class="theme-button save-service-status rounded-lg px-3 py-1.5 text-xs font-semibold" data-appointment="${appointment.id}" data-participant="${participant.id}" data-service="${service.id}">Update</button>
                    </div><div class="service-reschedule-fields mt-2 hidden grid gap-2 sm:grid-cols-2"><div class="date-entry"><input type="text" class="theme-field service-reschedule-date px-2 py-1.5 text-xs" inputmode="numeric" pattern="\\d{4}-\\d{2}-\\d{2}" placeholder="YYYY-MM-DD" value="${escapeHtml(service.scheduled_date || '')}"><input type="date" class="theme-field date-picker-button px-2 py-1.5 text-xs" min="${new Date().toISOString().slice(0, 10)}" value="${escapeHtml(service.scheduled_date || '')}" aria-label="Pick reschedule date" data-date-picker-for-class="service-reschedule-date"></div><input type="time" min="09:00" max="19:00" step="1800" class="theme-field service-reschedule-time px-2 py-1.5 text-xs" value="${escapeHtml(service.scheduled_time || '')}"></div>` : ''}
                </div>`;
            }).join('')}</div>
        </div>
    `).join('') || '<p class="text-sm text-[var(--muted)]">No service assignment records.</p>';
    const previewAssignments = document.getElementById('previewServiceAssignments');
    previewAssignments.querySelectorAll('.service-status-select').forEach(select => {
        const toggle = () => select.closest('[data-service-delivery-card]').querySelector('.service-reschedule-fields')?.classList.toggle('hidden', !(select.value === 'scheduled' && select.dataset.originalStatus === 'not_completed'));
        select.addEventListener('change', toggle);
        toggle();
    });
    previewAssignments.querySelectorAll('.save-service-status').forEach(button => button.addEventListener('click', () => saveServiceStatus(button)));
    document.getElementById('previewNotes').textContent = appointment.notes || 'No notes.';

    const consent = (consentRecords[id] || [])[0];
    const consentStatus = document.getElementById('previewConsentStatus');
    const consentDetails = document.getElementById('previewConsentDetails');
    const consentSignature = document.getElementById('previewConsentSignature');
    consentDetails.classList.toggle('hidden', !consent);

    if (consent) {
        consentStatus.textContent = 'Signed';
        consentStatus.className = 'rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200';
        document.getElementById('previewConsentMeta').textContent = `Signed ${consent.signed_at} for ${consent.service}`;
        document.getElementById('previewConsentText').textContent = consent.consent_text;
        consentSignature.src = consent.signature_url;
    } else {
        consentStatus.textContent = appointment.requires_consent ? 'Missing' : 'Not required';
        consentStatus.className = appointment.requires_consent
            ? 'rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200'
            : 'rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600';
        document.getElementById('previewConsentMeta').textContent = appointment.requires_consent
            ? 'This service requires consent, but no signed record is attached.'
            : 'Consent is not required for this service.';
        document.getElementById('previewConsentText').textContent = '';
        consentSignature.src = '';
    }

    document.getElementById('previewModal').classList.remove('hidden');
    setBodyLock(true);
}

function closePreviewModal() {
    document.getElementById('previewModal').classList.add('hidden');
    document.getElementById('previewConsentSignature').src = '';
    setBodyLock(false);
}

function openEditAppointmentModal(id) {
    const appointment = appointmentRecords[id];
    const modal = document.getElementById('editAppointmentModal');
    if (!appointment || !modal) return;

    document.getElementById('edit_appointment_id').value = appointment.id;
    document.getElementById('edit_full_name').value = appointment.full_name;
    document.getElementById('edit_contact_number').value = appointment.contact_number;
    document.getElementById('edit_email').value = appointment.email || '';
    document.getElementById('edit_party_size').value = appointment.party_size || 1;
    Array.from(document.getElementById('edit_service_id').options).forEach(option => {
        option.selected = (appointment.service_ids || [appointment.service_id]).map(String).includes(option.value);
    });
    document.getElementById('edit_date').value = appointment.date;
    document.getElementById('edit_time').value = appointment.time;
    document.getElementById('edit_status').value = appointment.status;
    document.getElementById('edit_notes').value = appointment.notes || '';
    const consentStep = document.getElementById('workflowConsentStep');
    consentStep.dataset.id = appointment.id;
    consentStep.dataset.name = appointment.full_name;
    document.getElementById('workflowViewConsent').dataset.id = appointment.id;
    renderServiceAssignmentEditor(appointment);
    updateOperationalBanner(appointment);
    updateCancelledEditState(appointment, true);

    const serviceSelect = document.getElementById('edit_service_id');
    const lockHint = document.getElementById('editServiceLockHint');
    const serviceToggle = document.getElementById('toggleServiceCatalog');
    const servicesLocked = appointment.services_locked ?? appointment.has_invoice;
    serviceSelect.disabled = servicesLocked;
    lockHint.classList.toggle('hidden', !servicesLocked);
    serviceToggle.disabled = servicesLocked;
    serviceToggle.textContent = servicesLocked ? 'Services locked' : 'Change services';
    const addServiceButton = document.getElementById('addServiceFromWorkflow');
    if (addServiceButton) {
        addServiceButton.disabled = servicesLocked;
        addServiceButton.classList.toggle('opacity-50', servicesLocked);
        addServiceButton.classList.toggle('cursor-not-allowed', servicesLocked);
    }
    document.getElementById('editServiceCatalog').classList.add('hidden');
    document.getElementById('addServicePanel')?.classList.add('hidden');
    document.getElementById('editBookingDetails').open = false;
    updateEditServiceSummary();
    updateCancelledEditState(appointment);

    modal.classList.remove('hidden');
    setBodyLock(true);
}

function updateCancelledEditState(appointment, resetFields = false) {
    const cancelled = appointment.status === 'cancelled';
    document.getElementById('editGuidedWorkflowSection')?.classList.toggle('hidden', cancelled);
    document.getElementById('editNotesSection')?.classList.toggle('hidden', cancelled);
    document.getElementById('editAppointmentSubmitBtn')?.classList.toggle('hidden', cancelled);
    if (!cancelled && !resetFields) return;
    document.getElementById('editBookingDetails')?.querySelectorAll('input, select, textarea, button').forEach(field => {
        field.disabled = cancelled;
    });
}

function updateOperationalBanner(appointment) {
    const status = document.getElementById('editOperationalStatus');
    const hint = document.getElementById('editOperationalHint');
    const confirm = document.getElementById('confirmAppointmentFromManage');
    const cancel = document.getElementById('cancelAppointmentFromManage');
    if (!status || !hint || !confirm || !cancel) return;
    status.textContent = appointment.status;
    hint.textContent = appointment.status === 'pending'
        ? 'Confirm this booking before starting, completing, or rescheduling services.'
        : appointment.status === 'confirmed' ? 'Services can now be assigned and updated.'
        : appointment.status === 'in_progress' ? 'At least one service is currently in progress.'
        : appointment.status === 'completed' ? 'All active services are complete.'
        : appointment.status === 'rescheduled' ? 'This service was moved to a new appointment.' : 'This booking is cancelled.';
    confirm.classList.toggle('hidden', appointment.status !== 'pending');
    confirm.dataset.id = appointment.id;
    cancel.classList.toggle('hidden', ['cancelled', 'completed'].includes(appointment.status));
    cancel.dataset.id = appointment.id;
}

async function updateAppointmentStatusFromManage(button, statusValue, loadingText, successMessage) {
    const appointment = appointmentRecords[button.dataset.id];
    if (!appointment) return;
    button.disabled = true;
    const originalText = button.textContent;
    button.textContent = loadingText;
    try {
        const response = await fetch(`/appointments/${appointment.id}/status`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: statusValue }),
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Unable to update appointment.');
        if (statusValue === 'cancelled') {
            window.location.reload();
            return;
        }
        appointment.status = statusValue;
        document.getElementById('edit_status').value = statusValue;
        renderServiceAssignmentEditor(appointment);
        updateOperationalBanner(appointment);
        updateCancelledEditState(appointment);
        showToast(successMessage, 'success');
    } catch (error) {
        showToast(error.message || 'Unable to update appointment.');
    } finally {
        button.disabled = false;
        button.textContent = originalText;
    }
}

document.getElementById('confirmAppointmentFromManage')?.addEventListener('click', function () {
    updateAppointmentStatusFromManage(this, 'confirmed', 'Confirming...', 'Appointment confirmed. Service actions are now available.');
});

document.getElementById('cancelAppointmentFromManage')?.addEventListener('click', function () {
    if (!confirm('Cancel this appointment? Use this only when the client no longer wants any service.')) return;
    updateAppointmentStatusFromManage(this, 'cancelled', 'Cancelling...', 'Appointment cancelled.');
});

function updateEditServiceSummary() {
    const select = document.getElementById('edit_service_id');
    const summary = document.getElementById('editServiceSummary');
    if (!select || !summary) return;
    const names = Array.from(select.selectedOptions).map(option => option.textContent.trim());
    summary.textContent = names.join(', ') || 'No service selected';
    refreshAdditionalServiceOptions();
}

document.getElementById('toggleServiceCatalog')?.addEventListener('click', function () {
    const catalog = document.getElementById('editServiceCatalog');
    const opening = catalog.classList.contains('hidden');
    catalog.classList.toggle('hidden', !opening);
    this.textContent = opening ? 'Hide services' : 'Change services';
});

function refreshAdditionalServiceOptions() {
    const serviceSelect = document.getElementById('edit_service_id');
    const additionalSelect = document.getElementById('additional_service_id');
    if (!serviceSelect || !additionalSelect) return;

    const selected = new Set(Array.from(serviceSelect.selectedOptions).map(option => option.value));
    const availableOptions = Array.from(serviceSelect.options).filter(option => option.value && !selected.has(option.value));
    additionalSelect.innerHTML = '<option value="">Select additional service</option>' + availableOptions
        .map(option => `<option value="${escapeHtml(option.value)}">${escapeHtml(option.textContent.trim())}</option>`)
        .join('');
}

document.getElementById('addServiceFromWorkflow')?.addEventListener('click', function () {
    const panel = document.getElementById('addServicePanel');
    const serviceSelect = document.getElementById('edit_service_id');

    if (!panel || !serviceSelect || serviceSelect.disabled) return;

    refreshAdditionalServiceOptions();
    panel.classList.toggle('hidden');
    if (!panel.classList.contains('hidden')) {
        panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        document.getElementById('additional_service_id')?.focus({ preventScroll: true });
    }
});

document.getElementById('appendAdditionalService')?.addEventListener('click', function () {
    const serviceSelect = document.getElementById('edit_service_id');
    const additionalSelect = document.getElementById('additional_service_id');
    if (!serviceSelect || !additionalSelect || !additionalSelect.value) {
        showToast('Choose the service to add first.');
        return;
    }

    const option = Array.from(serviceSelect.options).find(item => item.value === additionalSelect.value);
    if (!option) return;

    option.selected = true;
    updateEditServiceSummary();
    refreshAssignmentEditorStructure();
    saveEditAppointment({
        button: this,
        loadingText: 'Adding...',
        errorMessage: 'Unable to add service.',
    });
});

function updateAssignmentProgress() {
    const selects = Array.from(document.querySelectorAll('#editServiceAssignments select'));
    const assigned = selects.filter(select => select.selectedOptions.length > 0).length;
    const progress = document.getElementById('editAssignmentProgress');
    if (progress) progress.textContent = `${assigned}/${selects.length} assigned`;
}

function allDayTimeOptions() {
    const options = ['<option value="">Select time</option>'];
    for (let minutes = 9 * 60; minutes <= 19 * 60; minutes += 30) {
        const hours = String(Math.floor(minutes / 60)).padStart(2, '0');
        const mins = String(minutes % 60).padStart(2, '0');
        const displayHours = Math.floor(minutes / 60) % 12 || 12;
        options.push(`<option value="${hours}:${mins}">${displayHours}:${mins} ${minutes < 12 * 60 ? 'AM' : 'PM'}</option>`);
    }
    return options.join('');
}

function renderServiceAssignmentEditor(appointment) {
    const container = document.getElementById('editServiceAssignments');
    if (!container) return;

    const participants = appointment.participants || [];
    container.innerHTML = `
        ${participants.length > 1 ? `<div class="client-step-nav sticky top-2 z-20 rounded-xl p-2">
            <div class="mb-2 flex items-center justify-between gap-3 px-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Group clients</span>
                <span id="activeClientStepHint" class="text-[11px] font-semibold text-[var(--desert-rock)]"></span>
            </div>
            <div class="flex gap-2 overflow-x-auto pb-1">
                ${participants.map((participant, index) => {
                    const services = participant.service_items || [];
                    const completed = services.length > 0 && services.every(service => ['completed', 'rescheduled'].includes(service.status || 'scheduled'));
                    return `<button type="button" class="client-step-button shrink-0 rounded-lg px-3 py-2 text-left text-xs font-semibold" data-client-step="${participant.position}" data-complete="${completed ? 'true' : 'false'}">
                        <span class="block text-[10px] uppercase opacity-75">Client ${index + 1}</span>
                        <span class="block max-w-32 truncate">${escapeHtml(participant.name)}</span>
                    </button>`;
                }).join('')}
            </div>
        </div>` : ''}
        ${participants.map((participant, participantIndex) => {
            const participantServices = participant.service_items || [];
            const finishedCount = participantServices.filter(service => ['completed', 'rescheduled'].includes(service.status || 'scheduled')).length;
            const assignedCount = participantServices.filter(service => (service.staff_ids || []).length > 0 || (service.staff_names || []).length > 0 || service.status === 'rescheduled').length;
            return `
        <section class="service-client-card rounded-xl p-3" data-client-card="${participant.position}">
            <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="service-client-number flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-bold">${participantIndex + 1}</span>
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-[var(--muted)]">Client ${escapeHtml(participant.position)} of ${participants.length}</span>
                        <label class="mt-1 block">
                            <span class="sr-only">Client ${escapeHtml(participant.position)} name</span>
                            <input type="text" class="theme-field participant-name-input px-3 py-2 text-sm font-semibold" data-participant-position="${participant.position}" value="${escapeHtml(participant.name)}" placeholder="Enter client name">
                        </label>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="rounded-full bg-[rgba(230,218,200,.5)] px-2.5 py-1 text-[10px] font-semibold text-[var(--muted)]">${assignedCount}/${participantServices.length} assigned</span>
                    <span class="rounded-full ${finishedCount === participantServices.length && participantServices.length ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'} px-2.5 py-1 text-[10px] font-semibold">${finishedCount}/${participantServices.length} done</span>
                </div>
            </div>
            <div class="space-y-2">${(participant.service_items || []).map(service => {
                const selected = new Set((service.staff_ids || []).map(String));
                const serviceStatus = service.status || 'scheduled';
                const stagedService = !service.line_id;
                const terminalService = ['completed', 'rescheduled'].includes(serviceStatus);
                const canRemoveService = canEditAssignments && appointment.status !== 'cancelled' && service.line_id && !['completed', 'rescheduled'].includes(serviceStatus);
                const consentRequirement = (appointment.consent_requirements || []).find(requirement => String(requirement.participant_id) === String(participant.id) && String(requirement.service_id) === String(service.id));
                const consentReady = !consentRequirement || consentRequirement.signed;
                const hasAssignedStaff = (service.staff_ids || []).length > 0 || (service.staff_names || []).length > 0;
                const canUpdateDelivery = ['confirmed', 'in_progress', 'completed'].includes(appointment.status) && service.line_id && !terminalService;
                const isWalkIn = appointment.booking_type === 'walk-in';
                const canStartOrComplete = canUpdateDelivery && hasAssignedStaff && consentReady;
                const statusLabel = serviceStatus === 'scheduled' && service.scheduled_date ? 'Rescheduled' : (serviceStatus === 'scheduled' ? 'Not started' : serviceStatus.replace('_', ' '));
                const currentStatusOption = isWalkIn
                    ? 'Ready for payment'
                    : (serviceStatus === 'scheduled' ? 'Current: Not started' : `Current: ${statusLabel}`);
                const deliveryOptions = isWalkIn
                    ? `${serviceStatus !== 'completed' && serviceStatus !== 'rescheduled' ? '<option value="reschedule">Reschedule</option>' : ''}${canRemoveService ? '<option value="remove">Remove this service</option>' : ''}`
                    : `${['scheduled', 'not_completed'].includes(serviceStatus) && canStartOrComplete ? '<option value="in_progress">Start service</option>' : ''}${serviceStatus !== 'completed' && serviceStatus !== 'rescheduled' && canStartOrComplete ? '<option value="completed">Mark completed</option>' : ''}${serviceStatus !== 'completed' && serviceStatus !== 'rescheduled' ? '<option value="reschedule">Reschedule</option>' : ''}${canRemoveService ? '<option value="remove">Remove this service</option>' : ''}`;
                const scheduleLabel = serviceStatus === 'rescheduled'
                    ? `Moved to appointment #${service.rescheduled_to_appointment_id || '—'} · ${service.scheduled_date || ''} ${service.scheduled_time || ''}`
                    : (service.scheduled_date ? ` · ${service.scheduled_date} ${service.scheduled_time || ''}` : '');
                return `<div class="service-task rounded-lg px-3 py-2.5" data-service-delivery-card data-state="${escapeHtml(serviceStatus)}">
                    <div class="flex items-center gap-2"><div class="min-w-0 flex-1"><strong class="block truncate text-sm text-[var(--ink)]">${escapeHtml(service.name)}</strong><span class="service-staff-summary block truncate text-[11px] text-[var(--muted)]">${escapeHtml((service.staff_names || []).join(', ') || (serviceStatus === 'rescheduled' ? 'Assignment moved to new appointment' : 'Unassigned'))}</span><span class="block text-[10px] text-[var(--muted)]">${escapeHtml(scheduleLabel)}</span></div><span class="rounded-full px-2 py-1 text-[10px] font-semibold capitalize ${serviceStatus === 'completed' ? 'bg-emerald-50 text-emerald-700' : serviceStatus === 'in_progress' ? 'bg-blue-50 text-blue-700' : serviceStatus === 'rescheduled' ? 'bg-violet-50 text-violet-700' : serviceStatus === 'not_completed' ? 'bg-amber-50 text-amber-700' : 'bg-stone-100 text-stone-600'}">${escapeHtml(statusLabel)}</span>${terminalService && !canRemoveService ? '<span class="rounded-lg bg-stone-100 px-2.5 py-1.5 text-[10px] font-semibold text-stone-500">Locked</span>' : ''}</div>
                    <div class="service-task-editor mt-2 ${terminalService && !canRemoveService ? 'hidden' : ''} grid gap-3 pt-3 sm:grid-cols-2">
                      <div><label class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-[var(--muted)]">Assigned staff</label>
                        <select multiple name="service_assignments[${participant.position}][${service.id}][]" class="theme-field service-assignment-select px-3 py-2" ${stagedService ? 'data-staged-service="true"' : ''}>
                            ${staffRecords.map(member => `<option value="${member.id}" ${selected.has(String(member.id)) ? 'selected' : ''}>${escapeHtml(member.name)}</option>`).join('')}
                        </select>
                        ${canEditAssignments ? `<span class="assignment-save-state mt-1 block text-[10px] font-semibold text-[var(--muted)]" data-appointment="${appointment.id}" data-participant="${participant.id || ''}" data-service="${service.id}">${stagedService ? 'Adding service...' : 'Changes save automatically'}</span>` : ''}
                      </div>
                      <div><label class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-[var(--muted)]">${isWalkIn ? 'Walk-in action' : 'Service result'}</label>
                        <div class="grid grid-cols-[1fr_auto] gap-2">
                            <select class="theme-field service-status-select px-3 py-2 text-xs" data-original-status="${escapeHtml(serviceStatus)}" ${canUpdateDelivery || canRemoveService ? '' : 'disabled'}>
                                <option value="no_change" selected>${escapeHtml(currentStatusOption)}</option>${deliveryOptions}
                            </select>
                            <button type="button" class="theme-button save-service-status hidden rounded-lg px-3 py-2 text-xs font-semibold" data-appointment="${appointment.id}" data-participant="${participant.id}" data-service="${service.id}" ${canUpdateDelivery || canRemoveService ? '' : 'disabled'}>Reschedule</button>
                        </div></div>
                      <div class="service-reschedule-fields hidden grid gap-2 sm:col-span-2 sm:grid-cols-2">
                            <div><label class="mb-1 block text-[10px] font-semibold uppercase text-[var(--muted)]">New date</label><div class="date-entry"><input type="text" class="theme-field service-reschedule-date px-3 py-2 text-xs" inputmode="numeric" pattern="\\d{4}-\\d{2}-\\d{2}" placeholder="YYYY-MM-DD"><input type="date" class="theme-field date-picker-button px-2 py-2 text-xs" min="${new Date().toISOString().slice(0, 10)}" aria-label="Pick reschedule date" data-date-picker-for-class="service-reschedule-date"></div></div>
                            <div><label class="mb-1 block text-[10px] font-semibold uppercase text-[var(--muted)]">New time</label><select class="theme-field service-reschedule-time px-3 py-2 text-xs">${allDayTimeOptions()}</select></div>
                        </div>
                        ${canUpdateDelivery && !hasAssignedStaff ? '<p class="mt-1 text-[11px] text-[var(--muted)]">Assign staff before starting or completing. You may reschedule this service now.</p>' : (consentRequirement && !consentRequirement.signed && canUpdateDelivery ? '<p class="mt-1 text-[11px] text-[var(--muted)]">You may reschedule now. Complete consent before starting or completing this service.</p>' : (canUpdateDelivery ? '' : '<p class="mt-1 text-[11px] text-[var(--muted)]">Confirm the appointment to update this service.</p>'))}
                    </div>
                </div>`;
            }).join('')}</div>
            ${participants.length > 1 ? `<div class="mt-3 flex flex-col gap-2 border-t border-[rgba(164,141,120,.14)] pt-3 sm:flex-row sm:items-center sm:justify-between">
                <span class="text-xs font-semibold text-[var(--muted)]">Current client: <span data-current-client-name>${escapeHtml(participant.name)}</span></span>
                <div class="flex gap-2">
                    ${participantIndex > 0 ? `<button type="button" class="muted-button rounded-lg px-3 py-2 text-xs font-semibold" data-client-jump="${participants[participantIndex - 1].position}">Previous client</button>` : ''}
                    ${participantIndex < participants.length - 1 ? `<button type="button" class="theme-button rounded-lg px-3 py-2 text-xs font-semibold" data-save-next-client="${participants[participantIndex + 1].position}">Save & next: ${escapeHtml(participants[participantIndex + 1].name)}</button>` : '<span class="rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700">Last client</span>'}
                </div>
            </div>` : ''}
        </section>`;
        }).join('')}
    `;

    container.querySelectorAll('[data-client-step], [data-client-jump]').forEach(button => {
        button.addEventListener('click', () => focusGroupClient(button.dataset.clientStep || button.dataset.clientJump));
    });
    container.querySelectorAll('[data-save-next-client]').forEach(button => {
        button.addEventListener('click', () => {
            editSaveNextClientPosition = button.dataset.saveNextClient;
            document.getElementById('editAppointmentForm')?.requestSubmit();
        });
    });
    container.querySelectorAll('.participant-name-input').forEach(input => {
        input.addEventListener('input', () => {
            const position = input.dataset.participantPosition;
            const name = input.value.trim() || `Client ${position}`;
            const step = container.querySelector(`[data-client-step="${CSS.escape(String(position))}"] span:last-child`);
            const current = input.closest('[data-client-card]')?.querySelector('[data-current-client-name]');
            if (step) step.textContent = name;
            if (current) current.textContent = name;
            if (position === '1') document.getElementById('edit_full_name').value = name;
        });
    });
    container.querySelectorAll('.service-assignment-select').forEach(select => {
        enhanceStaffPicker(select);
        select.addEventListener('change', () => {
            updateAssignmentProgress();
            const state = select.closest('[data-service-delivery-card]').querySelector('.assignment-save-state');
            if (select.dataset.stagedService === 'true') {
                if (state) state.textContent = 'Adding service...';
                return;
            }
            if (state) saveServiceAssignment(state);
        });
    });
    container.querySelectorAll('.service-status-select').forEach(select => {
        const toggleReschedule = () => {
            const fields = select.closest('[data-service-delivery-card]').querySelector('.service-reschedule-fields');
            fields?.classList.toggle('hidden', select.value !== 'reschedule');
            select.closest('[data-service-delivery-card]').querySelector('.save-service-status')?.classList.toggle('hidden', select.value !== 'reschedule');
            if (select.value === 'reschedule') {
                const dateInput = fields?.querySelector('.service-reschedule-date');
                dateInput?.focus();
                try { dateInput?.showPicker?.(); } catch (error) { /* Browser may require a direct gesture. */ }
            }
            if (!['no_change', 'reschedule'].includes(select.value)) {
                if (select.value === 'remove') {
                    const card = select.closest('[data-service-delivery-card]');
                    const serviceName = card?.querySelector('strong')?.textContent?.trim() || 'this service';
                    if (!confirm(`Remove ${serviceName} from this client?`)) {
                        select.value = 'no_change';
                        return;
                    }
                    removeServiceLine(select.closest('[data-service-delivery-card]').querySelector('.save-service-status'));
                    return;
                }
                if (select.value === 'completed') {
                    const card = select.closest('[data-service-delivery-card]');
                    const serviceName = card?.querySelector('strong')?.textContent?.trim() || 'this service';
                    openServiceCompletionConfirm(serviceName, () => saveServiceStatus(select.closest('[data-service-delivery-card]').querySelector('.save-service-status')), () => { select.value = 'no_change'; });
                    return;
                }
                saveServiceStatus(select.closest('[data-service-delivery-card]').querySelector('.save-service-status'));
            }
        };
        select.addEventListener('change', toggleReschedule);
        toggleReschedule();
    });
    container.querySelectorAll('.save-service-status').forEach(button => button.addEventListener('click', () => saveServiceStatus(button)));
    updateAssignmentProgress();
    updateGuidedWorkflow(appointment);
    const firstOpen = participants.find(participant => (participant.service_items || []).some(service => !['completed', 'rescheduled'].includes(service.status || 'scheduled')));
    focusGroupClient(firstOpen?.position || participants[0]?.position, false);
}

function focusGroupClient(position, shouldScroll = true) {
    if (!position) return;
    const container = document.getElementById('editServiceAssignments');
    const target = container?.querySelector(`[data-client-card="${CSS.escape(String(position))}"]`);
    if (!container || !target) return;

    container.querySelectorAll('[data-client-card]').forEach(card => {
        card.dataset.active = card === target ? 'true' : 'false';
    });
    container.querySelectorAll('[data-client-step]').forEach(button => {
        button.dataset.active = button.dataset.clientStep === String(position) ? 'true' : 'false';
    });

    const name = target.querySelector('.participant-name-input')?.value.trim() || `Client ${position}`;
    const hint = document.getElementById('activeClientStepHint');
    if (hint) hint.textContent = `Now viewing ${name}`;

    if (shouldScroll) {
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        target.querySelector('.participant-name-input, .staff-picker-trigger, .service-status-select, button')?.focus({ preventScroll: true });
    }
}

let completionConfirmAction = null;
let completionCancelAction = null;

function openServiceCompletionConfirm(serviceName, onConfirm, onCancel) {
    completionConfirmAction = onConfirm;
    completionCancelAction = onCancel;
    const modal = document.getElementById('completeServiceConfirmModal');
    if (modal.parentElement !== document.body) document.body.appendChild(modal);
    document.getElementById('completeServiceConfirmName').textContent = serviceName;
    modal.classList.remove('hidden');
    document.getElementById('confirmServiceCompletion').focus();
}

function closeServiceCompletionConfirm(confirmed = false) {
    document.getElementById('completeServiceConfirmModal').classList.add('hidden');
    const action = confirmed ? completionConfirmAction : completionCancelAction;
    completionConfirmAction = null;
    completionCancelAction = null;
    action?.();
}

document.getElementById('confirmServiceCompletion')?.addEventListener('click', () => closeServiceCompletionConfirm(true));
document.querySelectorAll('[data-completion-cancel]').forEach(button => button.addEventListener('click', () => closeServiceCompletionConfirm(false)));

function updateGuidedWorkflow(appointment) {
    const services = (appointment.participants || []).flatMap(participant => participant.service_items || []);
    const allAssigned = services.length > 0 && services.every(service => (service.staff_ids || []).length > 0 || (service.staff_names || []).length > 0 || service.status === 'rescheduled');
    const requirements = appointment.consent_requirements || [];
    const unsigned = requirements.filter(requirement => !requirement.signed);
    const readyForConsent = unsigned.filter(requirement => requirement.staff_name);
    const consentComplete = unsigned.length === 0;
    const isWalkIn = appointment.booking_type === 'walk-in';
    const readyServices = services.filter(service => {
        const status = service.status || 'scheduled';
        if (!['scheduled', 'in_progress', 'not_completed'].includes(status)) return false;
        const assigned = (service.staff_ids || []).length > 0 || (service.staff_names || []).length > 0;
        const requirement = requirements.find(item => String(item.participant_id) === String(service.participant_id) && String(item.service_id) === String(service.id));
        return assigned && (!requirement || requirement.signed);
    });
    const consent = document.getElementById('workflowConsentStep');
    const assignStatus = document.getElementById('workflowAssignStatus');
    const assignAction = document.getElementById('workflowAssignAction');
    const consentStatus = document.getElementById('workflowConsentStatus');
    const viewConsent = document.getElementById('workflowViewConsent');
    const service = document.getElementById('workflowServiceStep');
    if (consent) {
        consent.disabled = readyForConsent.length === 0 || consentComplete;
        consent.classList.toggle('hidden', requirements.length === 0 || consentComplete);
        consent.textContent = `Complete consent${readyForConsent.length > 1 ? ` (${readyForConsent.length})` : ''}`;
    }
    if (assignStatus) assignStatus.textContent = allAssigned ? 'All services assigned' : 'Select staff for each service';
    if (assignAction) {
        assignAction.textContent = allAssigned ? 'Review assignments' : 'Assign staff';
        assignAction.classList.toggle('muted-button', allAssigned);
        assignAction.classList.toggle('theme-button', !allAssigned);
    }
    if (consentStatus) consentStatus.textContent = requirements.length === 0 ? 'Not required' : (consentComplete ? 'Completed' : (readyForConsent.length ? `${readyForConsent.length} form${readyForConsent.length === 1 ? '' : 's'} ready` : 'Assign staff to consent service'));
    viewConsent?.classList.toggle('hidden', !(consentRecords[appointment.id] || []).length);
    document.getElementById('workflowAssignStep')?.classList.toggle('ring-2', allAssigned);
    service?.classList.toggle('opacity-50', isWalkIn || readyServices.length === 0);
    if (service) service.querySelector('p').textContent = isWalkIn
        ? (consentComplete ? 'Waiting for payment' : 'Complete consent before payment')
        : (readyServices.length ? `${readyServices.length} ready to start` : 'Assign staff / consent per service');
}

document.getElementById('workflowAssignAction')?.addEventListener('click', () => {
    const cards = Array.from(document.querySelectorAll('#editServiceAssignments [data-service-delivery-card]'));
    const target = cards.find(card => {
        const select = card.querySelector('.service-assignment-select');
        return select && select.selectedOptions.length === 0;
    }) || cards[0];
    const clientCard = target?.closest('[data-client-card]');
    if (clientCard) focusGroupClient(clientCard.dataset.clientCard, false);
    target?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    target?.querySelector('.staff-picker-trigger')?.focus();
});

async function saveServiceAssignment(button) {
    if (!button.dataset.participant) {
        showToast('The new service is still being added. Please try again in a moment.');
        return;
    }
    const card = button.closest('[data-service-delivery-card]');
    const staffIds = Array.from(card.querySelector('.service-assignment-select').selectedOptions).map(option => option.value);
    button.textContent = 'Saving...';
    try {
        const response = await fetch(`/appointments/${button.dataset.appointment}/participants/${button.dataset.participant}/services/${button.dataset.service}/assignment`, {
            method: 'PATCH',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ staff_ids: staffIds }),
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Unable to save staff assignment.');
        const names = (data.staff || []).map(member => member.name);
        card.querySelector('.service-staff-summary').textContent = names.join(', ') || 'Unassigned';
        const record = appointmentRecords[button.dataset.appointment];
        const participant = record?.participants?.find(item => String(item.id) === String(button.dataset.participant));
        const service = participant?.service_items?.find(item => String(item.id) === String(button.dataset.service));
        if (service) {
            service.staff_ids = (data.staff || []).map(member => member.id);
            service.staff_names = names;
        }
        (record?.consent_requirements || []).filter(requirement => String(requirement.participant_id) === String(button.dataset.participant) && String(requirement.service_id) === String(button.dataset.service)).forEach(requirement => { requirement.staff_name = names.join(', '); });
        if (record) {
            record.assigned_staff = data.appointment_staff || 'Unassigned';
            renderServiceAssignmentEditor(record);
            focusGroupClient(participant?.position || card.closest('[data-client-card]')?.dataset.clientCard, false);
            updateGuidedWorkflow(record);
        }
        button.textContent = 'Saved';
        showToast(data.message, 'success');
        setTimeout(() => { button.textContent = 'Changes save automatically'; }, 1200);
    } catch (error) {
        showToast(error.message || 'Unable to save staff assignment.');
        button.textContent = 'Not saved — change selection to retry';
    }
}

async function saveServiceStatus(button) {
    const card = button.closest('[data-service-delivery-card]');
    const select = card.querySelector('.service-status-select');
    if (select.value === 'no_change') {
        showToast('Choose a service action first.');
        return;
    }
    const payload = { status: select.value === 'reschedule' ? 'scheduled' : select.value };
    if (select.value === 'reschedule') {
        payload.scheduled_date = card.querySelector('.service-reschedule-date').value;
        payload.scheduled_time = card.querySelector('.service-reschedule-time').value;
        if (!payload.scheduled_date || !payload.scheduled_time) {
            showToast('Choose both the new date and time.');
            return;
        }
    }
    button.disabled = true;
    button.textContent = 'Saving...';
    try {
        const response = await fetch(`/appointments/${button.dataset.appointment}/participants/${button.dataset.participant}/services/${button.dataset.service}`, {
            method: 'PATCH',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Unable to update service status.');
        window.location.reload();
    } catch (error) {
        showToast(error.message || 'Unable to update service status.');
        button.disabled = false;
        button.textContent = 'Update';
    }
}

async function removeServiceLine(button) {
    button.disabled = true;
    button.textContent = 'Removing...';
    try {
        const response = await fetch(`/appointments/${button.dataset.appointment}/participants/${button.dataset.participant}/services/${button.dataset.service}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Unable to remove service.');
        window.location.reload();
    } catch (error) {
        showToast(error.message || 'Unable to remove service.');
        button.disabled = false;
        button.textContent = 'Update';
    }
}

function refreshAssignmentEditorStructure() {
    const id = document.getElementById('edit_appointment_id')?.value;
    const appointment = appointmentRecords[id];
    if (!appointment) return;
    const serviceOptions = Array.from(document.getElementById('edit_service_id').selectedOptions);
    const partySize = Math.max(1, Math.min(10, Number(document.getElementById('edit_party_size').value) || 1));
    const participants = Array.from({ length: partySize }, (_, index) => {
        const existing = appointment.participants?.[index];
        return {
            id: existing?.id,
            position: index + 1,
            name: index === 0 ? document.getElementById('edit_full_name').value : (existing?.name || `Client ${index + 1}`),
            service_items: serviceOptions.map(option => {
                const oldService = existing?.service_items?.find(service => String(service.id) === option.value);
                return oldService || { id: Number(option.value), participant_id: existing?.id, name: option.textContent.trim(), staff_ids: [] };
            }),
        };
    });
    renderServiceAssignmentEditor({ ...appointment, participants });
}

document.getElementById('edit_service_id')?.addEventListener('change', () => {
    updateEditServiceSummary();
    refreshAssignmentEditorStructure();
});
document.getElementById('edit_party_size')?.addEventListener('change', refreshAssignmentEditorStructure);

function closeEditAppointmentModal() {
    document.getElementById('editAppointmentModal')?.classList.add('hidden');
    setBodyLock(false);
}

let editSaveNextClientPosition = null;

async function saveEditAppointment({ button = null, loadingText = 'Saving...', errorMessage = 'Something went wrong while updating the appointment.' } = {}) {
    const form = document.getElementById('editAppointmentForm');
    const id = document.getElementById('edit_appointment_id').value;
    const submitButton = button || document.getElementById('editAppointmentSubmitBtn');
    const originalText = submitButton?.textContent || 'Save changes';
    const formData = new FormData(form);

    formData.delete('participants');
    const record = appointmentRecords[id];
    if (!formData.get('status') && record?.status) {
        formData.set('status', record.status);
    }
    const chosenServiceIds = Array.from(document.getElementById('edit_service_id').selectedOptions).map(option => option.value);
    const requestedPartySize = Math.max(1, Number(document.getElementById('edit_party_size').value) || 1);
    const originalServiceIds = (record.service_ids || [record.service_id]).map(String).sort();
    const structureUnchanged = requestedPartySize === record.participants?.length
        && [...chosenServiceIds].sort().join(',') === originalServiceIds.join(',');
    for (let index = 0; index < requestedPartySize; index++) {
        const existingParticipant = record.participants?.[index];
        const participantServiceIds = structureUnchanged && existingParticipant
            ? existingParticipant.service_items.map(service => String(service.id))
            : chosenServiceIds;
        const typedName = document.querySelector(`.participant-name-input[data-participant-position="${index + 1}"]`)?.value.trim();
        formData.append(`participants[${index}][name]`, typedName || (index === 0 ? document.getElementById('edit_full_name').value : (existingParticipant?.name || `Client ${index + 1}`)));
        participantServiceIds.forEach(serviceId => formData.append(`participants[${index}][service_ids][]`, serviceId));
    }

    if (document.getElementById('edit_service_id').disabled || (record.services_locked ?? false)) {
        formData.delete('service_ids[]');
        (appointmentRecords[id].service_ids || [appointmentRecords[id].service_id]).forEach(serviceId => formData.append('service_ids[]', serviceId));
    }

    if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = loadingText;
    }

    try {
        const response = await fetch(`/appointments/${id}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: (() => {
                formData.append('_method', 'PUT');
                return formData;
            })()
        });

        const data = await response.json();
        if (!data.success) {
            throw new Error(data.message || 'Failed to update appointment.');
        }

        if (editSaveNextClientPosition) {
            (record.participants || []).forEach((participant, index) => {
                const typedName = document.querySelector(`.participant-name-input[data-participant-position="${index + 1}"]`)?.value.trim();
                if (typedName) participant.name = typedName;
            });
            record.full_name = document.getElementById('edit_full_name').value;
            showToast('Saved. Moving to the next client.', 'success');
            renderServiceAssignmentEditor(record);
            focusGroupClient(editSaveNextClientPosition);
            editSaveNextClientPosition = null;
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = originalText;
            }
            return;
        }

        window.location.reload();
    } catch (error) {
        showToast(error.message || errorMessage);
        editSaveNextClientPosition = null;
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = originalText;
        }
    }
}

document.getElementById('editAppointmentForm')?.addEventListener('submit', async function (event) {
    event.preventDefault();
    await saveEditAppointment();
});

paymentForm?.addEventListener('submit', async (event) => {
    event.preventDefault();

    const button = document.getElementById('paymentSubmitBtn');
    const appointmentId = document.getElementById('payment_appointment_id').value;
    const receiptWindow = window.open('', '_blank');
    if (receiptWindow) {
        receiptWindow.document.write('<!doctype html><title>Opening receipt...</title><body style="font-family:Arial,sans-serif;padding:24px;color:#4d4037;">Opening receipt...</body>');
        receiptWindow.document.close();
    }
    button.disabled = true;
    button.textContent = 'Processing...';

    try {
        const response = await fetch(`/appointments/${appointmentId}/payment`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: new FormData(paymentForm)
        });

        const data = await response.json();
        if (!data.success) {
            throw new Error(data.message || 'Payment failed.');
        }

        if (receiptWindow) {
            receiptWindow.location.href = `/invoices/${data.invoice_id}/receipt`;
        } else {
            window.location.href = `/invoices/${data.invoice_id}/receipt`;
        }
        window.location.reload();
    } catch (error) {
        receiptWindow?.close();
        showToast(error.message || 'Something went wrong while processing the payment.');
        button.disabled = false;
        button.textContent = 'Confirm payment';
    }
});

document.querySelectorAll('.quick-status-btn').forEach(button => button.addEventListener('click', async () => {
    const original = button.textContent;
    button.disabled = true;
    button.textContent = 'Confirming...';
    try {
        const response = await fetch(`/appointments/${button.dataset.id}/status`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: button.dataset.status }),
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Unable to update appointment.');
        window.location.reload();
    } catch (error) {
        showToast(error.message || 'Unable to update appointment.');
        button.disabled = false;
        button.textContent = original;
    }
}));

function applyFilters() {
    const search = (document.getElementById('globalSearch')?.value || '').trim().toLowerCase();
    const status = document.getElementById('statusFilter')?.value || '';

    document.querySelectorAll('.filter-row').forEach((row) => {
        const matchesSearch = !search || row.dataset.search.includes(search);
        const matchesStatus = !status || row.dataset.status === status;
        row.style.display = matchesSearch && matchesStatus ? '' : 'none';
    });
}

document.getElementById('globalSearch')?.addEventListener('input', applyFilters);
document.getElementById('statusFilter')?.addEventListener('change', applyFilters);

document.getElementById('walkInForm')?.addEventListener('submit', async function (event) {
    event.preventDefault();

    if (selectedWalkInServices().length === 0) {
        showToast('Select at least one service for this walk-in.');
        walkInService?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    const button = document.getElementById('walkInSubmitBtn');
    button.disabled = true;
    button.textContent = 'Creating...';

    try {
        const response = await fetch('{{ route("appointments.walkin.store") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: new FormData(this)
        });

        const data = await response.json();
        if (!data.success) {
            throw new Error(data.message || 'Failed to create appointment.');
        }

        closeWalkIn();
        window.location.reload();
    } catch (error) {
        showToast(error.message || 'Something went wrong while creating the appointment.');
        button.disabled = false;
        button.textContent = 'Create appointment';
    }
});

const walkInSignatureCanvas = document.getElementById('walkInSignatureCanvas');
const walkInSignatureInput = document.getElementById('walkInConsentSignature');
const walkInSignatureCtx = walkInSignatureCanvas?.getContext('2d');
let walkInDrawing = false;
let walkInHasInk = false;

function resizeWalkInSignatureCanvas() {
    if (!walkInSignatureCanvas || !walkInSignatureCtx) return;
    const data = walkInHasInk ? walkInSignatureCanvas.toDataURL('image/png') : null;
    const rect = walkInSignatureCanvas.getBoundingClientRect();
    walkInSignatureCanvas.width = Math.max(rect.width, 320);
    walkInSignatureCanvas.height = 144;
    walkInSignatureCtx.lineWidth = 2;
    walkInSignatureCtx.lineCap = 'round';
    walkInSignatureCtx.strokeStyle = '#4d4037';

    if (data) {
        const img = new Image();
        img.onload = () => walkInSignatureCtx.drawImage(img, 0, 0, walkInSignatureCanvas.width, walkInSignatureCanvas.height);
        img.src = data;
    }
}

function walkInSignaturePoint(event) {
    const rect = walkInSignatureCanvas.getBoundingClientRect();
    const source = event.touches?.[0] ?? event;
    return {
        x: source.clientX - rect.left,
        y: source.clientY - rect.top,
    };
}

function startWalkInSignature(event) {
    if (!walkInSignatureCanvas || !walkInRequiresConsent()) return;
    event.preventDefault();
    walkInDrawing = true;
    const point = walkInSignaturePoint(event);
    walkInSignatureCtx.beginPath();
    walkInSignatureCtx.moveTo(point.x, point.y);
}

function drawWalkInSignature(event) {
    if (!walkInDrawing || !walkInSignatureCanvas) return;
    event.preventDefault();
    const point = walkInSignaturePoint(event);
    walkInSignatureCtx.lineTo(point.x, point.y);
    walkInSignatureCtx.stroke();
    walkInHasInk = true;
    walkInSignatureInput.value = walkInSignatureCanvas.toDataURL('image/png');
    document.getElementById('walkInConsentHint').textContent = 'Consent signed.';
}

function stopWalkInSignature() {
    walkInDrawing = false;
}

function clearWalkInSignature() {
    if (!walkInSignatureCanvas || !walkInSignatureCtx) return;
    walkInSignatureCtx.clearRect(0, 0, walkInSignatureCanvas.width, walkInSignatureCanvas.height);
    walkInHasInk = false;
    walkInSignatureInput.value = '';
}

document.getElementById('walkInService')?.addEventListener('change', () => {
    const packageOption = walkInServicePackage?.options[walkInServicePackage.selectedIndex];
    const selectedServiceIds = selectedWalkInServices().map(option => option.value);
    if (packageOption?.value && (selectedServiceIds.length !== 1 || packageOption.dataset.serviceId !== selectedServiceIds[0])) {
        walkInServicePackage.value = '';
    }
    toggleWalkInConsent();
});
walkInSignatureCanvas?.addEventListener('mousedown', startWalkInSignature);
walkInSignatureCanvas?.addEventListener('mousemove', drawWalkInSignature);
window.addEventListener('mouseup', stopWalkInSignature);
walkInSignatureCanvas?.addEventListener('touchstart', startWalkInSignature, { passive: false });
walkInSignatureCanvas?.addEventListener('touchmove', drawWalkInSignature, { passive: false });
window.addEventListener('touchend', stopWalkInSignature);
window.addEventListener('resize', resizeWalkInSignatureCanvas);

setTimeout(() => document.getElementById('pageToast')?.remove(), 4000);
</script>

@endsection
