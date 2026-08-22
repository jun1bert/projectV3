@extends('layouts.dashboard')

@section('header', 'Consent Form Preview')
@section('subheader', $form['name'])
<title><?= config('app.name') ?> | Consent Form Preview</title>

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

    .theme-button { background: var(--desert-rock); color: #fff; }
    .theme-button:hover { background: #927865; }

    .muted-button {
        border: 1px solid rgba(164, 141, 120, .25);
        color: var(--ink);
        background: rgba(250, 249, 246, .8);
    }

    [data-consent-form].hidden {
        display: block !important;
    }
</style>

<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h3 class="text-xl font-semibold text-[var(--ink)]">{{ $form['name'] }}</h3>
        <p class="mt-1 text-sm text-[var(--muted)]">Preview only. Nothing entered here is saved.</p>
    </div>
    <a href="{{ route('services.index') }}" class="muted-button inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold">Back to services</a>
</div>

<div class="grid gap-5 xl:grid-cols-[minmax(0,1.1fr)_minmax(320px,.9fr)]">
    <div class="theme-card rounded-2xl p-4 sm:p-5">
        @include($form['view'])

        <div class="mt-4 rounded-xl border border-[rgba(164,141,120,.18)] bg-white/80 p-4">
            <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Signature Area</p>
            <div class="mt-2 h-32 rounded-xl border border-dashed border-[rgba(164,141,120,.38)] bg-white"></div>
        </div>
    </div>

    <aside class="theme-card h-fit rounded-2xl p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Form Key</p>
        <p class="mt-1 rounded-xl bg-white/80 px-3 py-2 text-sm font-semibold text-[var(--ink)]">{{ $key }}</p>

        <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-[var(--muted)]">Consent Terms</p>
        <p class="mt-2 whitespace-pre-line rounded-xl bg-white/80 p-4 text-sm leading-7 text-[var(--ink)]">{{ $form['terms'] }}</p>
    </aside>
</div>
@endsection
