<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Martinis & Manicures</title>

    @include('layouts.partials.favicon')

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Allura&family=Cormorant+Garamond:wght@500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        @font-face {
            font-family: 'Priestacy';
            src: url('{{ asset('Priestacy.otf') }}') format('opentype');
            font-weight: 400;
            font-style: normal;
            font-display: swap;
        }

        :root {
            --desert-rock: #A48D78;
            --soft-sandstone: #BDA78E;
            --creamed-oat: #DED0BC;
            --porcelain-mist: #EEE8DE;
            --feather-white: #FAF9F6;
            --ink: #4d4037;
            --muted: #66584E;
        }

        body {
            font-family: 'Montserrat', Arial, sans-serif;
            font-weight: 600;
            isolation: isolate;
            background:
                linear-gradient(135deg, rgba(235,227,215,.99), rgba(207,190,169,.96)),
                radial-gradient(circle at 12% 8%, rgba(133,105,81,.28), transparent 30%),
                radial-gradient(circle at 88% 18%, rgba(178,153,127,.34), transparent 34%);
            color: var(--ink);
        }

        body::before {
            content: "";
            position: fixed;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            background:
                linear-gradient(120deg, transparent 0 18%, rgba(250,249,246,.34) 18% 34%, transparent 34% 100%),
                radial-gradient(circle at 50% 0%, rgba(250,249,246,.48), transparent 42%);
        }

        h1, h2, h3 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-weight: 600;
            letter-spacing: .035em;
        }

        .luxury-title {
            font-size: clamp(2.2rem, 5vw, 5rem);
            line-height: 1.05;
        }

        .glass {
            background: rgba(246,241,232,.90);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(164,141,120,0.22);
            box-shadow: 0 18px 48px rgba(77,64,55,.10);
        }

        .warm-panel {
            background:
                linear-gradient(135deg, rgba(246,241,232,.94), rgba(208,191,169,.78)),
                radial-gradient(circle at 100% 0%, rgba(126,96,72,.20), transparent 36%);
            border: 1px solid rgba(126,96,72,.34);
            box-shadow: 0 20px 56px rgba(77,64,55,.10);
        }

        .contact-panel {
            font-family: 'Montserrat', Arial, sans-serif;
            font-weight: 400;
        }

        .contact-panel h2 {
            font-family: 'Cormorant Garamond', Georgia, serif;
        }

        .cursive-accent { font-family: 'Priestacy', "Segoe Script", cursive; font-weight: 400; letter-spacing: .01em; }
        .hero-cursive-title {
            font-family: 'Allura', 'Priestacy', "Segoe Script", cursive;
            font-size: clamp(3rem, 7.2vw, 6.25rem);
            font-weight: 400;
            letter-spacing: .005em;
            line-height: 1.08;
            text-wrap: balance;
            text-shadow: 0 3px 2px rgba(24,18,14,.72), 0 12px 34px rgba(24,18,14,.68);
            -webkit-text-stroke: .25px rgba(255,255,255,.20);
        }
        .hero-cursive-tail { color: #f0d99e; }
        .service-luxe-card { position: relative; isolation: isolate; overflow: hidden; transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease; }
        .service-luxe-card::before { content: ""; position: absolute; inset: 0 0 auto; height: 4px; background: linear-gradient(90deg, #8f7545, #e2c781 48%, #9d7d3e); }
        .service-luxe-card::after { content: ""; position: absolute; z-index: -1; width: 9rem; height: 9rem; right: -4rem; bottom: -5rem; border-radius: 999px; background: radial-gradient(circle, rgba(212,175,92,.20), transparent 68%); }
        .service-luxe-card:hover { transform: translateY(-4px); border-color: rgba(164,141,120,.48); box-shadow: 0 24px 62px rgba(77,64,55,.15); }
        .service-gold-text { color: #765823; }
        .service-gold-link { color: #765823; text-decoration-color: rgba(118,88,35,.35); }
        .service-gold-link:hover { color: #4f3916; }
        .reveal-section { opacity: 0; transform: translateY(22px); transition: opacity .7s ease, transform .7s ease; }
        .reveal-section.is-visible { opacity: 1; transform: translateY(0); }

        @media (prefers-reduced-motion: reduce) {
            .reveal-section { opacity: 1; transform: none; transition: none; }
            .service-luxe-card { transition: none; }
        }

        .section-band {
            background: rgba(185,163,137,.30);
            border-block: 1px solid rgba(110,83,63,.22);
        }

        .booking-form-panel {
            background: linear-gradient(145deg, rgba(205,185,160,.98), rgba(226,211,191,.98));
            border: 1px solid rgba(85,61,45,.48);
            box-shadow: 0 26px 68px rgba(72,52,39,.24);
            backdrop-filter: blur(18px);
        }

        .booking-form-panel .form-field {
            background: rgba(255,253,249,.96);
            border-color: rgba(78,56,41,.54);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.8);
        }

        .booking-form-panel .form-field::placeholder { color: rgba(77,64,55,.62); }
        .booking-form-panel [class*="text-[var(--muted)]"] { color: #625349; }
        .booking-form-panel [class*="bg-white/"] { background-color: rgba(239,229,214,.82) !important; }
        .booking-form-panel [class*="border-[var(--soft-sandstone)]"] { border-color: rgba(91,66,49,.38) !important; }

        .hero-media {
            background-image:
                linear-gradient(90deg, rgba(44,36,31,.74), rgba(77,64,55,.32) 48%, rgba(244,241,234,.82)),
                var(--hero-image);
            background-size: cover;
            background-position: center 38%;
        }

        .hero-photo {
            border: 1px solid rgba(250,249,246,.42);
            box-shadow: 0 22px 60px rgba(44,36,31,.26);
            background: var(--creamed-oat);
        }

        .btn-gold {
            background: var(--desert-rock);
            color: var(--feather-white);
            font-weight: 700;
            letter-spacing: .06em;
        }

        .btn-gold:hover {
            background: #8f7663;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(18px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @keyframes modalIn {
            from { opacity: 0; transform: scale(.96) translateY(10px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }

        html { scroll-behavior: smooth; }

        .animate-fade-up { animation: fadeUp 0.7s ease both; }

        .hero-gold {
            color: var(--desert-rock);
            text-shadow: 0 10px 30px rgba(164,141,120,.16);
        }

        .form-field {
            min-width: 0;
            max-width: 100%;
            background: rgba(250,249,246,.92);
            border: 1px solid rgba(164,141,120,.28);
            color: var(--ink);
        }

        .form-field::placeholder { color: rgba(77,64,55,.48); }

        .form-field:focus {
            outline: 2px solid rgba(164,141,120,.36);
            border-color: var(--desert-rock);
        }

        input.form-field[type="date"],
        input.form-field[type="time"],
        select.form-field {
            color: var(--ink);
            color-scheme: light;
            min-height: 56px;
            -webkit-text-fill-color: var(--ink);
            appearance: auto;
            -webkit-appearance: auto;
        }

        input.form-field[type="date"]::-webkit-date-and-time-value,
        input.form-field[type="time"]::-webkit-date-and-time-value {
            color: var(--ink);
            text-align: left;
        }

        #field_date { touch-action: manipulation; cursor: pointer; }

        /* Field-level validation states */
        .form-field.field-error {
            border-color: #e05252;
            outline: 2px solid rgba(224,82,82,.22);
        }

        .field-hint {
            font-size: .72rem;
            font-weight: 600;
            margin-top: 4px;
            padding-left: 2px;
        }

        .field-hint.error  { color: #c0392b; }
        .field-hint.ok     { color: #5a7a5a; }

        .service-choice:has(input:checked) {
            border-color: var(--desert-rock);
            background: rgba(230,218,200,.52);
            box-shadow: 0 0 0 3px rgba(164,141,120,.14);
        }

        .booking-type-button[aria-pressed="true"] {
            background: var(--desert-rock);
            color: white;
            border-color: var(--desert-rock);
        }

        .booking-help-step {
            border: 1px solid rgba(164,141,120,.28);
            background: rgba(250,249,246,.56);
        }

        .booking-help-step[data-active="true"] {
            border-color: var(--desert-rock);
            background: rgba(250,249,246,.92);
            box-shadow: 0 10px 24px rgba(77,64,55,.12);
        }

        .booking-help-step span:first-child {
            background: rgba(164,141,120,.18);
            color: var(--desert-rock);
        }

        .booking-help-step[data-active="true"] span:first-child {
            background: var(--desert-rock);
            color: white;
        }

        .mobile-client-action {
            display: none;
        }

        .participant-desktop-actions {
            display: none;
        }

        .participant-tabs {
            scrollbar-width: thin;
        }

        .participant-tab[aria-current="true"] {
            border-color: var(--desert-rock);
            background: var(--desert-rock);
            color: white;
            box-shadow: 0 10px 24px rgba(77,64,55,.14);
        }

        .service-category-card[aria-pressed="true"] {
            border-color: var(--desert-rock);
            background: var(--desert-rock);
            color: white;
            box-shadow: 0 12px 28px rgba(77,64,55,.14);
        }

        @media (min-width: 640px) {
            .participant-desktop-actions[data-active="true"] {
                display: grid;
            }
        }

        @media (max-width: 639px) {
            #serviceFilterBar {
                top: .5rem;
            }

            #serviceChoiceGrid {
                max-height: 46vh;
            }

            .current-client-panel {
                position: sticky;
                top: 5.25rem;
                z-index: 18;
                box-shadow: 0 14px 32px rgba(77,64,55,.16);
            }

            .mobile-client-action {
                display: flex;
                position: sticky;
                bottom: .75rem;
                z-index: 35;
                align-items: center;
                justify-content: space-between;
                gap: .75rem;
                border: 1px solid rgba(164,141,120,.38);
                background: rgba(250,249,246,.96);
                box-shadow: 0 18px 42px rgba(77,64,55,.22);
                backdrop-filter: blur(16px);
            }

            .mobile-client-action.hidden {
                display: none;
            }

            .service-category-card {
                min-height: 76px;
            }
        }

        .gallery-card { cursor: zoom-in; }

        .modal-panel { animation: modalIn .22s ease both; }

        .site-logo {
            height: clamp(2.6rem, 8vw, 4rem);
            width: auto;
            max-width: min(12rem, 52vw);
            object-fit: contain;
        }

        .mini-stat {
            background: rgba(77,64,55,.64);
            border: 1px solid rgba(250,249,246,.22);
            color: var(--porcelain-mist);
            box-shadow: 0 14px 34px rgba(44,36,31,.22);
        }

        .establishment-thumb {
            background: var(--creamed-oat);
            border: 1px solid rgba(164,141,120,.22);
            box-shadow: 0 16px 42px rgba(77,64,55,.10);
        }

        .map-frame {
            filter: saturate(.82) sepia(.08);
        }

        @media (max-width: 640px) {
            h1, h2, h3 { letter-spacing: .045em; }
            .site-logo { max-width: 9rem; }
        }
    </style>
</head>

<body id="top" class="relative overflow-x-hidden">

{{-- Header --}}
<header class="fixed top-0 z-50 w-full border-b border-[var(--desert-rock)]/25 bg-[var(--porcelain-mist)]/92 shadow-[0_8px_30px_rgba(77,64,55,.08)] backdrop-blur-xl">
    <div class="max-w-7xl mx-auto flex items-center justify-between gap-3 px-4 sm:px-6 lg:px-10 py-3">
        <a href="#top" class="flex min-w-0 items-center justify-center sm:justify-start" aria-label="Martinis and Manicures home">
            <img src="{{ asset('images/martinis-logo.png') }}"
                 alt="Martinis and Manicures"
                 class="site-logo">
        </a>

        <nav class="flex items-center justify-end gap-3 sm:gap-6 text-[11px] sm:text-sm">
            <a href="#services" class="hidden whitespace-nowrap text-[var(--ink)] transition hover:text-[var(--desert-rock)] sm:inline">Services</a>
            <a href="#gallery"  class="hidden whitespace-nowrap text-[var(--ink)] transition hover:text-[var(--desert-rock)] sm:inline">Gallery</a>
            <a href="#location" class="hidden whitespace-nowrap text-[var(--ink)] transition hover:text-[var(--desert-rock)] sm:inline">Location</a>
            <a href="#book"
               class="shrink-0 whitespace-nowrap rounded-full bg-[var(--desert-rock)] px-3.5 py-2 font-bold text-white shadow-md shadow-[#4d4037]/10 transition hover:bg-[#806752] sm:px-5">
                Book Appointment
            </a>
        </nav>
    </div>
</header>

{{-- Hero --}}
@php
    $heroImage = asset('images/image11.jpeg');
@endphp
<section class="hero-media relative min-h-[92vh] px-4 pt-28 sm:pt-32"
         style="--hero-image: url('{{ $heroImage }}');">
    <div class="mx-auto grid min-h-[calc(92vh-7rem)] max-w-7xl items-center gap-10 lg:grid-cols-[1fr_420px]">
        <div class="max-w-2xl py-16 text-[var(--feather-white)] sm:py-24">
            <p class="text-[10px] sm:text-xs tracking-[0.28em] uppercase text-[var(--porcelain-mist)]">
                Martinis and Manicures
            </p>
            <h1 class="hero-cursive-title mt-5 text-[var(--feather-white)]">
                <span class="block">Beauty is a Ritual,</span>
                <span class="hero-cursive-tail mt-1 block">Not a Routine</span>
            </h1>
            <p class="mt-6 max-w-xl text-sm leading-7 text-[var(--porcelain-mist)] sm:text-base">
                A refined escape for beauty and self-care, From flawless nails to rejuvenating treatments, we pamper you from head to toe.
            </p>

            {{-- DOT Accreditation Badge --}}
            <div class="mt-7 inline-flex max-w-full items-center gap-3 rounded-2xl border border-[var(--feather-white)]/25 bg-[var(--feather-white)]/12 px-4 py-3 backdrop-blur">
                <img src="{{ asset('images/dot2.png') }}"
                     alt="Department of Tourism Accredited"
                     class="h-14 w-auto shrink-0 object-contain sm:h-16">
                <p class="text-xs sm:text-sm leading-5 text-[var(--porcelain-mist)]">
                    DOT Accredited<br>
                    <span class="font-semibold text-[var(--feather-white)]">Tourism-Compliant Establishment</span>
                </p>
            </div>

            <div class="mt-8 grid max-w-xl grid-cols-3 gap-2 text-center text-[10px] text-[var(--porcelain-mist)] sm:gap-3 sm:text-xs">
                <div class="mini-stat rounded-2xl px-3 py-4 backdrop-blur">
                    <strong class="block text-lg text-[var(--feather-white)]">{{ $services->count() }}</strong>
                    Services
                </div>
                <div class="mini-stat rounded-2xl px-3 py-4 backdrop-blur">
                    <strong class="block text-lg text-[var(--feather-white)]">10</strong>
                    Daily slots
                </div>
                <div class="mini-stat rounded-2xl px-3 py-4 backdrop-blur">
                    <strong class="block text-xs text-[var(--feather-white)] sm:text-sm">Online + Walk-in</strong>
                    Booking
                </div>
            </div>
        </div>

        <div class="relative hidden min-h-[560px] lg:block">
            <img src="{{ asset('images/3.jpg') }}" alt="Manicure station at Martinis and Manicures"
                 class="hero-photo absolute right-0 top-4 h-[420px] w-72 rounded-2xl object-cover">
            <img src="{{ asset('images/image14.jpeg') }}" alt="Body care treatment room at Martinis and Manicures"
                 class="hero-photo absolute left-0 top-36 h-80 w-56 rounded-2xl object-cover">
            <img src="{{ asset('images/4.jpg') }}" alt="Comfortable pedicure lounge at Martinis and Manicures"
                 class="hero-photo absolute bottom-0 right-16 h-56 w-48 rounded-2xl object-cover">
        </div>
    </div>
</section>

{{-- Establishment preview --}}
<section class="px-4 py-8 sm:px-6 sm:py-10">
    <div class="mx-auto grid max-w-7xl grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach([
            ['src' => asset('images/image1.jpeg'), 'alt' => 'Main salon and manicure area'],
            ['src' => asset('images/image9.jpeg'), 'alt' => 'Martinis and Manicures reception and refreshment bar'],
            ['src' => asset('images/image12.jpeg'), 'alt' => 'Pedicure lounge with reclining chairs'],
            ['src' => asset('images/image6.jpeg'), 'alt' => 'Private body care treatment room'],
            ['src' => asset('images/image10.jpeg'), 'alt' => 'Private treatment corridor at Martinis and Manicures'],
        ] as $photo)
            <img src="{{ $photo['src'] }}"
                 alt="{{ $photo['alt'] }}"
                 loading="lazy"
                 class="establishment-thumb h-40 w-full rounded-2xl object-cover sm:h-52 lg:h-56 {{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }}">
        @endforeach
    </div>
</section>

{{-- Services --}}
<section id="services" class="section-band scroll-mt-20 px-4 py-16 sm:px-6 sm:py-20">
    <div class="mb-10 text-center sm:mb-12">
        <h2 class="text-3xl font-light">Explore <span class="cursive-accent text-4xl text-[var(--desert-rock)] sm:text-5xl">Our Services</span></h2>
        <p class="text-[var(--muted)] mt-3 text-sm">Choose a category to find the treatment that fits your visit.</p>
    </div>

    @php
        $servicesByCategory = $services->groupBy('category');
    @endphp

    @if($servicesByCategory->isNotEmpty())
        <div class="mx-auto max-w-7xl">
            <div class="flex gap-2 overflow-x-auto pb-3" role="tablist" aria-label="Service categories">
                @foreach($servicesByCategory as $category => $categoryServices)
                    <button type="button"
                            class="service-category-tab shrink-0 rounded-full border px-4 py-2.5 text-sm font-semibold transition {{ $loop->first ? 'border-[var(--desert-rock)] bg-[var(--desert-rock)] text-white' : 'service-gold-text border-[var(--soft-sandstone)] bg-[var(--feather-white)] hover:bg-[var(--creamed-oat)]' }}"
                            role="tab"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                            aria-controls="service-category-{{ $loop->index }}"
                            data-category-target="service-category-{{ $loop->index }}">
                        {{ $category }}
                        <span class="ml-1 opacity-70">{{ $categoryServices->count() }}</span>
                    </button>
                @endforeach
            </div>

            @foreach($servicesByCategory as $category => $categoryServices)
                <section id="service-category-{{ $loop->index }}"
                         class="service-category-panel mt-8 {{ $loop->first ? '' : 'hidden' }}"
                         role="tabpanel">
                    <div class="mb-5 flex items-end justify-between gap-4">
                        <div>
                            <h3 class="text-2xl text-[var(--ink)]">{{ $category }}</h3>
                            <p class="mt-1 text-sm text-[var(--muted)]">{{ $categoryServices->count() }} service{{ $categoryServices->count() === 1 ? '' : 's' }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                        @foreach($categoryServices as $service)
                            <article class="service-luxe-card warm-panel flex min-h-[210px] flex-col rounded-2xl p-6 pt-7">
                                <div class="flex items-start justify-between gap-4">
                                    <h4 class="service-gold-text text-xl">{{ $service->name }}</h4>
                                    @if($service->requires_consent)
                                        <span class="shrink-0 rounded-full bg-[rgba(164,141,120,.14)] px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-[var(--desert-rock)]">Consent</span>
                                    @endif
                                </div>
                                <div class="mt-2 flex items-center gap-2 text-sm">
                                    <span class="text-[var(--muted)]">{{ $service->duration ? $service->duration.' mins' : 'No fixed duration' }}</span>
                                    @if($service->session_count > 1)
                                        <span class="text-[var(--soft-sandstone)]">&bull;</span>
                                        <span class="font-semibold text-violet-700">{{ $service->session_count }} sessions</span>
                                    @endif
                                </div>
                                @if($service->description)
                                    <p class="mt-3 text-sm leading-relaxed text-[var(--muted)]">{{ $service->description }}</p>
                                @endif
                                <a href="#book"
                                   data-book-service="{{ $service->id }}"
                                   data-book-category="{{ $service->category }}"
                                   class="service-gold-link mt-auto pt-5 text-sm font-bold underline decoration-1 underline-offset-4">
                                    Book this service
                                </a>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @else
        <div class="mx-auto max-w-7xl py-10 text-center text-sm text-[var(--muted)]">No services available yet.</div>
    @endif
</section>

{{-- Gallery --}}
<section id="gallery" class="scroll-mt-20 px-4 py-16 sm:px-6 sm:py-20">
    <div class="mb-10 text-center sm:mb-12">
        <h2 class="cursive-accent text-4xl font-light text-[var(--desert-rock)] sm:text-5xl">Our Space</h2>
        <p class="text-[var(--muted)] mt-3 text-sm">A sanctuary of calm and beauty</p>
    </div>

    @if($galleryImages->isEmpty())
        <div class="text-center py-10 text-[var(--muted)] text-sm">No gallery images yet.</div>
    @else
        @php
            $visibleGalleryCount = 6;
        @endphp
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-5 lg:grid-cols-3">
            @foreach($galleryImages as $image)
                @php
                    $galleryUrl = $image->url;
                    $isHiddenGalleryItem = $loop->index >= $visibleGalleryCount;
                @endphp
                <button type="button"
                    class="gallery-card relative overflow-hidden rounded-2xl bg-[var(--creamed-oat)] group animate-fade-up w-full text-left shadow-xl shadow-[#4d4037]/10
                           {{ $loop->first ? 'lg:col-span-2 lg:row-span-2' : '' }} {{ $isHiddenGalleryItem ? 'hidden' : '' }}"
                    @if($image->exists_on_disk) onclick="openGalleryModal(this)" @endif
                    data-gallery-src="{{ $galleryUrl }}"
                    data-gallery-title="{{ $image->title ?? 'Gallery image' }}"
                    data-gallery-caption="{{ $image->caption ?? '' }}"
                    @if($isHiddenGalleryItem) data-gallery-extra="1" @endif>

                    <div class="absolute inset-0 bg-[var(--soft-sandstone)]/35 animate-pulse"></div>

                    @if($image->exists_on_disk)
                        <img src="{{ $galleryUrl }}"
                             alt="{{ $image->title ?? 'Gallery image' }}"
                             loading="lazy"
                             onload="this.previousElementSibling.style.display='none'; this.classList.remove('opacity-0')"
                             class="relative z-10 w-full object-cover opacity-0
                                    transition-all duration-700 ease-out
                                    group-hover:scale-105 group-hover:brightness-90
                                    {{ $loop->first ? 'h-[420px] sm:h-[520px] lg:h-[650px]' : 'h-[260px] sm:h-[310px]' }}">
                    @else
                        <div class="relative z-10 grid w-full place-items-center bg-[var(--creamed-oat)] p-6 text-center {{ $loop->first ? 'h-[420px] sm:h-[520px] lg:h-[650px]' : 'h-[260px] sm:h-[310px]' }}">
                            <div>
                                <p class="text-sm font-bold text-[var(--ink)]">Gallery image missing</p>
                                <p class="mt-2 break-all text-xs leading-5 text-[var(--muted)]">{{ $image->path }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="absolute inset-0 z-10 bg-gradient-to-t from-[#4d4037]/75 via-[#4d4037]/8 to-transparent
                                opacity-0 group-hover:opacity-100 transition duration-300"></div>

                    @if($image->caption || $image->title)
                        <div class="absolute bottom-0 left-0 right-0 z-20 p-6
                                    translate-y-6 opacity-0
                                    group-hover:translate-y-0 group-hover:opacity-100
                                    transition-all duration-300">
                            @if($image->title)
                                <h3 class="text-[var(--feather-white)] text-xl font-medium">{{ $image->title }}</h3>
                            @endif
                            @if($image->caption)
                                <p class="text-[var(--porcelain-mist)] text-sm mt-2">{{ $image->caption }}</p>
                            @endif
                        </div>
                    @endif
                </button>
            @endforeach
        </div>

        @if($galleryImages->count() > $visibleGalleryCount)
            <div class="mt-8 text-center">
                <button type="button"
                    id="galleryToggle"
                    data-expanded="false"
                    class="rounded-full border border-[var(--desert-rock)]/30 bg-[var(--feather-white)] px-5 py-2.5 text-sm font-semibold text-[var(--ink)] transition hover:bg-[var(--creamed-oat)]">
                    Show all gallery
                </button>
            </div>
        @endif
    @endif
</section>

{{-- Contact & Location --}}
<section id="location" class="scroll-mt-20 px-4 py-16 sm:px-6 sm:py-20">
    <div class="mx-auto grid max-w-7xl gap-6 lg:grid-cols-[0.8fr_1.2fr] lg:items-stretch">

        {{-- Contact Information --}}
        <div class="contact-panel warm-panel rounded-2xl p-6 sm:p-8">
            <p class="text-xs font-semibold uppercase tracking-[.22em] text-[var(--desert-rock)]">
                Visit Us
            </p>

            <h2 class="mt-4 text-3xl font-medium tracking-tight">
                Contact &amp; Location
            </h2>

            <p class="mt-4 text-base leading-7 text-[var(--muted)]">
                Visit Martinis & Manicures on the
                <strong class="font-medium text-[var(--ink)]">2nd Floor of Alvarez Building</strong>,
                directly above <strong class="font-medium text-[var(--ink)]">FICOBank</strong> in
                Solano, Nueva Vizcaya.
            </p>

            <div class="mt-6 space-y-4">

                <div class="rounded-2xl bg-[var(--feather-white)]/70 p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-[var(--muted)]">
                        Contact Number
                    </p>

                    <a href="tel:+639190943803"
                       class="mt-1 block text-xl font-medium tracking-wide text-[var(--ink)] transition-colors hover:text-[var(--desert-rock)] sm:text-2xl">
                        0919 094 3803
                    </a>
                </div>

                <div class="rounded-2xl bg-[var(--feather-white)]/70 p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-[var(--muted)]">
                        Address
                    </p>

                    <div class="mt-3 flex items-start gap-3 text-[var(--ink)]">
                        <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-full bg-[var(--creamed-oat)]/70 text-[var(--desert-rock)]" aria-hidden="true">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s6-5.1 6-11a6 6 0 1 0-12 0c0 5.9 6 11 6 11Z" />
                                <circle cx="12" cy="10" r="2" />
                            </svg>
                        </span>
                        <address class="text-base not-italic leading-7">
                            <span class="font-medium">2nd Floor, Alvarez Building</span><br>
                            <span class="text-[var(--muted)]">Above FICOBank</span><br>
                            Corner Burgos &amp; Luna Street<br>
                            Brgy. Quirino, Solano, Nueva Vizcaya 3709
                        </address>
                    </div>

                    <div class="mt-4 rounded-xl border border-[var(--desert-rock)]/20 bg-[var(--creamed-oat)]/35 px-4 py-3">
                        <p class="text-sm leading-6 text-[var(--muted)]">
                            <span class="font-medium text-[var(--ink)]">Parking available</span> at the front of the building. Please inform our staff if you need assistance.
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl border border-[var(--desert-rock)]/25 bg-[var(--creamed-oat)]/75 p-4 sm:p-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-[var(--muted)]">Opening Hours</p>
                    <div class="mt-3 grid gap-1 border-b border-[var(--desert-rock)]/15 pb-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:gap-4">
                        <span class="text-sm font-semibold text-[var(--ink)]">Monday - Saturday</span>
                        <strong class="service-gold-text whitespace-nowrap text-base sm:text-lg">9:00 AM &ndash; 9:00 PM</strong>
                    </div>
                    <div class="mt-3 grid gap-1 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:gap-4">
                        <span class="text-sm font-semibold text-[var(--ink)]">Sunday</span>
                        <strong class="service-gold-text whitespace-nowrap text-base sm:text-lg">9:00 AM &ndash; 10:00 PM</strong>
                    </div>
                </div>
            </div>

            <div class="mt-6 grid gap-3 sm:grid-cols-2">

                <a href="tel:+639190943803"
                   class="btn-gold rounded-xl px-4 py-3 text-center">
                    Call Now
                </a>

                <a href="https://www.google.com/maps/dir/?api=1&destination=16.514140308362894,121.18155211569338&travelmode=driving"
                   target="_blank"
                   rel="noopener"
                   class="rounded-xl border border-[var(--desert-rock)]/35 bg-[var(--feather-white)]/70 px-4 py-3 text-center font-semibold text-[var(--ink)] transition hover:bg-[var(--creamed-oat)]">
                    Get Directions
                </a>

            </div>
        </div>

        {{-- Storefront Photo --}}
        <div class="warm-panel overflow-hidden rounded-2xl p-3">

            <img
                src="{{ asset('images/location3.jpg') }}"
                alt="Martinis & Manicures storefront"
                class="h-[360px] w-full rounded-xl object-cover sm:h-[440px] lg:h-full">

            <div class="mt-4 rounded-xl bg-[var(--creamed-oat)] p-4">

                <h3 class="font-semibold text-[var(--ink)]">
                    Landmark
                </h3>

                <p class="mt-2 text-sm leading-6 text-[var(--muted)]">
                    We are located on the
                    <strong>2nd Floor of Alvarez Building</strong>,
                    directly above
                    <strong>FICOBank</strong>.
                    Look for the FICOBank branch along Burgos Street and head upstairs to reach Martinis & Manicures.
                </p>

            </div>

        </div>

    </div>
</section>

{{-- Booking --}}
<section id="book" class="section-band scroll-mt-20 px-4 py-16 pb-20 sm:px-6 sm:py-20 sm:pb-24">
    <div id="bookingLayout" class="mx-auto grid min-w-0 gap-6 lg:items-start {{ session('success') ? 'max-w-3xl lg:grid-cols-1' : 'max-w-6xl lg:grid-cols-[0.8fr_1.2fr]' }}">
        <aside id="reservationInstructions" class="warm-panel min-w-0 rounded-2xl p-5 sm:p-8 {{ session('success') ? 'hidden' : '' }}">
            <p class="text-xs font-bold uppercase tracking-[.22em] text-[var(--desert-rock)]">Reservations</p>
            <h2 class="mt-4 text-3xl">Book in a Few Easy Steps</h2>
            <p class="mt-4 text-sm leading-7 text-[var(--muted)]">
                Start with who is coming, choose services, pick a schedule, then review before sending. Reception will confirm your appointment.
            </p>
            <div class="mt-6 space-y-3 text-sm text-[var(--muted)]">
                <p class="booking-help-step rounded-xl p-3" data-guide-step="1"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold">1</span><strong class="text-[var(--ink)]">Clients &amp; services</strong><br><span class="ml-8 block text-xs">Choose who is coming and tap services to add them.</span></p>
                <p class="booking-help-step rounded-xl p-3" data-guide-step="2"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold">2</span><strong class="text-[var(--ink)]">Schedule</strong><br><span class="ml-8 block text-xs">Select your preferred date and time.</span></p>
                <p class="booking-help-step rounded-xl p-3" data-guide-step="3"><span class="mr-2 inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold">3</span><strong class="text-[var(--ink)]">Review and send</strong><br><span class="ml-8 block text-xs">Check details before submitting.</span></p>
            </div>
            <p class="mt-5 rounded-xl bg-[var(--feather-white)]/70 p-3 text-xs leading-6 text-[var(--muted)]">Some services need consent. We will help you review and sign it at the store before treatment.</p>
        </aside>

        <div class="booking-form-panel min-w-0 overflow-hidden rounded-2xl p-4 sm:p-8">

        <h2 id="bookingFormHeading" class="mb-2 text-center text-2xl {{ session('success') ? 'hidden' : '' }}">Book an Appointment</h2>
        <p id="bookingFormIntro" class="mb-8 text-center text-sm text-[var(--muted)] {{ session('success') ? 'hidden' : '' }}">We will guide you one step at a time.</p>

        {{-- Flash messages --}}
        @if(session('success'))
            <div id="bookingSuccess" class="rounded-2xl border border-emerald-300 bg-emerald-50 p-6 text-center shadow-lg sm:p-10">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-600 text-2xl font-bold text-white">✓</div>
                <p class="mt-5 text-xs font-bold uppercase tracking-[.2em] text-emerald-700">Request received</p>
                <h2 class="mt-2 text-3xl text-[var(--ink)]">Thank you for booking</h2>
                <p class="mx-auto mt-4 max-w-lg text-sm leading-7 text-[var(--muted)]">{{ session('success') }} Your request is pending until reception confirms the schedule.</p>
                <div class="mx-auto mt-6 grid max-w-lg gap-3 text-left text-sm sm:grid-cols-3">
                    <div class="rounded-xl bg-white p-3"><strong class="block text-[var(--ink)]">1. Review</strong><span class="mt-1 block text-xs text-[var(--muted)]">Reception checks availability.</span></div>
                    <div class="rounded-xl bg-white p-3"><strong class="block text-[var(--ink)]">2. Confirm</strong><span class="mt-1 block text-xs text-[var(--muted)]">Your booking is confirmed.</span></div>
                    <div class="rounded-xl bg-white p-3"><strong class="block text-[var(--ink)]">3. Visit</strong><span class="mt-1 block text-xs text-[var(--muted)]">Arrive at your scheduled time.</span></div>
                </div>
                <div class="mt-7 flex flex-col justify-center gap-2 sm:flex-row"><a href="#top" class="rounded-xl border border-emerald-300 bg-white px-5 py-3 text-sm font-semibold text-emerald-800">Back to home</a><a href="{{ route('welcome', ['new_booking' => 1]) }}#book" class="rounded-xl bg-[var(--desert-rock)] px-5 py-3 text-sm font-semibold text-white">Book another appointment</a></div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-red-500/20 text-red-700 text-sm">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>&bull; {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="bookingForm" method="POST" action="{{ route('appointments.store') }}" class="min-w-0 space-y-5 {{ session('success') ? 'hidden' : '' }}" autocomplete="off" novalidate>
            @csrf

            <div class="mb-6">
                <div class="flex items-center justify-between text-[11px] font-semibold text-[var(--muted)]"><span>Clients &amp; services</span><span>Schedule</span><span>Review</span></div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-[var(--creamed-oat)]"><div id="bookingStepProgress" class="h-full w-1/3 rounded-full bg-[var(--desert-rock)] transition-all duration-300"></div></div>
                <p id="bookingStepTitle" class="mt-4 text-center text-sm font-semibold text-[var(--ink)]">Step 1 of 3 — Choose services</p>
            </div>

            <div data-booking-step="3" class="hidden space-y-5">

            <div class="grid gap-4 sm:grid-cols-2">
                {{-- Contact --}}
                <div>
                    <input type="text" id="field_contact" name="contact_number"
                           placeholder="Contact Number (e.g. 09171234567)"
                           value="{{ old('contact_number') }}"
                           class="form-field w-full p-4 rounded-xl"
                           inputmode="tel" autocomplete="tel">
                    <p id="hint_contact" class="field-hint hidden"></p>
                </div>
            </div>

            {{-- Email --}}
            <div class="min-w-0">
                <input type="email" id="field_email" name="email"
                       placeholder="Email Address (optional)"
                       value="{{ old('email') }}"
                       class="form-field w-full p-4 rounded-xl"
                       autocomplete="email">
                <p id="hint_email" class="field-hint hidden"></p>
            </div>
            </div>

            {{-- Service --}}
            @php
                $oldParticipants = collect(old('participants', []));
                $oldServiceIds = $oldParticipants->isNotEmpty()
                    ? $oldParticipants->pluck('service_ids')->flatten()->map(fn ($id) => (int) $id)
                    : collect(old('service_ids', old('service_id') ? [old('service_id')] : []))->map(fn ($id) => (int) $id);
                $firstServiceIds = collect($oldParticipants->first()['service_ids'] ?? $oldServiceIds)->map(fn ($id) => (int) $id);
                $oldService = $services->firstWhere('id', $oldServiceIds->first());
                $bookingServiceCatalog = $services->map(fn ($service) => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'category' => $service->category,
                    'price' => (float) $service->price,
                    'session_count' => (int) $service->session_count,
                ])->values();
            @endphp
            <div data-booking-step="1" class="flex flex-col gap-5">
            <div class="order-2 rounded-2xl border border-[var(--soft-sandstone)]/45 bg-white/45 p-4">
                <label for="field_name" class="mb-2 block text-sm font-semibold text-[var(--ink)]">Your name</label>
                <input type="text" id="field_name" name="full_name"
                       placeholder="Full Name"
                       value="{{ old('full_name') }}"
                       class="form-field w-full p-4 rounded-xl"
                       autocomplete="name">
                <p id="hint_name" class="field-hint hidden"></p>
                <p class="mt-2 text-xs text-[var(--muted)]">For group bookings, this person will be the main contact.</p>
            </div>
            <div class="order-3 min-w-0">
                <div id="serviceFilterBar" class="sticky top-20 z-20 mb-4 rounded-2xl border border-[var(--soft-sandstone)]/45 bg-[rgba(246,241,232,.96)] p-3 shadow-lg shadow-[#4d4037]/10 backdrop-blur">
                <label for="serviceSearch" class="mb-2 block text-sm font-semibold text-[var(--ink)]">2. Choose service</label>
                <div class="relative mb-3">
                    <input id="serviceSearch" type="search" class="form-field w-full rounded-xl py-3 pl-4 pr-10" placeholder="Search by service or category" autocomplete="off">
                    <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[var(--muted)]" aria-hidden="true">⌕</span>
                </div>
                <input id="field_service_category" type="hidden" value="all">
                <div id="serviceCategoryFilters" class="hidden max-h-56 gap-2 overflow-y-auto pb-1 lg:grid lg:max-h-none lg:grid-cols-3">
                    <button type="button" data-service-filter="all" aria-pressed="true" class="service-filter service-category-card rounded-xl border border-[var(--desert-rock)] bg-[var(--desert-rock)] px-4 py-3 text-left text-sm font-semibold text-white">
                        <span class="block">All services</span>
                        <span class="mt-1 block text-xs font-medium opacity-80">{{ $services->count() }} options</span>
                    </button>
                    @foreach($services->groupBy('category') as $category => $categoryServices)
                        <button type="button" data-service-filter="{{ $category }}" aria-pressed="false" class="service-filter service-category-card rounded-xl border border-[var(--soft-sandstone)] bg-white/70 px-4 py-3 text-left text-sm font-semibold text-[var(--ink)]">
                            <span class="block">{{ $category }}</span>
                            <span class="mt-1 block text-xs font-medium opacity-70">{{ $categoryServices->count() }} service{{ $categoryServices->count() === 1 ? '' : 's' }}</span>
                        </button>
                    @endforeach
                </div>
                <p id="currentServiceCategoryLabel" class="mt-2 hidden text-xs font-semibold text-[var(--desert-rock)] lg:block">Showing: All services</p>
                </div>
                <select id="field_service" name="service_ids[]" multiple class="hidden" aria-hidden="true">
                    @foreach($services as $service)
                        <option value="{{ $service->id }}"
                                data-category="{{ $service->category }}"
                                data-requires-consent="{{ $service->requires_consent ? '1' : '0' }}"
                                data-price="{{ $service->price }}"
                                data-session-count="{{ $service->session_count }}"
                                {{ $oldServiceIds->contains($service->id) ? 'selected' : '' }}>
                            {{ $service->name }} — PHP {{ number_format($service->price, 2) }}
                        </option>
                    @endforeach
                </select>
                <p id="serviceCatalogPrompt" class="hidden rounded-xl border border-dashed border-[var(--soft-sandstone)] bg-white/40 px-4 py-5 text-center text-sm text-[var(--muted)]">Choose <strong class="text-[var(--ink)]">All services</strong> or a category above to view available services.</p>
                <div id="serviceCatalogContent">
                <p class="mb-2 text-sm font-semibold text-[var(--ink)]">Tap any service card to add it. Tap again to remove it.</p>
                <div class="rounded-2xl border border-[var(--soft-sandstone)]/45 bg-white/35 p-3 sm:p-4">
                    <div class="current-client-panel mb-3 rounded-xl border border-[var(--soft-sandstone)]/45 bg-white/90 p-3 backdrop-blur">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <strong id="currentParticipantTitle" class="text-sm text-[var(--ink)]">Client 1 of 1</strong>
                                <p id="currentParticipantBadge" class="mt-1 text-xs text-[var(--muted)]">Primary client</p>
                            </div>
                        </div>
                        <div id="participantTabs" class="participant-tabs mt-3 hidden gap-2 overflow-x-auto pb-1"></div>
                    </div>
                    <div id="currentParticipantNameField" class="mb-3 hidden">
                        <label for="currentParticipantName" class="mb-1 block text-xs font-semibold text-[var(--muted)]">Client name</label>
                        <input id="currentParticipantName" class="form-field w-full rounded-xl p-3" placeholder="Enter this client's name">
                    </div>
                <div id="currentClientCart" class="mb-4 rounded-xl border border-[var(--desert-rock)]/25 bg-[var(--creamed-oat)]/55 p-3">
                    <div class="flex items-center justify-between gap-3">
                        <strong class="text-sm text-[var(--ink)]">Your selections</strong>
                        <span id="currentClientCartTotal" class="text-xs font-bold text-[var(--desert-rock)]">PHP 0.00</span>
                    </div>
                    <p id="currentClientCartEmpty" class="mt-2 text-xs text-[var(--muted)]">Your cart is empty. Tap a service below to add it.</p>
                    <div id="currentClientCartItems" class="mt-2 space-y-2"></div>
                    <button id="applyServicesToAll" type="button" class="mt-3 hidden w-full rounded-xl border border-[var(--desert-rock)]/35 bg-white/80 px-3 py-2 text-xs font-semibold text-[var(--ink)]">
                        Apply these services to all clients
                    </button>
                </div>
                <div id="serviceChoiceGrid" class="grid max-h-80 gap-3 overflow-y-auto pr-1 sm:grid-cols-2">
                    @foreach($services as $service)
                    <label class="service-choice min-w-0 cursor-pointer overflow-hidden rounded-xl border border-[var(--soft-sandstone)]/55 bg-white/65 p-3 transition hover:border-[var(--desert-rock)] hover:bg-white sm:p-4" data-service-category="{{ $service->category }}" data-service-name="{{ Str::lower($service->name.' '.$service->category) }}">
                        <input type="checkbox" value="{{ $service->id }}" data-price="{{ $service->price }}" data-session-count="{{ $service->session_count }}" class="service-choice-input sr-only">
                        <span class="flex items-start justify-between gap-3">
                            <span class="min-w-0"><span class="block break-words text-sm font-semibold text-[var(--ink)]">{{ $service->name }}</span><span class="mt-1 block text-xs text-[var(--muted)]">{{ $service->category }}{{ $service->session_count > 1 ? ' · '.$service->session_count.' sessions · Solo only' : '' }}</span></span>
                            <span class="shrink-0 text-right"><span class="block text-xs font-bold text-[var(--desert-rock)] sm:text-sm">PHP {{ number_format($service->price, 2) }}</span><span class="mt-2 inline-block rounded-full bg-[var(--desert-rock)] px-2 py-1 text-[10px] font-bold text-white">+ Add</span></span>
                        </span>
                    </label>
                    @endforeach
                </div>
                <p id="serviceCatalogEmpty" class="hidden py-6 text-center text-sm text-[var(--muted)]">No available services match your search.</p>
                </div>
                </div>
                <p id="hint_participant" class="field-hint hidden"></p>
                <div id="participantDesktopActions" data-active="false" class="participant-desktop-actions mt-3 gap-2 sm:grid-cols-2">
                    <button id="saveAndAddParticipant" type="button" class="hidden rounded-xl border border-[var(--desert-rock)]/35 bg-white px-4 py-3 text-sm font-semibold text-[var(--ink)]">Save &amp; next client</button>
                </div>
                <div id="mobileClientAction" class="mobile-client-action hidden rounded-2xl p-3 sm:hidden">
                    <div class="min-w-0">
                        <p id="mobileClientActionTitle" class="truncate text-xs font-bold uppercase tracking-wide text-[var(--desert-rock)]">Client 1</p>
                        <p id="mobileClientActionMeta" class="truncate text-xs text-[var(--muted)]">Choose service</p>
                    </div>
                    <button id="mobileClientActionButton" type="button" class="btn-gold shrink-0 rounded-xl px-4 py-3 text-xs font-semibold">Next</button>
                </div>
                <div id="participantSummaryWrap" class="mt-4 hidden rounded-2xl border border-[var(--soft-sandstone)]/45 bg-white/35 p-3">
                    <button id="participantSummaryToggle" type="button" class="flex w-full items-center justify-between gap-3 text-left text-sm font-semibold text-[var(--ink)]">
                        <span>Review group so far</span>
                        <span id="participantSummaryToggleText" class="text-xs text-[var(--muted)]">Show</span>
                    </button>
                    <div id="participantSummary" class="mt-3 hidden space-y-2"></div>
                </div>
                <div id="participantInputs"></div>
                <p id="packageBookingNotice" class="mt-3 hidden rounded-xl bg-violet-50 p-3 text-xs font-semibold text-violet-700">Multi-session packages are reserved for one client and cannot be combined with other services.</p>
                <p id="hint_service" class="field-hint hidden"></p>
            </div>

            {{-- Date & Time --}}
            <div class="order-1 rounded-2xl border border-[var(--soft-sandstone)]/45 bg-white/45 p-4">
                <p class="mb-3 text-sm font-semibold text-[var(--ink)]">1. Who is this booking for?</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <button type="button" data-booking-mode="solo" aria-pressed="{{ old('party_size', 1) > 1 ? 'false' : 'true' }}" class="booking-type-button rounded-xl border border-[var(--soft-sandstone)] px-4 py-4 text-left text-sm font-semibold">
                        <span class="block text-base">Just me</span>
                        <span class="mt-1 block text-xs font-medium opacity-80">One client, one appointment request.</span>
                    </button>
                    <button type="button" data-booking-mode="group" aria-pressed="{{ old('party_size', 1) > 1 ? 'true' : 'false' }}" class="booking-type-button rounded-xl border border-[var(--soft-sandstone)] px-4 py-4 text-left text-sm font-semibold">
                        <span class="block text-base">Me and others</span>
                        <span class="mt-1 block text-xs font-medium opacity-80">Add clients and choose services per person.</span>
                    </button>
                </div>
                <div id="groupSizeControls" class="mt-4 hidden rounded-xl border border-[var(--soft-sandstone)]/45 bg-white/55 p-3">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-[var(--ink)]">How many clients?</p>
                            <p class="mt-1 text-xs text-[var(--muted)]">You can still customize each person's services.</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button type="button" id="decreaseGroupSize" class="h-10 w-10 rounded-xl border border-[var(--soft-sandstone)] bg-white text-lg font-bold text-[var(--ink)]">-</button>
                            <strong id="groupSizeDisplay" class="w-8 text-center text-[var(--ink)]">1</strong>
                            <button type="button" id="increaseGroupSize" class="h-10 w-10 rounded-xl border border-[var(--soft-sandstone)] bg-white text-lg font-bold text-[var(--ink)]">+</button>
                        </div>
                    </div>
                </div>
                <input type="hidden" id="field_party_size" name="party_size" value="{{ old('party_size', 1) }}">
                <p class="mt-3 text-xs text-[var(--muted)]">Group booking lets you choose different services for each client.</p>
            </div>

            <div class="order-3 rounded-2xl bg-[var(--creamed-oat)]/45 p-4">
                <div class="flex justify-between gap-4 text-sm"><span class="text-[var(--muted)]">Selected services</span><strong id="estimateServiceCount">0</strong></div>
                <div class="mt-2 flex justify-between gap-4 text-sm"><span class="text-[var(--muted)]">Clients</span><strong id="estimateClientCount">1</strong></div>
                <div class="mt-3 flex justify-between gap-4 border-t border-[var(--soft-sandstone)]/50 pt-3"><span class="font-semibold text-[var(--ink)]">Estimated total</span><strong id="estimateTotal" class="text-lg text-[var(--desert-rock)]">PHP 0.00</strong></div>
            </div>
            </div>

            <div data-booking-step="2" class="hidden space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="field_date" class="mb-2 block text-sm font-semibold text-[var(--ink)]">Appointment date</label>
                    <div class="flex gap-2">
                        <input type="date" id="field_date" name="date"
                               value="{{ old('date') }}"
                               min="{{ now()->toDateString() }}"
                               class="form-field min-w-0 flex-1 p-4 rounded-xl">
                        <button type="button" id="openDatePicker" class="btn-gold min-h-14 shrink-0 rounded-xl px-4 text-sm font-semibold" aria-label="Open appointment calendar">Calendar</button>
                    </div>
                    <p id="hint_date" class="field-hint hidden"></p>
                </div>

                <div>
                    <label for="field_time" class="mb-2 block text-sm font-semibold text-[var(--ink)]">Appointment time</label>
                    <select id="field_time" name="time" class="form-field w-full p-4 rounded-xl">
                        <option value="">Select time</option>
                        @for($minutes = 9 * 60; $minutes <= 19 * 60; $minutes += 30)
                            @php($slot = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60))
                            <option value="{{ $slot }}" @selected(old('time') === $slot)>{{ \Carbon\Carbon::createFromFormat('H:i', $slot)->format('g:i A') }}</option>
                        @endfor
                    </select>
                    <p id="hint_time" class="field-hint hidden"></p>
                </div>
            </div>

            {{-- Notes --}}
            <div>
                <textarea id="field_notes" name="notes"
                          placeholder="Special Requests (optional)"
                          rows="3"
                          class="form-field w-full p-4 rounded-xl resize-none">{{ old('notes') }}</textarea>
            </div>

            <div id="consentAtStoreNotice" class="hidden rounded-xl bg-[var(--creamed-oat)]/45 p-4 text-sm text-[var(--ink)]">
                Consent for the selected service will be reviewed and signed at the store before treatment.
            </div>
            </div>

            <div data-booking-step="3" class="hidden space-y-4">
                <div class="rounded-2xl border border-[var(--soft-sandstone)]/45 bg-white/55 p-5">
                    <h3 class="text-lg font-semibold text-[var(--ink)]">Review your booking</h3>
                    <div class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-4"><span class="text-[var(--muted)]">Contact</span><strong id="wizardReviewContact" class="text-right"></strong></div>
                        <div class="flex justify-between gap-4"><span class="text-[var(--muted)]">Clients</span><strong id="wizardReviewClients"></strong></div>
                        <div class="flex justify-between gap-4"><span class="text-[var(--muted)]">Services</span><strong id="wizardReviewServices"></strong></div>
                        <div class="flex justify-between gap-4"><span class="text-[var(--muted)]">Schedule</span><strong id="wizardReviewSchedule" class="text-right"></strong></div>
                        <div class="flex justify-between gap-4 border-t border-[var(--soft-sandstone)]/45 pt-3"><span class="font-semibold">Estimated total</span><strong id="wizardReviewTotal" class="text-[var(--desert-rock)]"></strong></div>
                    </div>
                    <div id="wizardReviewParticipantList" class="mt-4 space-y-2 border-t border-[var(--soft-sandstone)]/45 pt-4"></div>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <button type="button" onclick="showBookingStep(3)" class="rounded-xl border border-[var(--soft-sandstone)] px-3 py-2 text-xs font-semibold text-[var(--ink)]">Edit contact</button>
                        <button type="button" onclick="showBookingStep(2)" class="rounded-xl border border-[var(--soft-sandstone)] px-3 py-2 text-xs font-semibold text-[var(--ink)]">Edit schedule</button>
                    </div>
                </div>
            <button type="button" onclick="openConfirmModal()"
                    class="w-full btn-gold py-3.5 rounded-xl tracking-wide transition-all duration-200 active:scale-[.98]">
                Confirm Appointment Request
            </button>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-2">
                <button id="bookingStepBack" type="button" class="invisible rounded-xl border border-[var(--soft-sandstone)] px-4 py-3 text-sm font-semibold text-[var(--ink)]">Back</button>
                <button id="bookingStepNext" type="button" class="btn-gold rounded-xl px-4 py-3 text-sm font-semibold">Continue</button>
            </div>
        </form>
        </div>
    </div>
</section>

{{-- Footer --}}
<footer class="border-t border-[var(--desert-rock)]/20 bg-[var(--ink)] text-[var(--porcelain-mist)]">
    <div class="hidden"></div>

    <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 sm:py-6">
        {{-- Bottom bar --}}
        <div class="text-center text-xs leading-5 text-[var(--soft-sandstone)]">
            <p>&copy; {{ now()->year }} Martinis &amp; Manicures. All rights reserved.</p>
            
        </div>
    </div>
</footer>

{{-- Gallery modal --}}
<div id="galleryModal"
     class="hidden fixed inset-0 z-[60] items-center justify-center bg-[#2c241f]/85 p-4 backdrop-blur-sm">
    <div class="modal-panel relative w-full max-w-5xl">
        <button type="button" onclick="closeGalleryModal()"
                class="absolute -top-12 right-0 rounded-full bg-[var(--feather-white)]
                       px-4 py-2 text-sm font-bold text-[var(--ink)] shadow-lg hover:bg-[var(--creamed-oat)] transition">
            ✕ Close
        </button>
        <img id="galleryModalImage" src="" alt=""
             class="max-h-[78vh] w-full rounded-2xl object-contain bg-[var(--feather-white)] shadow-2xl">
        <div id="galleryModalText" class="mt-3 hidden rounded-2xl bg-[var(--feather-white)]/90 p-4 text-[var(--ink)]">
            <h3 id="galleryModalTitle"   class="text-lg font-semibold"></h3>
            <p  id="galleryModalCaption" class="mt-1 text-sm text-[var(--muted)]"></p>
        </div>
    </div>
</div>

{{-- Confirm modal --}}
<div id="confirmModal"
     class="hidden fixed inset-0 z-50 flex items-center justify-center bg-[#2c241f]/60 p-4">
    <div class="modal-panel glass rounded-2xl w-[90%] max-w-lg p-6 sm:p-8">
        <h2 class="text-2xl mb-5">Confirm Appointment</h2>
        <div class="space-y-2.5 text-sm text-[var(--muted)]">
            <p><strong class="text-[var(--ink)]">Name:</strong>    <span id="previewName"></span></p>
            <p><strong class="text-[var(--ink)]">Contact:</strong> <span id="previewContact"></span></p>
            <p><strong class="text-[var(--ink)]">Email:</strong>   <span id="previewEmail"></span></p>
            <p><strong class="text-[var(--ink)]">Service:</strong> <span id="previewService"></span></p>
            <p><strong class="text-[var(--ink)]">Clients:</strong> <span id="previewPartySize"></span></p>
            <p><strong class="text-[var(--ink)]">Date:</strong>    <span id="previewDate"></span></p>
            <p><strong class="text-[var(--ink)]">Time:</strong>    <span id="previewTime"></span></p>
            <p><strong class="text-[var(--ink)]">Notes:</strong>   <span id="previewNotes"></span></p>
        </div>
        <div class="flex justify-end gap-3 mt-7">
            <button type="button" onclick="closeConfirmModal()"
                    class="px-5 py-2.5 border border-[var(--desert-rock)]/40 rounded-xl
                           text-[var(--ink)] text-sm font-semibold hover:bg-[var(--creamed-oat)] transition">
                Edit booking
            </button>
            <button type="button" onclick="confirmSubmit()"
                    class="btn-gold px-5 py-2.5 rounded-xl text-sm transition-all active:scale-[.97]">
                Confirm &amp; Book
            </button>
        </div>
    </div>
</div>

{{-- Fully booked modal --}}
<div id="fullModal"
     class="hidden fixed inset-0 z-50 flex items-center justify-center bg-[#2c241f]/60 p-4">
    <div class="modal-panel glass rounded-2xl w-[90%] max-w-md p-7 sm:p-10 text-center">
        {{-- Icon --}}
        <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-[var(--creamed-oat)] text-sm font-bold text-[var(--desert-rock)]">
            FULL
        </div>
        <h2 class="text-2xl mb-3">We're Fully Booked</h2>
        <p class="text-[var(--muted)] text-sm leading-relaxed">
            Sorry, we've reached our limit of <strong>10 confirmed appointments</strong>
            for <strong id="fullModalDate"></strong>. <br><br>
            Please try again tomorrow, choose a different date, or feel free to
            <span class="text-[var(--desert-rock)] font-semibold">walk in</span> and
            we'll do our best to accommodate you.
        </p>
        <div class="mt-7 flex flex-col sm:flex-row gap-3 justify-center">
            <button onclick="closeFullModal(); scrollToDateField();"
                    class="btn-gold px-6 py-2.5 rounded-xl text-sm transition-all active:scale-[.97]">
                Try Another Date
            </button>
            <button onclick="closeFullModal()"
                    class="px-6 py-2.5 border border-[var(--desert-rock)]/40 rounded-xl
                           text-sm font-semibold hover:bg-[var(--creamed-oat)] transition">
                Dismiss
            </button>
        </div>
    </div>
</div>

<script>
function scrollToBookingSection(force = false) {
    const target = document.getElementById('book');
    if (!target) return;
    const top = target.getBoundingClientRect().top + window.pageYOffset - 96;
    window.scrollTo({ top, behavior: force ? 'auto' : 'smooth' });
}

window.addEventListener('load', function () {
    const params = new URLSearchParams(window.location.search);
    const shouldShowBookingSuccess = window.location.pathname === '/' && params.get('booking') === 'success';

    if (shouldShowBookingSuccess) {
        const nextUrl = new URL(window.location.href);
        nextUrl.searchParams.delete('booking');
        nextUrl.hash = 'book';
        window.history.replaceState({}, '', `${nextUrl.pathname}${nextUrl.search}${nextUrl.hash}`);
    }

    if (window.location.pathname === '/' && window.location.hash === '#book') {
        setTimeout(() => scrollToBookingSection(true), 60);
        setTimeout(() => scrollToBookingSection(true), 220);
    }
});

/* Subtle section entrance motion */
const revealSections = document.querySelectorAll('body > section:not(.hero-media)');
if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -40px' });
    revealSections.forEach(section => {
        section.classList.add('reveal-section');
        revealObserver.observe(section);
    });
}

/* Service category browser */
const serviceCategoryTabs = document.querySelectorAll('.service-category-tab');
const serviceCategoryPanels = document.querySelectorAll('.service-category-panel');

function showServiceCategory(tab) {
    const targetId = tab.dataset.categoryTarget;

    serviceCategoryTabs.forEach((item) => {
        const selected = item === tab;
        item.setAttribute('aria-selected', selected ? 'true' : 'false');
        item.classList.toggle('border-[var(--desert-rock)]', selected);
        item.classList.toggle('bg-[var(--desert-rock)]', selected);
        item.classList.toggle('text-white', selected);
        item.classList.toggle('service-gold-text', !selected);
        item.classList.toggle('border-[var(--soft-sandstone)]', !selected);
        item.classList.toggle('bg-[var(--feather-white)]', !selected);
        item.classList.toggle('text-[var(--ink)]', !selected);
    });

    serviceCategoryPanels.forEach((panel) => {
        panel.classList.toggle('hidden', panel.id !== targetId);
    });
}

serviceCategoryTabs.forEach((tab) => {
    tab.addEventListener('click', () => showServiceCategory(tab));
});

document.querySelectorAll('[data-book-service]').forEach((link) => {
    link.addEventListener('click', () => {
        const categoryField = document.getElementById('field_service_category');
        const serviceField = document.getElementById('field_service');
        if (!categoryField || !serviceField) return;

        categoryField.value = link.dataset.bookCategory;
        openServiceCatalog();
        const matchingFilter = Array.from(document.querySelectorAll('.service-filter'))
            .find(button => button.dataset.serviceFilter === link.dataset.bookCategory);
        if (matchingFilter) setActiveServiceFilter(matchingFilter);
        filterClientServices(categoryField.value);
        const option = Array.from(serviceField.options).find(item => item.value === link.dataset.bookService);
        if (option) option.selected = true;
        const firstClientChoice = document.querySelector(`#serviceChoiceGrid .service-choice-input[value="${link.dataset.bookService}"]`);
        if (firstClientChoice) {
            firstClientChoice.checked = true;
            firstClientChoice.dispatchEvent(new Event('change', { bubbles: true }));
        } else {
            syncParticipantServices();
            serviceField.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
});

function filterClientServices(category, preserveSelection = false) {
    const serviceField = document.getElementById('field_service');
    if (!serviceField) return;
    const query = normalizeServiceSearch(document.getElementById('serviceSearch')?.value || '');
    const activeCategory = query ? 'all' : category;
    let visibleCount = 0;
    Array.from(serviceField.options).forEach(option => option.disabled = false);
    document.querySelectorAll('[data-service-category]').forEach(card => {
        const selected = card.querySelector('.service-choice-input')?.checked;
        const categoryMismatch = activeCategory && activeCategory !== 'all' && card.dataset.serviceCategory !== activeCategory;
        const searchableText = normalizeServiceSearch(`${card.dataset.serviceName || ''} ${card.textContent || ''}`);
        const searchTerms = query.split(' ').filter(Boolean);
        const searchMismatch = searchTerms.length && !searchTerms.every(term => searchableText.includes(term));
        const hidden = selected || categoryMismatch || searchMismatch;
        card.classList.toggle('hidden', hidden);
        if (!hidden) visibleCount++;
    });
    document.getElementById('serviceCatalogEmpty')?.classList.toggle('hidden', visibleCount > 0);
}

function normalizeServiceSearch(value) {
    return String(value || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^\w\s]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

function openServiceCatalog() {
    document.getElementById('serviceCatalogContent')?.classList.remove('hidden');
    document.getElementById('serviceCatalogPrompt')?.classList.add('hidden');
}

function setActiveServiceFilter(activeButton) {
    document.querySelectorAll('.service-filter').forEach(item => {
        const active = item === activeButton;
        item.setAttribute('aria-pressed', active ? 'true' : 'false');
        item.classList.toggle('bg-[var(--desert-rock)]', active);
        item.classList.toggle('text-white', active);
        item.classList.toggle('border-[var(--desert-rock)]', active);
        item.classList.toggle('bg-white/70', !active);
        item.classList.toggle('text-[var(--ink)]', !active);
        item.classList.toggle('border-[var(--soft-sandstone)]', !active);
    });
}

function setActiveServiceFilterByCategory(category) {
    const normalizedCategory = category && category !== 'all' ? category : 'all';
    const matchingFilter = Array.from(document.querySelectorAll('.service-filter'))
        .find(button => button.dataset.serviceFilter === normalizedCategory);
    if (matchingFilter) setActiveServiceFilter(matchingFilter);
    const label = document.getElementById('currentServiceCategoryLabel');
    if (label) label.textContent = `Showing: ${normalizedCategory === 'all' ? 'All services' : normalizedCategory}`;
}

function toggleServiceCategoryFiltersForSearch() {
    const searching = Boolean(normalizeServiceSearch(document.getElementById('serviceSearch')?.value || ''));
    document.getElementById('serviceCategoryFilters')?.classList.toggle('hidden', searching);
}

function serviceCategoriesAreVisible() {
    return window.matchMedia('(min-width: 1024px)').matches;
}

function renderCurrentClientCart() {
    const participant = participantState[currentParticipantIndex] || { service_ids: [] };
    const selectedIds = new Set(participant.service_ids.map(String));
    const selectedServices = bookingServiceCatalog.filter(service => selectedIds.has(String(service.id)));
    const items = document.getElementById('currentClientCartItems');
    const empty = document.getElementById('currentClientCartEmpty');
    if (!items || !empty) return;
    empty.classList.toggle('hidden', selectedServices.length > 0);
    items.innerHTML = selectedServices.map(service => `<div class="flex items-center justify-between gap-3 rounded-lg bg-white/80 px-3 py-2">
        <div class="min-w-0"><p class="truncate text-xs font-semibold text-[var(--ink)]">${bookingEscape(service.name)}</p><p class="text-[11px] text-[var(--muted)]">PHP ${Number(service.price).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</p></div>
        <button type="button" data-remove-cart-service="${bookingEscape(service.id)}" class="shrink-0 rounded-lg border border-red-200 px-2 py-1 text-xs font-semibold text-red-600">Remove</button>
    </div>`).join('');
    const total = selectedServices.reduce((sum, service) => sum + Number(service.price), 0);
    document.getElementById('currentClientCartTotal').textContent = `${selectedServices.length} item${selectedServices.length === 1 ? '' : 's'} · PHP ${total.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    document.getElementById('applyServicesToAll')?.classList.toggle('hidden', !isGroupBooking || selectedServices.length === 0);
    updateMobileClientAction();
    renderParticipantTabs();
    items.querySelectorAll('[data-remove-cart-service]').forEach(button => button.addEventListener('click', () => {
        const input = document.querySelector(`#serviceChoiceGrid .service-choice-input[value="${CSS.escape(button.dataset.removeCartService)}"]`);
        if (input) {
            input.checked = false;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }));
}

function syncParticipantServices() {
    const selected = new Set(participantState.flatMap(participant => participant.service_ids.map(String)));
    Array.from(document.getElementById('field_service').options).forEach(option => option.selected = selected.has(option.value));
    document.getElementById('participantInputs').innerHTML = participantState.map((participant, index) => `
        <input type="hidden" name="participants[${index}][name]" value="${bookingEscape(participant.name)}">
        ${participant.service_ids.map(id => `<input type="hidden" name="participants[${index}][service_ids][]" value="${bookingEscape(id)}">`).join('')}
    `).join('');
    document.getElementById('field_party_size').value = participantState.length;
}

function updateBookingEstimate() {
    const prices = new Map(bookingServiceCatalog.map(service => [String(service.id), Number(service.price)]));
    const selectedIds = participantState.flatMap(participant => participant.service_ids.map(String));
    const total = selectedIds.reduce((sum, id) => sum + (prices.get(id) || 0), 0);
    document.getElementById('estimateServiceCount').textContent = selectedIds.length;
    document.getElementById('estimateClientCount').textContent = participantState.length;
    document.getElementById('estimateTotal').textContent = `PHP ${total.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function updateMobileClientAction() {
    const bar = document.getElementById('mobileClientAction');
    if (!bar) return;
    const show = currentBookingStep === 1;
    bar.classList.toggle('hidden', !show);
    if (!show) return;

    const participant = participantState[currentParticipantIndex] || { name: '', service_ids: [] };
    const doneCount = participantState.filter(participant => participant.service_ids.length > 0).length;
    document.getElementById('mobileClientActionTitle').textContent = isGroupBooking ? `Client ${currentParticipantIndex + 1} of ${participantState.length}` : 'Your booking';
    document.getElementById('mobileClientActionMeta').textContent = isGroupBooking
        ? `${doneCount}/${participantState.length} clients started - ${participant.service_ids.length} service${participant.service_ids.length === 1 ? '' : 's'} here`
        : `${participant.service_ids.length} service${participant.service_ids.length === 1 ? '' : 's'} selected`;
    document.getElementById('mobileClientActionButton').textContent = isGroupBooking && currentParticipantIndex < participantState.length - 1 ? 'Save & next' : 'Date & time';
}

const bookingServiceCatalog = @json($bookingServiceCatalog);
const previousParticipants = @json(array_values(old('participants', [])));
const initialPrimaryServiceIds = @json($firstServiceIds->values());
let participantState = previousParticipants.length
    ? previousParticipants.map((participant, index) => ({ name: participant.name || (index === 0 ? @json(old('full_name', '')) : ''), service_ids: (participant.service_ids || []).map(String) }))
    : [{ name: @json(old('full_name', '')), service_ids: initialPrimaryServiceIds.map(String) }];
let currentParticipantIndex = 0;
let isGroupBooking = participantState.length > 1 || Number(@json(old('party_size', 1))) > 1;

function bookingEscape(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
}

function serviceNamesFor(ids) {
    const selected = new Set(ids.map(String));
    return bookingServiceCatalog.filter(service => selected.has(String(service.id))).map(service => service.name);
}

function commitCurrentParticipant(showErrors = true) {
    const name = currentParticipantIndex === 0 ? document.getElementById('field_name').value.trim() : document.getElementById('currentParticipantName').value.trim();
    const serviceIds = Array.from(document.querySelectorAll('#serviceChoiceGrid .service-choice-input:checked')).map(input => input.value);
    if (currentParticipantIndex > 0 && !name) {
        if (showErrors) setHint('hint_participant', 'Enter this client’s name before continuing.', 'error');
        return false;
    }
    if (!serviceIds.length) {
        if (showErrors) setHint('hint_participant', 'Choose at least one service for this client.', 'error');
        return false;
    }
    setHint('hint_participant', '', '');
    participantState[currentParticipantIndex] = { name, service_ids: serviceIds };
    syncParticipantServices();
    toggleConsentSection();
    renderParticipantSummary();
    updateBookingEstimate();
    return true;
}

function renderParticipantEditor(index) {
    currentParticipantIndex = Math.max(0, Math.min(index, participantState.length - 1));
    const participant = participantState[currentParticipantIndex];
    document.getElementById('currentParticipantTitle').textContent = `Client ${currentParticipantIndex + 1} of ${participantState.length}`;
    document.getElementById('currentParticipantBadge').textContent = currentParticipantIndex === 0 ? 'Main client' : (participant.name || 'Name can be added later');
    document.getElementById('currentParticipantNameField').classList.toggle('hidden', currentParticipantIndex === 0);
    document.getElementById('currentParticipantName').value = currentParticipantIndex === 0 ? '' : participant.name;
    const selected = new Set(participant.service_ids.map(String));
    document.querySelectorAll('#serviceChoiceGrid .service-choice-input').forEach(input => input.checked = selected.has(input.value));
    filterClientServices(document.getElementById('field_service_category')?.value || 'all');
    renderCurrentClientCart();
    renderParticipantTabs();
    renderParticipantSummary();
    updateMobileClientAction();
}

function renderParticipantTabs() {
    const container = document.getElementById('participantTabs');
    if (!container) return;
    container.classList.toggle('hidden', !isGroupBooking);
    container.classList.toggle('flex', isGroupBooking);
    if (!isGroupBooking) {
        container.innerHTML = '';
        return;
    }

    container.innerHTML = participantState.map((participant, index) => {
        const selectedCount = participant.service_ids.length;
        const label = index === 0 ? 'You' : (participant.name || `Client ${index + 1}`);
        return `<button type="button" data-participant-tab="${index}" aria-current="${index === currentParticipantIndex ? 'true' : 'false'}" class="participant-tab shrink-0 rounded-full border border-[var(--soft-sandstone)] bg-white/80 px-3 py-2 text-xs font-semibold text-[var(--ink)]">
            ${bookingEscape(label)}
            <span class="ml-1 opacity-75">${selectedCount}</span>
        </button>`;
    }).join('');

    container.querySelectorAll('[data-participant-tab]').forEach(button => button.addEventListener('click', () => {
        const targetIndex = Number(button.dataset.participantTab);
        if (targetIndex === currentParticipantIndex) return;
        commitCurrentParticipant(false);
        renderParticipantEditor(targetIndex);
        document.getElementById('currentParticipantTitle')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }));
}

function renderParticipantSummary() {
    const container = document.getElementById('participantSummary');
    document.getElementById('participantSummaryWrap')?.classList.toggle('hidden', !isGroupBooking);
    container.innerHTML = participantState.map((participant, index) => `<div class="flex items-start justify-between gap-3 rounded-xl border ${index === currentParticipantIndex ? 'border-[var(--desert-rock)] bg-[rgba(230,218,200,.3)]' : 'border-[var(--soft-sandstone)]/45 bg-white/55'} p-3">
        <div class="min-w-0"><p class="text-sm font-semibold text-[var(--ink)]">${bookingEscape(participant.name || `Client ${index + 1}`)}</p><p class="mt-1 break-words text-xs text-[var(--muted)]">${bookingEscape(serviceNamesFor(participant.service_ids).join(', ') || 'No service selected')}</p></div>
        <button type="button" data-edit-participant="${index}" class="shrink-0 text-xs font-semibold text-[var(--desert-rock)]">Edit</button>
    </div>`).join('');
    container.querySelectorAll('[data-edit-participant]').forEach(button => button.addEventListener('click', () => renderParticipantEditor(Number(button.dataset.editParticipant))));
}

function refreshBookingModeControls() {
    document.querySelectorAll('[data-booking-mode]').forEach(button => {
        const active = button.dataset.bookingMode === (isGroupBooking ? 'group' : 'solo');
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    document.getElementById('groupSizeControls')?.classList.toggle('hidden', !isGroupBooking);
    document.getElementById('participantDesktopActions')?.setAttribute('data-active', isGroupBooking ? 'true' : 'false');
    document.getElementById('saveAndAddParticipant')?.classList.toggle('hidden', !isGroupBooking);
    const sizeDisplay = document.getElementById('groupSizeDisplay');
    if (sizeDisplay) sizeDisplay.textContent = participantState.length;
    const nextButton = document.getElementById('saveAndAddParticipant');
    if (nextButton) {
        nextButton.textContent = currentParticipantIndex < participantState.length - 1 ? 'Save & next client' : 'Save & choose date/time';
    }
    document.getElementById('bookingStepNext')?.classList.toggle('hidden', currentBookingStep === 3 || (currentBookingStep === 1 && isGroupBooking));
    updateMobileClientAction();
    renderCurrentClientCart();
}

function resizeParticipantState(size) {
    const targetSize = Math.max(1, Math.min(10, Number(size) || 1));
    while (participantState.length < targetSize) {
        participantState.push({ name: '', service_ids: [] });
    }
    if (participantState.length > targetSize) {
        participantState = participantState.slice(0, targetSize);
    }
    currentParticipantIndex = Math.min(currentParticipantIndex, participantState.length - 1);
    isGroupBooking = participantState.length > 1;
    refreshBookingModeControls();
    renderParticipantEditor(currentParticipantIndex);
    syncParticipantServices();
    updateBookingEstimate();
    updateMobileClientAction();
}

function setBookingMode(mode) {
    const group = mode === 'group';
    if (group) {
        const packageIds = new Set(bookingServiceCatalog.filter(service => Number(service.session_count || 1) > 1).map(service => String(service.id)));
        participantState = participantState.map(participant => ({ ...participant, service_ids: participant.service_ids.filter(id => !packageIds.has(String(id))) }));
        document.querySelectorAll('#serviceChoiceGrid .service-choice-input').forEach(input => {
            if (Number(input.dataset.sessionCount || 1) > 1) input.checked = false;
        });
        document.getElementById('packageBookingNotice')?.classList.add('hidden');
        resizeParticipantState(Math.max(2, participantState.length));
        return;
    }

    participantState = [participantState[0] || { name: document.getElementById('field_name').value.trim(), service_ids: [] }];
    currentParticipantIndex = 0;
    isGroupBooking = false;
    refreshBookingModeControls();
    renderParticipantEditor(0);
    syncParticipantServices();
    updateBookingEstimate();
    updateMobileClientAction();
}

function applyCurrentServicesToAllParticipants() {
    if (!commitCurrentParticipant()) return;
    const services = [...participantState[currentParticipantIndex].service_ids];
    participantState = participantState.map((participant, index) => ({
        ...participant,
        service_ids: index === currentParticipantIndex ? participant.service_ids : [...services],
    }));
    syncParticipantServices();
    renderParticipantEditor(currentParticipantIndex);
    renderParticipantSummary();
    updateBookingEstimate();
    setHint('hint_participant', 'These services were applied to every client. You can still edit anyone individually.', 'ok');
}

/* Capacity check */
// Slot data injected from the controller (confirmed counts per date).
// Shape: { "2025-07-10": 8, "2025-07-11": 10 }
const bookedSlots = @json($bookedSlots ?? []);
const MAX_CAPACITY = 10;

function isFullyBooked(dateStr) {
    return Number(bookedSlots[dateStr] ?? 0) + participantState.length > MAX_CAPACITY;
}

function updateAvailableTimes() {
    const timeField = document.getElementById('field_time');
    if (!timeField || !timeField.options) return;

    Array.from(timeField.options).forEach((option) => {
        if (!option.value) return;

        const baseLabel = option.dataset.label || option.textContent.replace(' (Booked)', '').replace(' (Unavailable)', '');
        option.dataset.label = baseLabel;
        option.disabled = false;
        option.textContent = baseLabel;
    });
}

function resetServiceListScroll() {
    const list = document.getElementById('serviceChoiceGrid');
    if (list) list.scrollTop = 0;
}

/* Date helpers */
function todayString() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function formatDateFriendly(dateStr) {
    if (!dateStr) return '';
    const [y, m, d] = dateStr.split('-');
    const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    return `${months[parseInt(m,10)-1]} ${parseInt(d,10)}, ${y}`;
}

function formatTime(time) {
    if (!time) return '';
    let [h, m] = time.split(':');
    h = parseInt(h);
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    return `${h}:${m} ${ampm}`;
}

/* Set date min on load */
document.addEventListener('DOMContentLoaded', function () {
    const navigationEntry = performance.getEntriesByType('navigation')[0];
    if (navigationEntry?.type === 'reload') {
        ['field_name', 'field_contact', 'field_email', 'field_date', 'field_notes'].forEach(id => {
            const field = document.getElementById(id); if (field) field.value = '';
        });
        document.getElementById('field_time').value = '';
        document.querySelectorAll('.service-choice-input').forEach(input => input.checked = false);
        Array.from(document.getElementById('field_service').options).forEach(option => option.selected = false);
        participantState = [{ name: '', service_ids: [] }];
        isGroupBooking = false;
    }
    const categoryField = document.getElementById('field_service_category');
    const initialCategory = serviceCategoriesAreVisible() ? (categoryField?.value || 'all') : 'all';
    if (categoryField) categoryField.value = initialCategory;
    filterClientServices(initialCategory, true);
    setActiveServiceFilterByCategory(initialCategory);
    toggleServiceCategoryFiltersForSearch();
    document.getElementById('serviceSearch')?.addEventListener('input', () => {
        openServiceCatalog();
        toggleServiceCategoryFiltersForSearch();
        const searching = Boolean(normalizeServiceSearch(document.getElementById('serviceSearch')?.value || ''));
        if (searching && categoryField) categoryField.value = 'all';
        setActiveServiceFilterByCategory('all');
        filterClientServices('all');
        resetServiceListScroll();
    });
    categoryField?.addEventListener('change', () => {
        const selectedCategory = categoryField.value || 'all';
        filterClientServices(selectedCategory);
        setActiveServiceFilterByCategory(selectedCategory);
        resetServiceListScroll();
        document.getElementById('field_service')?.dispatchEvent(new Event('change', { bubbles: true }));
    });

    document.querySelectorAll('.service-filter').forEach(button => button.addEventListener('click', () => {
        const category = button.dataset.serviceFilter;
        const catalog = document.getElementById('serviceCatalogContent');
        const prompt = document.getElementById('serviceCatalogPrompt');
        catalog?.classList.remove('hidden');
        prompt?.classList.add('hidden');
        categoryField.value = category || 'all';
        filterClientServices(category);
        resetServiceListScroll();
        setActiveServiceFilter(button);
    }));

    window.addEventListener('resize', () => {
        if (serviceCategoriesAreVisible() || !categoryField || categoryField.value === 'all') return;
        categoryField.value = 'all';
        filterClientServices('all');
        setActiveServiceFilterByCategory('all');
    });

    document.getElementById('bookingForm')?.addEventListener('change', event => {
        if (!event.target.classList.contains('service-choice-input')) return;
        const changed = event.target;
        if (changed.checked && Number(changed.dataset.sessionCount || 1) > 1) {
            document.querySelectorAll('#serviceChoiceGrid .service-choice-input').forEach(input => { if (input !== changed) input.checked = false; });
            participantState = [participantState[0]];
            currentParticipantIndex = 0;
            isGroupBooking = false;
            refreshBookingModeControls();
            document.getElementById('packageBookingNotice').classList.remove('hidden');
        } else if (changed.checked) {
            document.querySelectorAll('#serviceChoiceGrid .service-choice-input[data-session-count]').forEach(input => {
                if (Number(input.dataset.sessionCount || 1) > 1) input.checked = false;
            });
            document.getElementById('packageBookingNotice').classList.add('hidden');
        } else if (!document.querySelector('#serviceChoiceGrid .service-choice-input[data-session-count]:checked')) {
            document.getElementById('packageBookingNotice').classList.add('hidden');
        }
        participantState[currentParticipantIndex] = {
            name: currentParticipantIndex === 0 ? document.getElementById('field_name').value.trim() : document.getElementById('currentParticipantName').value.trim(),
            service_ids: Array.from(document.querySelectorAll('#serviceChoiceGrid .service-choice-input:checked')).map(input => input.value),
        };
        filterClientServices(categoryField?.value || 'all');
        syncParticipantServices();
        renderCurrentClientCart();
        renderParticipantSummary();
        updateBookingEstimate();
    });

    document.querySelectorAll('[data-booking-mode]').forEach(button => button.addEventListener('click', () => {
        setBookingMode(button.dataset.bookingMode);
    }));

    document.getElementById('decreaseGroupSize')?.addEventListener('click', () => {
        resizeParticipantState(participantState.length - 1);
    });

    document.getElementById('increaseGroupSize')?.addEventListener('click', () => {
        resizeParticipantState(participantState.length + 1);
    });

    document.getElementById('applyServicesToAll')?.addEventListener('click', applyCurrentServicesToAllParticipants);

    document.getElementById('mobileClientActionButton')?.addEventListener('click', () => {
        if (isGroupBooking) {
            document.getElementById('saveAndAddParticipant')?.click();
            return;
        }
        if (!commitCurrentParticipant() || !validateBookingStep(1)) return;
        showBookingStep(2);
        document.getElementById('book')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    document.getElementById('participantSummaryToggle')?.addEventListener('click', () => {
        const summary = document.getElementById('participantSummary');
        const expanded = summary && !summary.classList.contains('hidden');
        summary?.classList.toggle('hidden', expanded);
        const label = document.getElementById('participantSummaryToggleText');
        if (label) label.textContent = expanded ? 'Show' : 'Hide';
    });

    document.getElementById('saveAndAddParticipant')?.addEventListener('click', () => {
        if (!commitCurrentParticipant()) return;
        if (currentParticipantIndex < participantState.length - 1) {
            renderParticipantEditor(currentParticipantIndex + 1);
            document.getElementById('currentParticipantTitle')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            if (isGroupBooking && participantState.length < 2) {
                setHint('hint_participant', 'Add at least one more client for a group booking.', 'error');
                return;
            }
            showBookingStep(2);
            document.getElementById('book')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    document.getElementById('field_name')?.addEventListener('input', event => {
        participantState[0].name = event.target.value.trim();
        syncParticipantServices();
        renderParticipantTabs();
        renderParticipantSummary();
        if (currentBookingStep === 3) updateWizardReviewV2();
    });
    ['field_contact', 'field_email'].forEach(id => document.getElementById(id)?.addEventListener('input', () => {
        if (currentBookingStep === 3) updateWizardReviewV2();
    }));
    document.getElementById('currentParticipantName')?.addEventListener('input', event => {
        if (currentParticipantIndex > 0) participantState[currentParticipantIndex].name = event.target.value;
        syncParticipantServices();
        renderParticipantTabs();
        renderParticipantSummary();
    });
    if (isGroupBooking && participantState.length < 2) {
        resizeParticipantState(2);
    }
    refreshBookingModeControls();
    renderParticipantEditor(0);
    syncParticipantServices();
    updateBookingEstimate();

    const dateField = document.getElementById('field_date');
    if (dateField) {
        const today = todayString();
        dateField.min = today;

        // If old() value is in the past, clear it
        if (dateField.value && dateField.value < today) {
            dateField.value = '';
        }

        dateField.addEventListener('change', () => {
            updateAvailableTimes();
            validateDate();
            validateTime();
        });

        document.getElementById('openDatePicker')?.addEventListener('click', () => {
            dateField.focus({ preventScroll: true });
            try {
                if (typeof dateField.showPicker === 'function') dateField.showPicker();
                else dateField.click();
            } catch (_) {
                dateField.click();
            }
        });
    }

    updateAvailableTimes();
});

/* Field validation helpers */
function setHint(id, msg, type) {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = msg;
    el.className = `field-hint ${type}`;
    el.classList.toggle('hidden', !msg);
}

function setFieldState(fieldId, ok) {
    const el = document.getElementById(fieldId);
    if (!el) return;
    el.classList.toggle('field-error', !ok);
}

function validateName() {
    const val = document.getElementById('field_name').value.trim();
    if (!val) {
        setHint('hint_name', 'Full name is required.', 'error');
        setFieldState('field_name', false);
        return false;
    }
    if (val.length < 2) {
        setHint('hint_name', 'Please enter your full name.', 'error');
        setFieldState('field_name', false);
        return false;
    }
    setHint('hint_name', '', '');
    setFieldState('field_name', true);
    return true;
}

function validateContact() {
    const val = document.getElementById('field_contact').value.trim();
    const ph  = /^(\+63|0)9\d{9}$/.test(val.replace(/\s/g, ''));
    if (!val) {
        setHint('hint_contact', 'Contact number is required.', 'error');
        setFieldState('field_contact', false);
        return false;
    }
    if (!ph) {
        setHint('hint_contact', 'Enter a valid PH number (e.g. 09171234567).', 'error');
        setFieldState('field_contact', false);
        return false;
    }
    setHint('hint_contact', 'Looks good.', 'ok');
    setFieldState('field_contact', true);
    return true;
}

function validateEmail() {
    const val = document.getElementById('field_email').value.trim();
    if (!val) {
        setHint('hint_email', '', '');
        setFieldState('field_email', true);
        return true;
    }

    const valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
    if (!valid) {
        setHint('hint_email', 'Enter a valid email address or leave it blank.', 'error');
        setFieldState('field_email', false);
        return false;
    }

    setHint('hint_email', 'Email will be saved with this booking.', 'ok');
    setFieldState('field_email', true);
    return true;
}

function validateService() {
    const selected = document.getElementById('field_service').selectedOptions;
    const everyClientHasService = participantState.every(participant => participant.service_ids.length > 0);
    if (!selected.length || !everyClientHasService) {
        setHint('hint_service', 'Please select at least one service for every client.', 'error');
        setFieldState('field_service', false);
        document.getElementById('serviceChoiceGrid')?.classList.add('rounded-xl', 'ring-2', 'ring-red-400');
        return false;
    }
    setHint('hint_service', '', '');
    setFieldState('field_service', true);
    document.getElementById('serviceChoiceGrid')?.classList.remove('ring-2', 'ring-red-400');
    return true;
}

function validatePartySize() {
    const field = document.getElementById('field_party_size');
    const value = Number(field.value);
    const valid = Number.isInteger(value) && value >= 1 && value <= 10;
    setFieldState('field_party_size', valid);
    return valid;
}

function selectedServiceRequiresConsent() {
    const select = document.getElementById('field_service');
    return Array.from(select?.selectedOptions || []).some(option => option.dataset.requiresConsent === '1');
}

function toggleConsentSection() {
    document.getElementById('consentAtStoreNotice')?.classList.toggle('hidden', !selectedServiceRequiresConsent());
}

function validateConsent() {
    return true;
}

function validateDate() {
    const dateField = document.getElementById('field_date');
    const val       = dateField.value;
    const today     = todayString();

    if (!val) {
        setHint('hint_date', 'Please choose a date.', 'error');
        setFieldState('field_date', false);
        return false;
    }
    if (val < today) {
        setHint('hint_date', 'Date cannot be in the past.', 'error');
        setFieldState('field_date', false);
        return false;
    }
    // Capacity check
    if (isFullyBooked(val)) {
        setHint('hint_date', `Fully booked on ${formatDateFriendly(val)}. Pick another date.`, 'error');
        setFieldState('field_date', false);
        return false;
    }
    setHint('hint_date', `${formatDateFriendly(val)} is available.`, 'ok');
    setFieldState('field_date', true);
    updateAvailableTimes();
    return true;
}

function validateTime() {
    const val = document.getElementById('field_time').value;
    const dateVal = document.getElementById('field_date').value;
    if (!val) {
        setHint('hint_time', 'Please select a time.', 'error');
        setFieldState('field_time', false);
        return false;
    }

    setHint('hint_time', '', '');
    setFieldState('field_time', true);
    return true;
}

/* Live validation on blur */
document.getElementById('field_name')?.addEventListener('blur', validateName);
document.getElementById('field_contact')?.addEventListener('blur', validateContact);
document.getElementById('field_email')?.addEventListener('blur', validateEmail);
document.getElementById('field_service')?.addEventListener('change', () => {
    updateBookingEstimate();
    validateService();
    toggleConsentSection();
    updateAvailableTimes();
    validateTime();
});
document.getElementById('field_time')?.addEventListener('change', validateTime);

let currentBookingStep = 1;
const bookingStepTitles = ['Clients and services', 'Schedule', 'Review and send'];

function showBookingStep(step) {
    currentBookingStep = Math.max(1, Math.min(3, step));
    document.querySelectorAll('[data-booking-step]').forEach(panel => panel.classList.toggle('hidden', Number(panel.dataset.bookingStep) !== currentBookingStep));
    document.getElementById('bookingStepProgress').style.width = `${currentBookingStep * (100 / 3)}%`;
    document.getElementById('bookingStepTitle').textContent = `Step ${currentBookingStep} of 3 — ${bookingStepTitles[currentBookingStep - 1]}`;
    document.getElementById('bookingStepBack').classList.toggle('invisible', currentBookingStep === 1);
    document.getElementById('bookingStepNext').classList.toggle('hidden', currentBookingStep === 3 || (currentBookingStep === 1 && isGroupBooking));
    document.getElementById('bookingStepNext').textContent = currentBookingStep === 1 ? 'Choose date & time' : 'Review booking';
    document.querySelectorAll('[data-guide-step]').forEach(item => item.dataset.active = String(currentBookingStep) === item.dataset.guideStep ? 'true' : 'false');
    if (currentBookingStep === 3) updateWizardReviewV2();
}

function validateBookingStep(step) {
    if (step === 1) return validatePartySize() && validateService();
    if (step === 2) return validateDate() && validateTime();
    if (step === 3) return validateName() && validateContact() && validateEmail();
    return true;
}

function updateWizardReviewV2() {
    document.getElementById('wizardReviewContact').textContent = `${document.getElementById('field_name').value} · ${document.getElementById('field_contact').value}`;
    document.getElementById('wizardReviewClients').textContent = participantState.length;
    document.getElementById('wizardReviewServices').textContent = participantState.reduce((count, participant) => count + participant.service_ids.length, 0);
    document.getElementById('wizardReviewSchedule').textContent = `${formatDateFriendly(document.getElementById('field_date').value)} · ${formatTime(document.getElementById('field_time').value)}`;
    document.getElementById('wizardReviewTotal').textContent = document.getElementById('estimateTotal').textContent;
    const reviewList = document.getElementById('wizardReviewParticipantList');
    reviewList.innerHTML = participantState.map((participant, index) => `<div class="flex items-start justify-between gap-3 rounded-xl bg-white/65 p-3">
        <div><p class="text-sm font-semibold text-[var(--ink)]">${bookingEscape(participant.name || `Client ${index + 1}`)}</p><p class="mt-1 text-xs text-[var(--muted)]">${bookingEscape(serviceNamesFor(participant.service_ids).join(', '))}</p></div>
        <button type="button" data-review-edit="${index}" class="text-xs font-semibold text-[var(--desert-rock)]">Edit</button>
    </div>`).join('');
    reviewList.querySelectorAll('[data-review-edit]').forEach(button => button.addEventListener('click', () => {
        showBookingStep(1);
        renderParticipantEditor(Number(button.dataset.reviewEdit));
    }));
}

document.getElementById('bookingStepNext')?.addEventListener('click', () => {
    if (!validateBookingStep(currentBookingStep)) return;
    showBookingStep(currentBookingStep + 1);
    document.getElementById('book')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
});
document.getElementById('bookingStepBack')?.addEventListener('click', () => showBookingStep(currentBookingStep - 1));
showBookingStep(1);

/* Open confirm modal */
function openConfirmModal() {
    const okName    = validateName();
    const okContact = validateContact();
    const okEmail   = validateEmail();
    const okService = validateService();
    const okPartySize = validatePartySize();
    const okDate    = validateDate();
    const okTime    = validateTime();
    const okConsent = validateConsent();

    if (!okName || !okContact || !okEmail || !okService || !okPartySize || !okDate || !okTime || !okConsent) {
        // Scroll to first error
        const firstErr = document.querySelector('.field-error');
        firstErr?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    const dateVal = document.getElementById('field_date').value;

    // Final capacity check before opening confirm modal
    if (isFullyBooked(dateVal)) {
        openFullModal(dateVal);
        return;
    }

    // Populate preview
    const serviceSelect = document.getElementById('field_service');
    document.getElementById('previewName').textContent    = document.getElementById('field_name').value.trim();
    document.getElementById('previewContact').textContent = document.getElementById('field_contact').value.trim();
    document.getElementById('previewEmail').textContent   = document.getElementById('field_email').value.trim() || 'Not provided';
    document.getElementById('previewService').textContent = Array.from(serviceSelect.selectedOptions).map(option => option.text).join(', ');
    document.getElementById('previewPartySize').textContent = document.getElementById('field_party_size').value;
    document.getElementById('previewDate').textContent    = formatDateFriendly(dateVal);
    document.getElementById('previewTime').textContent    = formatTime(document.getElementById('field_time').value);
    document.getElementById('previewNotes').textContent   = document.getElementById('field_notes').value.trim() || 'None';

    document.getElementById('confirmModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

const signatureCanvas = document.getElementById('signatureCanvas');
const signatureInput = document.getElementById('consent_signature');
const signatureCtx = signatureCanvas?.getContext('2d');
let signatureDrawing = false;
let signatureHasInk = false;

function resizeSignatureCanvas() {
    if (!signatureCanvas || !signatureCtx) return;
    const data = signatureHasInk ? signatureCanvas.toDataURL('image/png') : null;
    const rect = signatureCanvas.getBoundingClientRect();
    signatureCanvas.width = Math.max(rect.width, 320);
    signatureCanvas.height = 160;
    signatureCtx.lineWidth = 2;
    signatureCtx.lineCap = 'round';
    signatureCtx.strokeStyle = '#4d4037';

    if (data) {
        const img = new Image();
        img.onload = () => signatureCtx.drawImage(img, 0, 0, signatureCanvas.width, signatureCanvas.height);
        img.src = data;
    }
}

function signaturePoint(event) {
    const rect = signatureCanvas.getBoundingClientRect();
    const source = event.touches?.[0] ?? event;
    return {
        x: source.clientX - rect.left,
        y: source.clientY - rect.top,
    };
}

function startSignature(event) {
    if (!signatureCanvas || !selectedServiceRequiresConsent()) return;
    event.preventDefault();
    signatureDrawing = true;
    const point = signaturePoint(event);
    signatureCtx.beginPath();
    signatureCtx.moveTo(point.x, point.y);
}

function drawSignature(event) {
    if (!signatureDrawing || !signatureCanvas) return;
    event.preventDefault();
    const point = signaturePoint(event);
    signatureCtx.lineTo(point.x, point.y);
    signatureCtx.stroke();
    signatureHasInk = true;
    signatureInput.value = signatureCanvas.toDataURL('image/png');
    setHint('hint_consent', 'Consent signed.', 'ok');
}

function stopSignature() {
    signatureDrawing = false;
}

function clearSignature() {
    if (!signatureCanvas || !signatureCtx) return;
    signatureCtx.clearRect(0, 0, signatureCanvas.width, signatureCanvas.height);
    signatureHasInk = false;
    signatureInput.value = '';
}

signatureCanvas?.addEventListener('mousedown', startSignature);
signatureCanvas?.addEventListener('mousemove', drawSignature);
window.addEventListener('mouseup', stopSignature);
signatureCanvas?.addEventListener('touchstart', startSignature, { passive: false });
signatureCanvas?.addEventListener('touchmove', drawSignature, { passive: false });
window.addEventListener('touchend', stopSignature);
window.addEventListener('resize', resizeSignatureCanvas);
toggleConsentSection();

function closeConfirmModal() {
    document.getElementById('confirmModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function confirmSubmit() {
    closeConfirmModal();
    setTimeout(() => {
        document.getElementById('bookingForm').requestSubmit();
    }, 150);
}

/* Fully booked modal */
function openFullModal(dateStr) {
    document.getElementById('fullModalDate').textContent = formatDateFriendly(dateStr);
    document.getElementById('fullModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeFullModal() {
    document.getElementById('fullModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function scrollToDateField() {
    const f = document.getElementById('field_date');
    if (f) {
        f.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => f.focus(), 400);
    }
}

/* Gallery modal */
function openGalleryModal(trigger) {
    const modal   = document.getElementById('galleryModal');
    const image   = document.getElementById('galleryModalImage');
    const title   = document.getElementById('galleryModalTitle');
    const caption = document.getElementById('galleryModalCaption');
    const text    = document.getElementById('galleryModalText');

    image.src           = trigger.dataset.gallerySrc;
    image.alt           = trigger.dataset.galleryTitle || 'Gallery image';
    title.textContent   = trigger.dataset.galleryTitle || '';
    caption.textContent = trigger.dataset.galleryCaption || '';
    text.classList.toggle('hidden', !title.textContent && !caption.textContent);

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function closeGalleryModal() {
    const modal = document.getElementById('galleryModal');
    const image = document.getElementById('galleryModalImage');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    image.src = '';
    document.body.style.overflow = '';
}

document.getElementById('galleryModal')?.addEventListener('click', function (e) {
    if (e.target === this) closeGalleryModal();
});

const galleryToggle = document.getElementById('galleryToggle');
const galleryExtraItems = Array.from(document.querySelectorAll('[data-gallery-extra="1"]'));

if (galleryToggle && galleryExtraItems.length) {
    galleryToggle.addEventListener('click', function () {
        const expanded = this.dataset.expanded === 'true';

        galleryExtraItems.forEach((item) => item.classList.toggle('hidden', expanded));

        this.dataset.expanded = String(!expanded);
        this.textContent = expanded ? 'Show all gallery' : 'Show fewer photos';
    });
}

/* Keyboard escape */
document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (!document.getElementById('galleryModal')?.classList.contains('hidden')) closeGalleryModal();
    if (!document.getElementById('confirmModal')?.classList.contains('hidden')) closeConfirmModal();
    if (!document.getElementById('fullModal')?.classList.contains('hidden'))    closeFullModal();
});

/* Click outside to close confirm / full-booked modals */
['confirmModal','fullModal'].forEach(id => {
    document.getElementById(id)?.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.add('hidden');
            document.body.style.overflow = '';
        }
    });
});
</script>

</body>
</html>
