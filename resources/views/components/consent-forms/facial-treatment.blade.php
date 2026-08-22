<section data-consent-form="facial-treatment" class="mt-4 hidden overflow-hidden rounded-2xl border border-rose-100 bg-[#fffdfc] shadow-sm">
    <header class="border-b border-rose-100 bg-gradient-to-b from-rose-50/70 to-white px-5 py-6 text-center sm:px-8">
        <img src="{{ asset('images/martinis-logo.png') }}" alt="Martinis &amp; Manicures" class="mx-auto h-16 w-auto object-contain sm:h-20">
        <h3 class="mt-4 text-xl font-bold uppercase tracking-wide text-[#d69cab] sm:text-2xl">Facial Treatment Consent Form</h3>
        <div class="mt-3 flex justify-center text-xs text-[var(--muted)]">
            <span class="rounded-full border border-rose-100 bg-white px-3 py-1.5 font-semibold">Date: {{ now()->format('F j, Y') }}</span>
        </div>
    </header>

    <div class="space-y-6 p-5 sm:p-8">
        <section>
            <h4 class="border-b border-rose-100 pb-2 text-base font-bold text-[var(--ink)]">Client Information</h4>
            <p class="mt-2 text-xs text-[var(--muted)]">Saved details are filled automatically. Please complete or correct any missing information.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="text-xs font-semibold text-[var(--muted)]">Full Name<input id="storeConsentFullName" class="theme-field mt-1.5 px-3 py-2.5" required></label>
                <label class="text-xs font-semibold text-[var(--muted)]">Date of Birth<input id="storeConsentDob" type="date" max="{{ now()->subDay()->toDateString() }}" class="theme-field mt-1.5 px-3 py-2.5"></label>
                <label class="text-xs font-semibold text-[var(--muted)]">Contact Number<input id="storeConsentContact" type="tel" class="theme-field mt-1.5 px-3 py-2.5" required></label>
                <label class="text-xs font-semibold text-[var(--muted)]">Email Address <span class="font-normal">(optional)</span><input id="storeConsentEmail" type="email" class="theme-field mt-1.5 px-3 py-2.5"></label>
                <label class="text-xs font-semibold text-[var(--muted)] sm:col-span-2">Emergency Contact <span class="font-normal">(optional)</span><input id="storeConsentEmergency" class="theme-field mt-1.5 px-3 py-2.5" placeholder="Name and contact number"></label>
            </div>
        </section>

        <section>
            <h4 class="border-b border-rose-100 pb-2 text-base font-bold text-[var(--ink)]">Medical &amp; Skin History</h4>
            <div class="mt-4 divide-y divide-rose-50 rounded-xl border border-rose-100 bg-white px-4">
                @foreach(['pregnant_or_breastfeeding' => 'Are you pregnant or breastfeeding?', 'allergies' => 'Do you have any allergies?', 'uses_prescription_skincare' => 'Are you currently using Retinol, Accutane, or prescription skincare?', 'skin_conditions' => 'Do you have any skin conditions?', 'recent_facial_procedures' => 'Have you had recent facial treatments, peels, or laser procedures?'] as $key => $label)
                    <fieldset class="flex flex-col gap-2 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <legend class="text-sm font-semibold text-[var(--ink)] sm:float-left">{{ $label }}</legend>
                        <div class="flex gap-5 text-sm">
                            <label class="flex items-center gap-2"><input type="radio" name="intake_{{ $key }}" value="1" class="accent-[#c98fa0]"> Yes</label>
                            <label class="flex items-center gap-2"><input type="radio" name="intake_{{ $key }}" value="0" class="accent-[#c98fa0]"> No</label>
                        </div>
                    </fieldset>
                @endforeach
            </div>
            <label class="mt-4 block text-xs font-semibold text-[var(--muted)]">Details<textarea id="storeConsentDetails" rows="3" class="theme-field mt-1.5 resize-y px-3 py-2.5" placeholder="Please explain allergies, skin conditions, medication, or recent procedures"></textarea></label>
        </section>

        <section class="rounded-xl border border-rose-100 bg-rose-50/40 p-4 sm:p-5">
            <h4 class="text-base font-bold text-[var(--ink)]">Consent &amp; Acknowledgement</h4>
            <p class="mt-3 text-sm leading-6 text-[var(--ink)]">
                I voluntarily consent to receive facial and skincare treatments at Martinis &amp; Manicures. I understand that results may vary and that no guarantees have been made regarding treatment outcomes. I confirm that I have disclosed all relevant medical information and agree to follow all aftercare instructions.
            </p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg bg-white px-3 py-2.5"><span class="block text-[10px] font-bold uppercase tracking-wide text-[var(--muted)]">Treatment Selected</span><strong id="storeConsentTreatment" class="mt-1 block text-sm text-[var(--ink)]">Selected facial service</strong></div>
                <div class="rounded-lg bg-white px-3 py-2.5"><span class="block text-[10px] font-bold uppercase tracking-wide text-[var(--muted)]">Date</span><strong class="mt-1 block text-sm text-[var(--ink)]">{{ now()->format('F j, Y') }}</strong></div>
            </div>
            <p class="mt-4 text-xs text-[var(--muted)]">The client signature is collected below this form.</p>
        </section>
    </div>
</section>
