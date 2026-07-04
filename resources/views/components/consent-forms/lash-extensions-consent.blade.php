<section data-consent-form="lash-extensions-consent" class="mt-4 hidden overflow-hidden rounded-2xl border border-rose-100 bg-[#fffdfc] shadow-sm">
    <header class="border-b border-rose-100 bg-rose-50/60 px-5 py-6 text-center">
        <img src="{{ asset('images/martinis-logo.png') }}" alt="Martinis & Manicures" class="mx-auto h-16 w-auto object-contain">
        <h3 class="mt-4 text-xl font-bold uppercase tracking-wide text-[#d69cab]">Lash Extensions Consent &amp; Waiver</h3>
        <p class="mt-2 text-xs font-semibold text-[var(--muted)]">Date: {{ now()->format('F j, Y') }}</p>
    </header>
    <div class="space-y-5 p-5 sm:p-8">
        <label class="block text-xs font-semibold text-[var(--muted)]">Full Name<input id="lashClientName" name="lash_client_name" class="theme-field mt-1.5 px-3 py-2.5" required></label>
        <div class="space-y-3 rounded-xl border border-rose-100 bg-white p-4 text-sm leading-6 text-[var(--ink)]">
            <p>I understand that lash extension application involves the use of adhesive products near the eyes which may cause irritation, redness, tearing, allergic reaction, or sensitivity.</p>
            <p>I also understand that results may vary depending on my natural lashes, and there is a possibility of lash shedding, uneven retention, or damage if aftercare is not followed properly.</p>
            <p>I confirm that I have no known eye infections or allergies that would prevent me from receiving this service, and I agree to follow all aftercare instructions provided.</p>
            <p>I release Martinis and Manicures and its staff from any liability for reactions, irritation, or lash retention results.</p>
        </div>
        <label class="flex items-start gap-2 rounded-xl bg-rose-50/60 p-4 text-sm font-semibold text-[var(--ink)]"><input id="lashAcknowledged" name="lash_acknowledged" value="1" type="checkbox" class="mt-0.5 accent-[#c98fa0]" required><span>I have read, understood, and agree to this consent and waiver.</span></label>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-rose-100 p-3"><p class="text-xs font-semibold text-[var(--muted)]">Client Signature</p><p class="mt-1 text-sm">Sign using the signature pad below.</p></div>
            <label class="text-xs font-semibold text-[var(--muted)]">Staff Name / Signature<input id="lashStaffSignature" name="lash_staff_signature" class="theme-field mt-1.5 px-3 py-2.5" required></label>
        </div>
    </div>
</section>
