<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} | Service Catalog</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root { --ink:#4d4037; --muted:#786a60; --desert-rock:#a48d78; --soft-sandstone:#e6dac8; --creamed-oat:#f4f1ea; --feather-white:#faf9f6; }
        body { background:linear-gradient(180deg,#faf9f6,#f4f1ea); color:var(--ink); }
        .catalog-card { background:rgba(250,249,246,.94); border:1px solid rgba(164,141,120,.22); box-shadow:0 14px 36px rgba(77,64,55,.07); }
        .catalog-card[data-selected="true"] { border-color:var(--desert-rock); box-shadow:0 0 0 3px rgba(164,141,120,.16),0 14px 36px rgba(77,64,55,.09); }
        .primary-button { background:var(--desert-rock); color:white; }
        .primary-button:hover { background:#8f7663; }
        .category-filter[aria-pressed="true"] { background:var(--desert-rock); border-color:var(--desert-rock); color:white; }
        .booking-mode[aria-pressed="true"] { background:var(--desert-rock); border-color:var(--desert-rock); color:white; }
    </style>
</head>
<body class="min-h-screen pb-32 lg:pb-28">
    <header class="sticky top-0 z-40 border-b border-[var(--soft-sandstone)]/60 bg-[var(--feather-white)]/90 backdrop-blur-xl">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-10">
            <a href="{{ route('welcome') }}" aria-label="Back to home"><img src="{{ asset('images/martinis-logo.png') }}" alt="Martinis and Manicures" class="h-10 w-auto sm:h-12"></a>
            <div class="flex items-center gap-2">
                <a href="{{ route('welcome') }}" class="hidden rounded-full px-4 py-2 text-sm font-semibold text-[var(--ink)] hover:bg-[var(--creamed-oat)] sm:inline-flex">Back home</a>
                <button type="button" data-open-cart class="rounded-full border border-[var(--soft-sandstone)] bg-white px-4 py-2 text-sm font-bold">View <span data-cart-count>0</span> selected</button>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-10">
        <div class="max-w-3xl">
            <p class="text-xs font-bold uppercase tracking-[.25em] text-[var(--desert-rock)]">Service catalog</p>
            <h1 class="mt-3 text-3xl font-light leading-tight sm:text-5xl">Choose now. Book when you’re ready.</h1>
            <p class="mt-4 text-sm leading-7 text-[var(--muted)] sm:text-base">Add treatments to your booking tray and keep browsing. Your choices stay saved on this device.</p>
        </div>

        <section class="mt-7 rounded-3xl border border-[var(--soft-sandstone)]/60 bg-white/65 p-4 sm:p-5" aria-labelledby="bookingForTitle">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div><h2 id="bookingForTitle" class="text-sm font-semibold">Who are you booking for?</h2><p class="mt-1 text-xs text-[var(--muted)]">Each group member can keep a different set of services.</p></div>
                <div class="grid grid-cols-2 gap-2 sm:w-80">
                    <button type="button" data-booking-mode="solo" class="booking-mode rounded-2xl border border-[var(--soft-sandstone)] px-4 py-3 text-sm font-bold" aria-pressed="true">Solo</button>
                    <button type="button" data-booking-mode="group" class="booking-mode rounded-2xl border border-[var(--soft-sandstone)] px-4 py-3 text-sm font-bold" aria-pressed="false">Group</button>
                </div>
            </div>
            <div id="groupBookingControls" class="mt-5 hidden border-t border-[var(--soft-sandstone)]/60 pt-5">
                <div class="flex items-center justify-between gap-3"><p class="text-xs font-bold uppercase tracking-[.18em] text-[var(--muted)]">Select a client</p><button type="button" id="addGroupClient" class="rounded-full border border-[var(--desert-rock)]/40 px-4 py-2 text-xs font-bold text-[var(--desert-rock)]">+ Add client</button></div>
                <div id="participantTabs" class="mt-3 flex gap-2 overflow-x-auto pb-2"></div>
                <label id="participantNameField" class="mt-3 hidden max-w-md"><span class="mb-1.5 block text-xs font-semibold text-[var(--muted)]">Client name</span><input id="participantName" type="text" class="min-h-11 w-full rounded-xl border border-[var(--soft-sandstone)] bg-white px-3 text-sm outline-none focus:border-[var(--desert-rock)]" placeholder="Enter group member's name"></label>
            </div>
        </section>

        <div class="mt-8 grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
            <label class="relative block"><span class="sr-only">Search services</span><input id="catalogSearch" type="search" placeholder="Search services or categories" class="min-h-12 w-full rounded-2xl border border-[var(--soft-sandstone)] bg-white/80 px-4 text-sm outline-none focus:border-[var(--desert-rock)] focus:ring-4 focus:ring-[var(--desert-rock)]/15"></label>
            <button type="button" id="clearCatalogCart" class="min-h-12 rounded-2xl border border-[var(--soft-sandstone)] bg-white/70 px-5 text-sm font-semibold hover:bg-white">Clear selections</button>
        </div>

        <div class="mt-5 flex gap-2 overflow-x-auto pb-2" aria-label="Service categories">
            <button type="button" class="category-filter shrink-0 rounded-full border border-[var(--soft-sandstone)] bg-white px-4 py-2 text-xs font-semibold" data-category="all" aria-pressed="true">All services</button>
            @foreach($services->pluck('category')->filter()->unique() as $category)
                <button type="button" class="category-filter shrink-0 rounded-full border border-[var(--soft-sandstone)] bg-white px-4 py-2 text-xs font-semibold" data-category="{{ $category }}" aria-pressed="false">{{ $category }}</button>
            @endforeach
        </div>

        @php
            $catalogImages = ['image0.jpeg','image1.jpeg','image2.jpeg','image6.jpeg','image8.jpeg','image9.jpeg','image10.jpeg','image11.jpeg','image12.jpeg','image14.jpeg'];
            $catalogServiceRecords = $services->map(fn ($service) => [
                'id' => (string) $service->id,
                'name' => $service->name,
                'price' => (float) $service->price,
                'category' => $service->category,
                'session_count' => (int) $service->session_count,
            ])->values();
        @endphp
        <div id="catalogGrid" class="mt-7 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($services as $service)
                <article id="service-{{ $service->id }}" class="catalog-card flex min-w-0 scroll-mt-28 flex-col overflow-hidden rounded-3xl" data-service-card data-id="{{ $service->id }}" data-name="{{ Str::lower($service->name) }}" data-category="{{ $service->category }}" data-price="{{ $service->price }}" data-session-count="{{ $service->session_count }}">
                    <img src="{{ asset('images/'.$catalogImages[$loop->index % count($catalogImages)]) }}" alt="{{ $service->name }}" loading="lazy" class="h-40 w-full object-cover sm:h-44">
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="text-[10px] font-bold uppercase tracking-[.18em] text-[var(--desert-rock)]">{{ $service->category }}</p><h2 class="mt-1 break-words text-lg font-semibold">{{ $service->name }}</h2></div><strong class="shrink-0 text-sm text-[var(--desert-rock)]">&#8369;{{ number_format($service->price, 2) }}</strong></div>
                        <p class="mt-3 line-clamp-2 text-sm leading-6 text-[var(--muted)]">{{ $service->description ?: 'A carefully selected treatment from our service menu.' }}</p>
                        <div class="mt-3 flex flex-wrap gap-2 text-xs text-[var(--muted)]"><span class="rounded-full bg-[var(--creamed-oat)] px-2.5 py-1">{{ $service->duration ? $service->duration.' minutes' : 'Flexible duration' }}</span>@if($service->session_count > 1)<span class="rounded-full bg-violet-50 px-2.5 py-1 text-violet-700">{{ $service->session_count }} sessions</span>@endif @if($service->requires_consent)<span class="rounded-full bg-amber-50 px-2.5 py-1 text-amber-700">Consent required</span>@endif</div>
                        <button type="button" data-add-service class="primary-button mt-5 min-h-12 w-full rounded-2xl px-4 py-3 text-sm font-bold transition">Add to booking</button>
                    </div>
                </article>
            @endforeach
        </div>
        <div id="catalogEmpty" class="mt-8 hidden rounded-2xl border border-[var(--soft-sandstone)] bg-white/60 px-5 py-12 text-center text-sm text-[var(--muted)]">No services match your search.</div>
    </main>

    <aside id="catalogCart" class="fixed inset-y-0 right-0 z-50 hidden w-full max-w-md overflow-y-auto border-l border-[var(--soft-sandstone)] bg-[var(--feather-white)] p-5 shadow-2xl sm:p-6" aria-label="Booking tray">
        <div class="flex items-center justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[.2em] text-[var(--desert-rock)]">Booking tray</p><h2 class="mt-1 text-2xl font-semibold">Your services</h2></div><button type="button" data-close-cart class="rounded-full border border-[var(--soft-sandstone)] px-4 py-2 text-sm font-semibold">Close</button></div>
        <div id="cartItems" class="mt-6 space-y-3"></div>
        <div class="mt-6 border-t border-[var(--soft-sandstone)] pt-5"><div class="flex justify-between gap-4"><span class="font-semibold">Current client total</span><strong id="cartTotal" class="text-[var(--desert-rock)]">PHP 0.00</strong></div><a href="{{ route('welcome') }}?from=catalog#book" data-continue-booking class="primary-button mt-5 flex min-h-12 items-center justify-center rounded-2xl px-5 py-3 text-sm font-bold">Continue to booking</a><p class="mt-3 text-center text-xs text-[var(--muted)]">You can adjust your choices before confirming.</p></div>
    </aside>
    <button id="cartBackdrop" type="button" class="fixed inset-0 z-40 hidden bg-black/40 backdrop-blur-sm" aria-label="Close booking tray"></button>

    <div class="fixed inset-x-3 bottom-3 z-30 rounded-2xl border border-[var(--soft-sandstone)] bg-[var(--feather-white)]/95 p-3 shadow-2xl backdrop-blur lg:left-auto lg:right-6 lg:w-[430px]">
        <div class="flex items-center justify-between gap-3">
            <button type="button" data-open-cart class="min-w-0 flex-1 text-left"><strong class="block truncate text-sm"><span data-cart-count>0</span> service(s) selected</strong><span id="bottomCartTotal" class="mt-0.5 block text-xs text-[var(--muted)]">PHP 0.00 estimated</span></button>
            <div class="flex shrink-0 gap-2"><button type="button" data-open-cart class="min-h-11 rounded-xl border border-[var(--soft-sandstone)] bg-white px-3 text-xs font-bold">View</button><a href="{{ route('welcome') }}?from=catalog#book" data-continue-booking class="primary-button inline-flex min-h-11 items-center rounded-xl px-4 text-xs font-bold">Continue</a></div>
        </div>
    </div>

    <script>
        const cartKey = 'martinis_service_cart';
        const draftKey = 'martinis_booking_draft';
        const serviceRecords = @json($catalogServiceRecords);
        let storedDraft;
        try { storedDraft = JSON.parse(localStorage.getItem(draftKey) || 'null'); } catch (_) { storedDraft = null; }
        let bookingMode = storedDraft?.mode === 'group' ? 'group' : 'solo';
        let participants = Array.isArray(storedDraft?.participants) && storedDraft.participants.length
            ? storedDraft.participants.slice(0, 10).map((participant, index) => ({ name: String(participant.name || (index === 0 ? 'Primary client' : `Client ${index + 1}`)), service_ids: (participant.service_ids || []).map(String).filter(id => serviceRecords.some(service => service.id === id)) }))
            : [{ name: 'Primary client', service_ids: JSON.parse(localStorage.getItem(cartKey) || '[]').map(String).filter(id => serviceRecords.some(service => service.id === id)) }];
        if (bookingMode === 'solo') participants = [participants[0]];
        let activeParticipant = 0;
        let cart = [...participants[0].service_ids];
        let activeCategory = new URLSearchParams(location.search).get('category') || 'all';
        const money = value => `PHP ${Number(value || 0).toFixed(2)}`;

        function saveCart() {
            participants[activeParticipant].service_ids = [...cart];
            localStorage.setItem(cartKey, JSON.stringify(participants[0].service_ids));
            localStorage.setItem(draftKey, JSON.stringify({ mode: bookingMode, participants }));
            renderCart(); renderParticipants();
        }
        function toggleService(id) {
            const service = serviceRecords.find(item => item.id === id); if (!service) return;
            if (cart.includes(id)) cart = cart.filter(item => item !== id);
            else if (service.session_count > 1) { bookingMode = 'solo'; participants = [participants[0]]; activeParticipant = 0; cart = [id]; }
            else { cart = cart.filter(item => Number(serviceRecords.find(record => record.id === item)?.session_count || 1) <= 1); cart.push(id); }
            saveCart();
        }
        function renderCart() {
            const selected = serviceRecords.filter(service => cart.includes(service.id));
            const total = selected.reduce((sum, service) => sum + service.price, 0);
            const allSelected = participants.flatMap(participant => participant.service_ids);
            const allTotal = participants.reduce((sum, participant) => sum + serviceRecords.filter(service => participant.service_ids.includes(service.id)).reduce((clientSum, service) => clientSum + service.price, 0), 0);
            document.querySelectorAll('[data-cart-count]').forEach(node => node.textContent = allSelected.length);
            document.getElementById('cartTotal').textContent = money(total);
            document.getElementById('bottomCartTotal').textContent = `${money(allTotal)} estimated total`;
            document.querySelectorAll('[data-continue-booking]').forEach(link => { const disabled=allSelected.length===0; link.classList.toggle('pointer-events-none',disabled); link.classList.toggle('opacity-40',disabled); link.setAttribute('aria-disabled',disabled?'true':'false'); });
            document.getElementById('cartItems').innerHTML = selected.length ? selected.map(service => `<div class="flex items-start justify-between gap-3 rounded-2xl border border-[var(--soft-sandstone)] bg-white p-4"><div class="min-w-0"><strong class="block text-sm">${escapeHtml(service.name)}</strong><span class="mt-1 block text-xs text-[var(--muted)]">${escapeHtml(service.category)} · ${money(service.price)}</span></div><button type="button" data-remove-service="${service.id}" class="shrink-0 text-xs font-bold text-rose-700">Remove</button></div>`).join('') : '<p class="rounded-2xl bg-[var(--creamed-oat)] p-5 text-center text-sm text-[var(--muted)]">Your booking tray is empty. Add a service and keep browsing.</p>';
            document.querySelectorAll('[data-service-card]').forEach(card => { const selectedState=cart.includes(card.dataset.id); card.dataset.selected=selectedState; const button=card.querySelector('[data-add-service]'); button.textContent=selectedState?'Added · Remove':'Add to booking'; });
        }
        function selectParticipant(index) { participants[activeParticipant].service_ids=[...cart]; activeParticipant=Math.max(0,Math.min(index,participants.length-1)); cart=[...participants[activeParticipant].service_ids]; renderCart(); renderParticipants(); }
        function renderParticipants() {
            document.querySelectorAll('.booking-mode').forEach(button => button.setAttribute('aria-pressed', button.dataset.bookingMode === bookingMode ? 'true' : 'false'));
            document.getElementById('groupBookingControls').classList.toggle('hidden', bookingMode !== 'group');
            const tabs=document.getElementById('participantTabs');
            tabs.innerHTML=participants.map((participant,index)=>`<button type="button" data-participant-index="${index}" class="shrink-0 rounded-full border px-4 py-2 text-xs font-bold ${index===activeParticipant?'border-[var(--desert-rock)] bg-[var(--desert-rock)] text-white':'border-[var(--soft-sandstone)] bg-white'}">${escapeHtml(index===0?'Primary client':participant.name||`Client ${index+1}`)} · ${participant.service_ids.length}</button>`).join('');
            tabs.querySelectorAll('[data-participant-index]').forEach(button=>button.addEventListener('click',()=>selectParticipant(Number(button.dataset.participantIndex))));
            const nameField=document.getElementById('participantNameField'); nameField.classList.toggle('hidden', activeParticipant===0); document.getElementById('participantName').value=activeParticipant===0?'':participants[activeParticipant].name;
        }
        function escapeHtml(value) { return String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char])); }
        function filterCatalog() { const query=document.getElementById('catalogSearch').value.trim().toLowerCase(); let shown=0; document.querySelectorAll('[data-service-card]').forEach(card=>{ const visible=(activeCategory==='all'||card.dataset.category===activeCategory)&&(!query||`${card.dataset.name} ${card.dataset.category.toLowerCase()}`.includes(query)); card.classList.toggle('hidden',!visible); if(visible) shown++; }); document.getElementById('catalogEmpty').classList.toggle('hidden',shown>0); }
        function openCart(){ document.getElementById('catalogCart').classList.remove('hidden'); document.getElementById('cartBackdrop').classList.remove('hidden'); document.body.style.overflow='hidden'; }
        function closeCart(){ document.getElementById('catalogCart').classList.add('hidden'); document.getElementById('cartBackdrop').classList.add('hidden'); document.body.style.overflow=''; }
        document.querySelectorAll('[data-add-service]').forEach(button=>button.addEventListener('click',()=>toggleService(button.closest('[data-service-card]').dataset.id)));
        document.getElementById('cartItems').addEventListener('click',event=>{ const button=event.target.closest('[data-remove-service]'); if(button) toggleService(button.dataset.removeService); });
        document.querySelectorAll('[data-open-cart]').forEach(button=>button.addEventListener('click',openCart)); document.querySelectorAll('[data-close-cart]').forEach(button=>button.addEventListener('click',closeCart)); document.getElementById('cartBackdrop').addEventListener('click',closeCart);
        document.getElementById('clearCatalogCart').addEventListener('click',()=>{cart=[];saveCart();}); document.getElementById('catalogSearch').addEventListener('input',filterCatalog);
        document.querySelectorAll('.booking-mode').forEach(button=>button.addEventListener('click',()=>{ const next=button.dataset.bookingMode; if(next===bookingMode)return; participants[activeParticipant].service_ids=[...cart]; bookingMode=next; if(next==='solo'){participants=[participants[0]];activeParticipant=0;} else if(participants.length===1){participants.push({name:'Client 2',service_ids:[]});activeParticipant=1;} cart=[...participants[activeParticipant].service_ids];saveCart(); }));
        document.getElementById('addGroupClient').addEventListener('click',()=>{ if(participants.length>=10)return; participants[activeParticipant].service_ids=[...cart]; participants.push({name:`Client ${participants.length+1}`,service_ids:[]}); activeParticipant=participants.length-1; cart=[];saveCart(); });
        document.getElementById('participantName').addEventListener('input',event=>{ if(activeParticipant===0)return; participants[activeParticipant].name=event.target.value; localStorage.setItem(draftKey,JSON.stringify({mode:bookingMode,participants})); renderParticipants(); document.getElementById('participantName').focus(); });
        document.querySelectorAll('.category-filter').forEach(button=>{ if(button.dataset.category===activeCategory) button.setAttribute('aria-pressed','true'); else button.setAttribute('aria-pressed','false'); button.addEventListener('click',()=>{activeCategory=button.dataset.category;document.querySelectorAll('.category-filter').forEach(item=>item.setAttribute('aria-pressed',item===button?'true':'false'));filterCatalog();}); });
        filterCatalog(); renderCart(); renderParticipants();
    </script>
</body>
</html>
