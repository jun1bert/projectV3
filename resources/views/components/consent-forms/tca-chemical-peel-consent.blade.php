<section data-consent-form="tca-chemical-peel-consent" class="mt-4 hidden overflow-hidden rounded-2xl border border-rose-100 bg-[#fffdfc] shadow-sm">
    <header class="border-b border-rose-100 bg-rose-50/60 p-6 text-center">
        <img src="{{ asset('images/martinis-logo.png') }}" alt="Martinis & Manicures" class="mx-auto h-16 w-auto">
        <h3 class="mt-4 text-xl font-bold uppercase tracking-wide text-[#d69cab]">TCA Chemical Peel Consent Form</h3>
        <p class="mt-2 text-xs font-semibold text-[var(--muted)]">Date: {{ now()->format('F j, Y') }}</p>
    </header>
    <div class="space-y-6 p-5 sm:p-8">
        <section>
            <h4 class="border-b border-rose-100 pb-2 font-bold text-[var(--ink)]">Client Information</h4>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="text-xs font-semibold text-[var(--muted)]">Full Name<input id="tcaClientName" name="tca_client_name" class="theme-field mt-1.5 px-3 py-2.5" required></label>
                <label class="text-xs font-semibold text-[var(--muted)]">Contact Number<input id="tcaContact" name="tca_contact" type="tel" class="theme-field mt-1.5 px-3 py-2.5" required></label>
                <label class="text-xs font-semibold text-[var(--muted)]">Age<input name="tca_age" type="number" min="1" max="120" class="theme-field mt-1.5 px-3 py-2.5" required></label>
                <label class="text-xs font-semibold text-[var(--muted)]">Email Address <span class="font-normal">(optional)</span><input name="tca_email" type="email" class="theme-field mt-1.5 px-3 py-2.5"></label>
            </div>
        </section>
        <section>
            <h4 class="font-bold text-[var(--ink)]">Treatment Area</h4>
            <div class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                @foreach(['Face', 'Underarms (UA)', 'Groin Area', 'Buttocks', 'Neck & Nape', 'Arms', 'Legs', 'Full Body'] as $area)
                    <label class="flex items-start gap-2"><input type="checkbox" name="tca_treatment_areas[]" value="{{ $area }}" class="mt-0.5 accent-[#c98fa0]"> <span>{{ $area }}</span></label>
                @endforeach
                <label class="sm:col-span-2">Other: <input name="tca_treatment_other" class="border-b border-rose-200 bg-transparent outline-none"></label>
            </div>
        </section>
        <section class="space-y-4 rounded-xl border border-rose-100 bg-white p-4 text-sm leading-6 text-[var(--ink)]">
            <p>I understand that a TCA chemical peel involves applying trichloroacetic acid to the skin to improve skin texture, pigmentation, and overall appearance. I understand that temporary redness, stinging, dryness, peeling, swelling, and sensitivity may occur.</p>
            <p>I acknowledge the potential risks, including chemical burns, infection, scarring, hyperpigmentation or hypopigmentation, and other skin reactions. I agree to follow all pre- and post-treatment instructions and understand that results vary and cannot be guaranteed.</p>
            <p>By signing below, I confirm that I have disclosed relevant medical conditions, medications, allergies, and skin concerns, and that I have had the opportunity to ask questions before consenting to treatment.</p>
        </section>
        <section>
            <h4 class="font-bold text-[var(--ink)]">Health Disclosure</h4>
            <label class="mt-2 block text-xs font-semibold text-[var(--muted)]">Relevant conditions, medications, allergies, or skin concerns <span class="font-normal">(optional)</span><textarea name="tca_health_disclosure" rows="3" class="theme-field mt-1.5 resize-y px-3 py-2.5" placeholder="Write any details shared by the client"></textarea></label>
        </section>
        <label class="flex items-start gap-2 rounded-xl bg-rose-50/60 p-4 text-sm font-semibold text-[var(--ink)]">
            <input id="tcaAcknowledged" name="tca_acknowledged" value="1" type="checkbox" required class="mt-0.5 accent-[#c98fa0]">
            <span>I have read, understood, and agree to this TCA Chemical Peel consent form.</span>
        </label>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-rose-100 p-3">
                <p class="text-xs font-semibold text-[var(--muted)]">Client Signature</p>
                <p class="mt-1 text-sm text-[var(--ink)]">Sign using the signature pad below.</p>
            </div>
            <label class="text-xs font-semibold text-[var(--muted)]">Staff Signature / Name<input id="tcaStaffSignature" name="tca_staff_signature" class="theme-field mt-1.5 px-3 py-2.5" required></label>
        </div>
    </div>
</section>
