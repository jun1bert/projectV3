@extends('layouts.dashboard')

@section('header', 'Memberships')
@section('subheader', 'Manage membership plans and client validity dates')

@section('content')
<title><?= config('app.name') ?> | Memberships</title>

<style>
    .theme-card { background: rgba(252, 251, 248, .97); border: 1px solid rgba(121, 94, 73, .32); box-shadow: 0 20px 52px rgba(77, 64, 55, .14); }
    .theme-field { width: 100%; border-radius: 14px; border: 1px solid rgba(121, 94, 73, .38); background: rgba(255,255,255,.96); color: var(--ink); font-size: .875rem; outline: none; }
    .theme-field:focus { border-color: var(--desert-rock); box-shadow: 0 0 0 4px rgba(164,141,120,.16); }
    .theme-button { background: var(--desert-rock); color: #fff; }
    .theme-button:hover { background: #927865; }
    .muted-button { border: 1px solid rgba(164,141,120,.25); color: var(--ink); background: rgba(250,249,246,.8); }
    .muted-button:hover { background: rgba(230,218,200,.48); }
</style>

@if(session('success'))
<div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">{{ $errors->first() }}</div>
@endif

<section class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_420px]">
    <div class="space-y-5">
        <div class="theme-card rounded-2xl p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-xl font-semibold text-[var(--ink)]">Membership Plans</h3>
                    <p class="mt-1 text-sm text-[var(--muted)]">{{ $plans->count() }} plan{{ $plans->count() === 1 ? '' : 's' }}</p>
                </div>
                @if(in_array(auth()->user()->role, ['admin', 'management'], true))
                <button type="button" onclick="openPlanModal()" class="theme-button rounded-xl px-4 py-2.5 text-sm font-semibold">Add Plan</button>
                @endif
            </div>

            <div class="mt-5 grid gap-3 md:grid-cols-2">
                @forelse($plans as $plan)
                <article class="rounded-2xl border border-[rgba(164,141,120,.18)] bg-white/70 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h4 class="font-semibold text-[var(--ink)]">{{ $plan->name }}</h4>
                            <p class="mt-1 text-sm font-semibold text-[var(--desert-rock)]">PHP {{ number_format($plan->price, 2) }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $plan->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-600' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</span>
                    </div>
                    <p class="mt-3 text-sm text-[var(--muted)]">{{ $plan->description ?: 'No description.' }}</p>
                    <p class="mt-3 text-xs font-semibold text-[var(--ink)]">
                        {{ $plan->discount_type === 'percent' ? rtrim(rtrim(number_format($plan->discount_value, 2), '0'), '.').'%' : 'PHP '.number_format($plan->discount_value, 2) }} service discount
                    </p>
                    @if(in_array(auth()->user()->role, ['admin', 'management'], true))
                    <button type="button" class="muted-button mt-4 rounded-xl px-3 py-2 text-xs font-semibold" onclick='openPlanModal(@json($plan))'>Edit</button>
                    @endif
                </article>
                @empty
                <p class="rounded-xl bg-white/70 p-4 text-sm text-[var(--muted)]">Create your first membership plan.</p>
                @endforelse
            </div>
        </div>

        <div class="theme-card rounded-2xl p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-xl font-semibold text-[var(--ink)]">Client Memberships</h3>
                    <p class="mt-1 text-sm text-[var(--muted)]">Enroll clients using selected start and end dates.</p>
                </div>
                <form method="GET" action="{{ route('memberships.index') }}" class="flex gap-2">
                    <input name="search" value="{{ request('search') }}" class="theme-field px-3 py-2.5" placeholder="Search client">
                    <button class="muted-button rounded-xl px-4 py-2.5 text-sm font-semibold">Search</button>
                </form>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs uppercase tracking-wide text-[var(--muted)]">
                        <tr class="border-b border-[rgba(164,141,120,.16)]">
                            <th class="py-3 text-left">Client</th>
                            <th class="py-3 text-left">Current Membership</th>
                            <th class="py-3 text-left">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[rgba(164,141,120,.12)]">
                        @forelse($clients as $client)
                        <tr>
                            <td class="py-4 pr-4">
                                <div class="flex items-center gap-3">
                                    @if($client->photo_url)
                                    <img src="{{ $client->photo_url }}" alt="{{ $client->full_name }}" class="h-12 w-12 rounded-full object-cover ring-2 ring-[rgba(164,141,120,.22)]">
                                    @else
                                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[rgba(164,141,120,.16)] text-sm font-bold text-[var(--desert-rock)]">{{ strtoupper(mb_substr($client->full_name, 0, 1)) }}</span>
                                    @endif
                                    <span class="min-w-0">
                                        <strong class="block text-[var(--ink)]">{{ $client->full_name }}</strong>
                                        <span class="text-xs text-[var(--muted)]">{{ $client->contact_number }}{{ $client->email ? ' · '.$client->email : '' }}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="py-4 pr-4">
                                @if($client->latestMembership)
                                <span class="block font-semibold {{ $client->activeMembership ? 'text-emerald-700' : 'text-[var(--ink)]' }}">{{ $client->latestMembership->plan->name }}</span>
                                <span class="text-xs text-[var(--muted)]">{{ $client->latestMembership->starts_at->format('M d, Y') }} to {{ $client->latestMembership->expires_at->format('M d, Y') }} · {{ $client->latestMembership->status === 'cancelled' ? 'revoked' : $client->latestMembership->status }}</span>
                                @else
                                <span class="text-[var(--muted)]">No membership</span>
                                @endif
                            </td>
                            <td class="py-4">
                                <button type="button" class="manage-client-btn theme-button rounded-xl px-3 py-2 text-xs font-semibold" data-client-id="{{ $client->id }}">Manage</button>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="py-10 text-center text-sm text-[var(--muted)]">No clients found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <aside class="theme-card h-fit rounded-2xl p-5">
        <h3 class="text-lg font-semibold text-[var(--ink)]">Recent Memberships</h3>
        <div class="mt-4 space-y-3">
            @forelse($memberships as $membership)
            <div class="rounded-xl border border-[rgba(164,141,120,.16)] bg-white/70 p-3">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            @if($membership->client->photo_url)
                            <img src="{{ $membership->client->photo_url }}" alt="{{ $membership->client->full_name }}" class="h-9 w-9 rounded-full object-cover">
                            @else
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[rgba(164,141,120,.16)] text-xs font-bold text-[var(--desert-rock)]">{{ strtoupper(mb_substr($membership->client->full_name, 0, 1)) }}</span>
                            @endif
                            <span>
                                <strong class="block text-sm text-[var(--ink)]">{{ $membership->client->full_name }}</strong>
                                <span class="text-xs text-[var(--muted)]">{{ $membership->plan->name }}</span>
                            </span>
                        </div>
                    </div>
                    <span class="rounded-full px-2 py-1 text-[10px] font-semibold {{ $membership->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($membership->status === 'paused' ? 'bg-amber-50 text-amber-700' : 'bg-stone-100 text-stone-600') }}">{{ $membership->status === 'cancelled' ? 'Revoked' : ucfirst($membership->status) }}</span>
                </div>
                <p class="mt-2 text-xs text-[var(--muted)]">{{ $membership->starts_at->format('M d, Y') }} to {{ $membership->expires_at->format('M d, Y') }}</p>
                <p class="mt-1 text-xs font-semibold text-[var(--desert-rock)]">Paid PHP {{ number_format($membership->price_paid, 2) }}</p>
            </div>
            @empty
            <p class="text-sm text-[var(--muted)]">No membership activity yet.</p>
            @endforelse
        </div>
    </aside>
</section>

<div id="clientManageModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closeClientManageModal()" aria-label="Close client manage modal"></button>
        <div class="theme-card relative w-full max-w-2xl overflow-hidden rounded-2xl">
            <div class="flex items-center justify-between border-b border-[rgba(164,141,120,.16)] px-5 py-4">
                <div>
                    <h2 class="text-lg font-semibold text-[var(--ink)]">Manage Client</h2>
                    <p id="manageClientMeta" class="text-xs text-[var(--muted)]"></p>
                </div>
                <button type="button" class="muted-button rounded-lg px-3 py-1.5 text-sm" onclick="closeClientManageModal()">Close</button>
            </div>

            <div class="grid gap-5 p-5 lg:grid-cols-[220px_minmax(0,1fr)]">
                <section class="rounded-2xl border border-[rgba(164,141,120,.16)] bg-white/70 p-4">
                    <h3 class="text-sm font-semibold text-[var(--ink)]">Photo</h3>
                    <div class="mt-4 flex justify-center">
                        <img id="managePhotoPreview" src="" alt="" class="hidden h-28 w-28 rounded-full object-cover ring-4 ring-[rgba(164,141,120,.18)]">
                        <span id="managePhotoFallback" class="flex h-28 w-28 items-center justify-center rounded-full bg-[rgba(164,141,120,.16)] text-3xl font-bold text-[var(--desert-rock)]"></span>
                    </div>

                    <form id="managePhotoForm" method="POST" enctype="multipart/form-data" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Replace photo</label>
                            <input name="photo" type="file" accept="image/png,image/jpeg,image/webp" class="theme-field px-3 py-2.5" required>
                        </div>
                        <button class="theme-button w-full rounded-xl px-4 py-2.5 text-sm font-semibold">Save Photo</button>
                    </form>

                    <form id="manageRemovePhotoForm" method="POST" class="mt-2 hidden">
                        @csrf
                        @method('DELETE')
                        <button class="w-full rounded-xl bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700">Remove Photo</button>
                    </form>
                </section>

                <section class="rounded-2xl border border-[rgba(164,141,120,.16)] bg-white/70 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 id="manageMembershipTitle" class="text-sm font-semibold text-[var(--ink)]">Membership</h3>
                            <p id="manageMembershipHint" class="mt-1 text-xs text-[var(--muted)]"></p>
                        </div>
                    </div>

                    <form id="manageMembershipForm" method="POST" action="{{ route('memberships.enroll') }}" class="mt-4 space-y-4">
                        @csrf
                        <input id="manageMembershipMethod" type="hidden" name="_method" value="PUT" disabled>
                        <input id="manage_membership_client_id" type="hidden" name="client_id">
                        <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Membership plan</label><select id="manage_membership_plan_id" name="membership_plan_id" class="theme-field px-3 py-2.5" required><option value="">Select plan</option>@foreach($plans as $plan)<option value="{{ $plan->id }}" data-price="{{ $plan->price }}">{{ $plan->name }}{{ $plan->is_active ? '' : ' (inactive)' }} - PHP {{ number_format($plan->price, 2) }}</option>@endforeach</select></div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Start date</label><input id="manage_membership_starts_at" name="starts_at" type="date" class="theme-field px-3 py-2.5" required></div>
                            <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">End date</label><input id="manage_membership_expires_at" name="expires_at" type="date" class="theme-field px-3 py-2.5" required></div>
                        </div>
                        <div id="manageMembershipStatusField" class="hidden">
                            <label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Membership action</label>
                            <div class="mb-2 grid gap-2 sm:grid-cols-3">
                                <button type="button" data-membership-status="active" class="membership-status-shortcut muted-button rounded-xl px-3 py-2 text-xs font-semibold">Reactivate</button>
                                <button type="button" data-membership-status="paused" class="membership-status-shortcut rounded-xl bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700 ring-1 ring-amber-100">Pause</button>
                                <button type="button" data-membership-status="cancelled" class="membership-status-shortcut rounded-xl bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 ring-1 ring-rose-100">Revoke</button>
                            </div>
                            <select id="manage_membership_status" name="status" class="theme-field px-3 py-2.5">
                                <option value="active">Active - benefits apply</option>
                                <option value="paused">Pause - keep record, stop benefits</option>
                                <option value="cancelled">Revoke / cancel membership</option>
                                <option value="expired">Mark as expired</option>
                            </select>
                            <p id="manageMembershipStatusHint" class="mt-1.5 text-xs text-[var(--muted)]"></p>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Amount paid</label><input id="manage_membership_price_paid" name="price_paid" type="number" min="0" step="0.01" class="theme-field px-3 py-2.5" required></div>
                            <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Payment method</label><select id="manage_membership_payment_method" name="payment_method" class="theme-field px-3 py-2.5" required><option value="">Select</option><option value="cash">Cash</option><option value="gcash">GCash</option><option value="card">Credit/Debit Card</option></select></div>
                        </div>
                        <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Notes <span class="font-normal">(optional)</span></label><textarea id="manage_membership_notes" name="notes" rows="2" class="theme-field resize-none px-3 py-2.5"></textarea></div>
                        <button id="manageMembershipSubmit" class="theme-button w-full rounded-xl px-4 py-2.5 text-sm font-semibold">Save Membership</button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</div>

<div id="planModal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="flex min-h-full items-center justify-center p-4">
        <button type="button" class="fixed inset-0 bg-black/45 backdrop-blur-sm" onclick="closePlanModal()" aria-label="Close plan modal"></button>
        <div class="theme-card relative w-full max-w-md overflow-hidden rounded-2xl">
            <div class="flex items-center justify-between border-b border-[rgba(164,141,120,.16)] px-5 py-4">
                <h2 id="planModalTitle" class="text-lg font-semibold text-[var(--ink)]">Add Plan</h2>
                <button type="button" class="muted-button rounded-lg px-3 py-1.5 text-sm" onclick="closePlanModal()">Close</button>
            </div>
            <form id="planForm" method="POST" action="{{ route('memberships.plans.store') }}" class="space-y-4 p-5">
                @csrf
                <input type="hidden" name="_method" id="planFormMethod" value="POST">
                <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Plan name</label><input id="plan_name" name="name" class="theme-field px-3 py-2.5" required></div>
                <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Description</label><textarea id="plan_description" name="description" rows="3" class="theme-field resize-none px-3 py-2.5"></textarea></div>
                <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Price</label><input id="plan_price" name="price" type="number" min="0" step="0.01" class="theme-field px-3 py-2.5" required></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Discount type</label><select id="plan_discount_type" name="discount_type" class="theme-field px-3 py-2.5"><option value="percent">Percentage</option><option value="fixed">Fixed amount</option></select></div>
                    <div><label class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Discount value</label><input id="plan_discount_value" name="discount_value" type="number" min="0" step="0.01" class="theme-field px-3 py-2.5" required></div>
                </div>
                <label class="flex items-center gap-2 text-sm font-semibold text-[var(--ink)]"><input id="plan_is_active" type="checkbox" name="is_active" value="1" class="accent-[var(--desert-rock)]" checked> Available</label>
                <button class="theme-button w-full rounded-xl px-4 py-2.5 text-sm font-semibold">Save Plan</button>
            </form>
        </div>
    </div>
</div>

<script>
@php
    $clientManageRecords = $clients->mapWithKeys(function ($client) {
        $activeMembership = $client->latestMembership;

        return [
            $client->id => [
                'id' => $client->id,
                'full_name' => $client->full_name,
                'contact_number' => $client->contact_number,
                'email' => $client->email,
                'photo_url' => $client->photo_url,
                'membership' => $activeMembership ? [
                    'id' => $activeMembership->id,
                    'membership_plan_id' => $activeMembership->membership_plan_id,
                    'plan_name' => $activeMembership->plan->name,
                    'starts_at' => $activeMembership->starts_at->toDateString(),
                    'expires_at' => $activeMembership->expires_at->toDateString(),
                    'status' => $activeMembership->status,
                    'price_paid' => (float) $activeMembership->price_paid,
                    'payment_method' => $activeMembership->payment_method,
                    'notes' => $activeMembership->notes,
                ] : null,
            ],
        ];
    })->all();
@endphp
const clientManageRecords = @js($clientManageRecords);

function lockMembershipBody(value) { document.body.style.overflow = value ? 'hidden' : ''; }
function openClientManageModal(client) {
    const membership = client.membership || null;
    document.getElementById('manageClientMeta').textContent = `${client.full_name} · ${client.contact_number}${client.email ? ` · ${client.email}` : ''}`;

    const photoPreview = document.getElementById('managePhotoPreview');
    const photoFallback = document.getElementById('managePhotoFallback');
    photoPreview.classList.toggle('hidden', !client.photo_url);
    photoFallback.classList.toggle('hidden', Boolean(client.photo_url));
    photoPreview.src = client.photo_url || '';
    photoFallback.textContent = client.full_name.slice(0, 1).toUpperCase();
    document.getElementById('managePhotoForm').action = `/clients/${client.id}/photo`;
    const removePhotoForm = document.getElementById('manageRemovePhotoForm');
    removePhotoForm.action = `/clients/${client.id}/photo`;
    removePhotoForm.classList.toggle('hidden', !client.photo_url);

    const method = document.getElementById('manageMembershipMethod');
    document.getElementById('manage_membership_client_id').value = client.id;
    document.getElementById('manage_membership_plan_id').value = membership?.membership_plan_id || '';
    document.getElementById('manage_membership_starts_at').value = membership?.starts_at || new Date().toISOString().slice(0, 10);
    document.getElementById('manage_membership_expires_at').value = membership?.expires_at || '';
    document.getElementById('manage_membership_status').value = membership?.status || 'active';
    document.getElementById('manage_membership_price_paid').value = membership ? Number(membership.price_paid || 0).toFixed(2) : '';
    document.getElementById('manage_membership_payment_method').value = membership?.payment_method || '';
    document.getElementById('manage_membership_notes').value = membership?.notes || '';
    document.getElementById('manageMembershipStatusField').classList.toggle('hidden', !membership);
    updateMembershipStatusHint();

    if (membership) {
        document.getElementById('manageMembershipForm').action = `/memberships/${membership.id}`;
        method.disabled = false;
        document.getElementById('manageMembershipTitle').textContent = 'Edit Membership';
        document.getElementById('manageMembershipHint').textContent = `Current plan: ${membership.plan_name}`;
        document.getElementById('manageMembershipSubmit').textContent = 'Save Membership Changes';
    } else {
        document.getElementById('manageMembershipForm').action = `{{ route('memberships.enroll') }}`;
        method.disabled = true;
        document.getElementById('manageMembershipTitle').textContent = 'Avail Membership';
        document.getElementById('manageMembershipHint').textContent = 'No active membership. Select a plan and validity dates.';
        document.getElementById('manageMembershipSubmit').textContent = 'Activate Membership';
    }

    document.getElementById('clientManageModal').classList.remove('hidden');
    lockMembershipBody(true);
}
function closeClientManageModal() { document.getElementById('clientManageModal').classList.add('hidden'); lockMembershipBody(false); }
function openPlanModal(plan = null) {
    document.getElementById('planModal').classList.remove('hidden');
    lockMembershipBody(true);
    document.getElementById('planModalTitle').textContent = plan ? 'Edit Plan' : 'Add Plan';
    document.getElementById('planForm').action = plan ? `/memberships/plans/${plan.id}` : `{{ route('memberships.plans.store') }}`;
    document.getElementById('planFormMethod').value = plan ? 'PUT' : 'POST';
    document.getElementById('plan_name').value = plan?.name || '';
    document.getElementById('plan_description').value = plan?.description || '';
    document.getElementById('plan_price').value = plan?.price || '';
    document.getElementById('plan_discount_type').value = plan?.discount_type || 'percent';
    document.getElementById('plan_discount_value').value = plan?.discount_value || '';
    document.getElementById('plan_is_active').checked = plan ? Boolean(plan.is_active) : true;
}
function closePlanModal() { document.getElementById('planModal').classList.add('hidden'); lockMembershipBody(false); }
function updateMembershipStatusHint() {
    const status = document.getElementById('manage_membership_status')?.value;
    const hint = document.getElementById('manageMembershipStatusHint');
    if (!hint) return;
    hint.textContent = {
        active: 'Membership benefits and payment discounts will apply within the selected dates.',
        paused: 'Membership record stays saved, but benefits and payment discounts will not apply.',
        cancelled: 'Membership is revoked/cancelled and will no longer apply.',
        expired: 'Membership is marked expired and will no longer apply.',
    }[status] || '';
}
document.getElementById('manage_membership_status')?.addEventListener('change', updateMembershipStatusHint);
document.querySelectorAll('.membership-status-shortcut').forEach((button) => {
    button.addEventListener('click', () => {
        document.getElementById('manage_membership_status').value = button.dataset.membershipStatus;
        updateMembershipStatusHint();
    });
});
document.querySelectorAll('.manage-client-btn').forEach((button) => {
    button.addEventListener('click', () => {
        const client = clientManageRecords[button.dataset.clientId];
        if (client) openClientManageModal(client);
    });
});
document.getElementById('manage_membership_plan_id')?.addEventListener('change', function () {
    if (!document.getElementById('manageMembershipMethod').disabled) return;
    document.getElementById('manage_membership_price_paid').value = this.selectedOptions[0]?.dataset.price || '';
});
</script>
@endsection
