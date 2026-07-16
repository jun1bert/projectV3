@extends('layouts.dashboard')

@section('header', 'Staff Dashboard')

@section('content')
@php
    $today = now()->toDateString();
    $upcoming = $appointments->where('date', '>=', $today)->whereNotIn('status', ['cancelled', 'completed']);
    $todayAppointments = $appointments->where('date', $today)->sortBy('time');
    $serviceLines = $appointments->flatMap(function ($appointment) {
        return $appointment->participants->flatMap(function ($participant) use ($appointment) {
            return $participant->services->map(function ($service) use ($appointment, $participant) {
                $assignment = $participant->serviceAssignments->firstWhere('service_id', $service->id);
                return [
                    'appointment' => $appointment,
                    'participant' => $participant,
                    'service' => $service,
                    'assignment' => $assignment,
                    'status' => $service->pivot->status ?? 'scheduled',
                ];
            });
        });
    });
    $myServiceLines = $serviceLines->filter(fn ($line) => (int) ($line['assignment']?->user_id ?? 0) === auth()->id());
    $pendingLines = $myServiceLines->whereIn('status', ['scheduled', 'in_progress']);
    $completedLines = $myServiceLines->where('status', 'completed');
    $calendarStart = now()->startOfMonth();
    $calendarEnd = now()->endOfMonth();
    $gridStart = $calendarStart->copy()->startOfWeek(\Carbon\Carbon::SUNDAY);
    $gridEnd = $calendarEnd->copy()->endOfWeek(\Carbon\Carbon::SATURDAY);
    $calendarDays = collect();
    $cursor = $gridStart->copy();
    while ($cursor->lte($gridEnd)) {
        $calendarDays->push($cursor->copy());
        $cursor->addDay();
    }
    $appointmentsByDate = $appointments->groupBy(fn ($appointment) => \Carbon\Carbon::parse($appointment->date)->toDateString());
    $servicesByCategory = $services->groupBy(fn ($service) => $service->category ?: 'General');
    $badgeClass = [
        'pending' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        'confirmed' => 'bg-green-50 text-green-700 ring-1 ring-green-200',
        'in_progress' => 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
        'completed' => 'bg-[var(--creamed-oat)] text-[var(--desert-rock)] ring-1 ring-[var(--desert-rock)]/25',
        'cancelled' => 'bg-red-50 text-red-700 ring-1 ring-red-200',
    ];
@endphp

<div class="space-y-6">
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['label' => 'Today', 'value' => $todayAppointments->count()],
            ['label' => 'Upcoming', 'value' => $upcoming->count()],
            ['label' => 'My services', 'value' => $myServiceLines->count()],
            ['label' => 'To finish', 'value' => $pendingLines->count()],
        ] as $stat)
            <section class="theme-card rounded-2xl p-5">
                <p class="text-xs font-bold uppercase tracking-wide text-[var(--muted)]">{{ $stat['label'] }}</p>
                <p class="mt-2 text-3xl font-bold text-[var(--ink)]">{{ $stat['value'] }}</p>
            </section>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.2fr_.8fr]">
        <section class="theme-card overflow-hidden rounded-2xl">
            <div class="flex items-center justify-between gap-3 border-b border-[var(--soft-sandstone)]/35 px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold text-[var(--ink)]">{{ $calendarStart->format('F Y') }} Calendar</h2>
                    <p class="mt-1 text-xs font-semibold text-[var(--muted)]">Bookings assigned to you</p>
                </div>
                <a href="{{ route('appointments.index') }}" class="text-sm font-bold text-[var(--desert-rock)]">Open bookings</a>
            </div>
            <div class="grid grid-cols-7 bg-[var(--creamed-oat)]/35 text-center text-[11px] font-bold uppercase text-[var(--muted)]">
                @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $dayName)
                    <div class="px-2 py-3">{{ $dayName }}</div>
                @endforeach
            </div>
            <div class="grid grid-cols-7">
                @foreach($calendarDays as $day)
                    @php
                        $dateKey = $day->toDateString();
                        $dayAppointments = ($appointmentsByDate[$dateKey] ?? collect())->sortBy('time');
                    @endphp
                    <article class="min-h-24 border-b border-r border-[var(--soft-sandstone)]/25 p-2 {{ $day->month === $calendarStart->month ? 'bg-white/60' : 'bg-[var(--porcelain-mist)]/45' }}">
                        <div class="flex items-center justify-between">
                            <span class="grid h-7 w-7 place-items-center rounded-full text-xs font-bold {{ $day->isToday() ? 'bg-[var(--desert-rock)] text-white' : 'text-[var(--ink)]' }}">{{ $day->day }}</span>
                            @if($dayAppointments->isNotEmpty())
                                <span class="rounded-full bg-[var(--creamed-oat)] px-2 py-0.5 text-[10px] font-bold text-[var(--desert-rock)]">{{ $dayAppointments->count() }}</span>
                            @endif
                        </div>
                        <div class="mt-2 space-y-1">
                            @foreach($dayAppointments->take(2) as $appointment)
                                <a href="{{ route('appointments.index') }}" class="block truncate rounded-lg bg-white/80 px-2 py-1 text-[10px] font-bold text-[var(--ink)]">
                                    {{ $appointment->formatted_time }} {{ $appointment->full_name }}
                                </a>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="theme-card rounded-2xl p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-[var(--ink)]">Today</h2>
                    <p class="mt-1 text-xs font-semibold text-[var(--muted)]">{{ now()->format('F d, Y') }}</p>
                </div>
                <span class="rounded-full bg-[var(--creamed-oat)] px-3 py-1 text-xs font-bold text-[var(--desert-rock)]">{{ $todayAppointments->count() }}</span>
            </div>
            <div class="mt-4 space-y-3">
                @forelse($todayAppointments as $appointment)
                    <article class="rounded-2xl border border-[var(--soft-sandstone)]/35 bg-white/70 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[var(--ink)]">{{ $appointment->full_name }}</p>
                                <p class="mt-1 text-xs font-semibold text-[var(--muted)]">{{ $appointment->service_names }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $badgeClass[$appointment->status] ?? 'bg-white text-[var(--muted)]' }}">{{ $appointment->friendly_status }}</span>
                        </div>
                        <p class="mt-3 text-xs font-bold text-[var(--desert-rock)]">{{ $appointment->formatted_time }}</p>
                    </article>
                @empty
                    <p class="rounded-2xl border border-dashed border-[var(--soft-sandstone)]/60 px-4 py-8 text-center text-sm font-semibold text-[var(--muted)]">No assigned bookings today.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="theme-card rounded-2xl p-5">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-bold text-[var(--ink)]">Service Deck</h2>
                <p class="mt-1 text-xs font-semibold text-[var(--muted)]">Active services staff may perform</p>
            </div>
            <span class="rounded-full bg-[var(--creamed-oat)] px-3 py-1 text-xs font-bold text-[var(--desert-rock)]">{{ $services->count() }} services</span>
        </div>
        <div class="mt-5 grid gap-4 lg:grid-cols-2 2xl:grid-cols-3">
            @foreach($servicesByCategory as $category => $categoryServices)
                <article class="rounded-2xl border border-[var(--soft-sandstone)]/35 bg-white/65 p-4">
                    <h3 class="text-sm font-bold text-[var(--ink)]">{{ $category }}</h3>
                    <div class="mt-3 space-y-2">
                        @foreach($categoryServices->take(8) as $service)
                            <div class="flex items-center justify-between gap-3 rounded-xl bg-[var(--porcelain-mist)]/65 px-3 py-2">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-[var(--ink)]">{{ $service->name }}</p>
                                    <p class="mt-0.5 text-[11px] font-semibold text-[var(--muted)]">{{ $service->session_count > 1 ? $service->session_count.' sessions' : 'Single service' }}</p>
                                </div>
                                <span class="shrink-0 text-xs font-bold text-[var(--desert-rock)]">PHP {{ number_format($service->price, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</div>
@endsection
