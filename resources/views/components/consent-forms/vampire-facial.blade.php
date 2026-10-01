<section data-consent-form="vampire-facial" class="mt-4 hidden overflow-hidden rounded-2xl border border-rose-100 bg-[#fffdfc] shadow-sm">
    <header class="border-b border-rose-100 bg-gradient-to-b from-rose-50/70 to-white px-5 py-6 text-center sm:px-8">
        <img src="{{ asset('images/martinis-logo.png') }}" alt="Martinis &amp; Manicures" class="mx-auto h-16 w-auto object-contain sm:h-20">

        <h3 class="mt-4 text-xl font-bold uppercase tracking-wide text-[#d69cab] sm:text-2xl">
            Vampire Facial
        </h3>

        <p class="mt-1 text-sm font-semibold uppercase tracking-wide text-[var(--ink)]">
            Platelet-Rich Plasma (PRP) Microneedling
        </p>

        <p class="mt-2 text-xs text-[var(--muted)]">
            E-Waiver / Informed Consent Form
        </p>

        <div class="mt-3 flex justify-center text-xs text-[var(--muted)]">
            <span class="rounded-full border border-rose-100 bg-white px-3 py-1.5 font-semibold">
                Date: {{ now()->format('F j, Y') }}
            </span>
        </div>
    </header>

    <div class="space-y-6 p-5 sm:p-8">

        <section>
            <p class="text-sm leading-6 text-[var(--ink)]">
                Please read this form carefully. It contains important information about the Vampire Facial
                (PRP Microneedling) procedure, including potential benefits, risks, and alternatives.
                Please ask any questions before signing.
            </p>
        </section>

        <section>
            <h4 class="border-b border-rose-100 pb-2 text-base font-bold text-[var(--ink)]">
                1. About the Procedure
            </h4>

            <p class="mt-3 text-sm leading-6 text-[var(--ink)]">
                The Vampire Facial is a cosmetic procedure that uses your own blood to obtain platelet-rich
                plasma (PRP). The PRP contains growth factors that may help stimulate collagen production,
                improve skin texture, and support skin rejuvenation. The PRP may be applied topically after
                microneedling and/or used as part of the treatment according to the provider's protocol.
                This procedure is cosmetic and is not intended to diagnose, treat, cure, or prevent any
                medical condition.
            </p>
        </section>

        <section>
            <h4 class="border-b border-rose-100 pb-2 text-base font-bold text-[var(--ink)]">
                2. Potential Benefits
            </h4>

            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-[var(--ink)]">
                <li>Improves skin tone and texture</li>
                <li>May stimulate collagen and elastin production</li>
                <li>May reduce the appearance of fine lines, wrinkles, and pore size</li>
                <li>May improve the appearance of acne scars and other scars</li>
                <li>May enhance overall skin radiance and firmness</li>
                <li>Promotes natural skin rejuvenation</li>
            </ul>
        </section>

        <section>
            <h4 class="border-b border-rose-100 pb-2 text-base font-bold text-[var(--ink)]">
                3. Potential Risks &amp; Side Effects
            </h4>

            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-[var(--ink)]">
                <li>Redness, swelling, tenderness, and mild bruising</li>
                <li>Minor bleeding or pinpoint bleeding</li>
                <li>Itching, dryness, or temporary skin sensitivity</li>
                <li>Temporary acne flare-ups or breakouts</li>
                <li>Infection (rare)</li>
                <li>Allergic reaction (rare)</li>
                <li>Uneven results, scarring, or pigmentation changes (rare)</li>
                <li>Results are not guaranteed and may vary from person to person</li>
            </ul>
        </section>

        <section>
            <h4 class="border-b border-rose-100 pb-2 text-base font-bold text-[var(--ink)]">
                4. Contraindications
            </h4>

            <p class="mt-3 text-sm leading-6 text-[var(--ink)]">
                Please check any condition that applies to you and inform your provider.
            </p>

            <div class="mt-4 grid gap-3 rounded-xl border border-rose-100 bg-white p-4 sm:grid-cols-2">
                @foreach([
                    'Pregnancy or breastfeeding',
                    'Active skin infection (bacterial, viral, or fungal)',
                    'Active acne or rosacea flare-up',
                    'Blood disorders or bleeding tendency',
                    'Use of blood thinners (e.g., aspirin, warfarin, etc.)',
                    'History of keloid scarring',
                    'Autoimmune disease',
                    'Cancer or undergoing cancer treatment',
                    'Diabetes (uncontrolled)',
                    'Herpes simplex (active breakout)',
                    'Hepatitis, HIV, or other communicable diseases',
                    'Recent facial surgery or chemical peel (within the last 3 months)',
                    'Use of Accutane/isotretinoin (within the last 6 months)'
                ] as $index => $item)
                    <label class="flex items-start gap-2 text-sm text-[var(--ink)]">
                        <input
                            type="checkbox"
                            name="vampire_contraindications[]"
                            value="{{ $item }}"
                            class="mt-0.5 accent-[#c98fa0]"
                        >
                        <span>{{ $item }}</span>
                    </label>
                @endforeach

                <label class="flex items-start gap-2 text-sm text-[var(--ink)] sm:col-span-2">
                    <input
                        type="checkbox"
                        name="vampire_other_condition"
                        value="1"
                        class="mt-0.5 accent-[#c98fa0]"
                    >
                    <span>Any other medical condition not listed</span>
                </label>

                <textarea
                    name="vampire_other_condition_details"
                    rows="2"
                    class="theme-field sm:col-span-2"
                    placeholder="Please specify any other medical condition"
                ></textarea>
            </div>

            <p class="mt-3 text-xs leading-5 text-[var(--muted)]">
                If you have any medical condition, medication, allergy, or other concern not listed above,
                please inform your provider before treatment.
            </p>
        </section>

        <section>
            <h4 class="border-b border-rose-100 pb-2 text-base font-bold text-[var(--ink)]">
                5. Alternatives
            </h4>

            <p class="mt-3 text-sm leading-6 text-[var(--ink)]">
                Alternative treatments for skin rejuvenation may include chemical peels, microdermabrasion,
                laser therapies, topical skincare, and other non-invasive or minimally invasive procedures.
                Your provider can discuss available options and help determine an appropriate treatment for you.
            </p>
        </section>

        <section>
            <h4 class="border-b border-rose-100 pb-2 text-base font-bold text-[var(--ink)]">
                6. Aftercare &amp; Expectations
            </h4>

            <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-6 text-[var(--ink)]">
                <li>Expect redness and mild swelling for approximately 1–3 days. Small pinpoint bleeding or bruising may occur.</li>
                <li>Avoid makeup, intense exercise, saunas, and excessive sun exposure for 24–48 hours, or as otherwise instructed by your provider.</li>
                <li>Use gentle skincare products and follow all aftercare instructions provided.</li>
                <li>Full results develop gradually within several weeks. A series of treatments may be recommended for optimal results.</li>
                <li>Results vary by individual and are not permanent or guaranteed.</li>
            </ul>
        </section>

        <section class="rounded-xl border border-rose-100 bg-rose-50/40 p-4 sm:p-5">
            <h4 class="text-base font-bold text-[var(--ink)]">
                7. Consent &amp; Authorization
            </h4>

            <p class="mt-3 text-sm leading-6 text-[var(--ink)]">
                I have read and understood the information provided above. I have had the opportunity to ask
                questions, and my questions have been answered to my satisfaction. I understand the potential
                benefits, risks, side effects, alternatives, and aftercare involved in the Vampire Facial
                (PRP Microneedling) procedure. I understand that results are not guaranteed. I voluntarily
                consent to the procedure and authorize the provider to perform the treatment deemed necessary
                for my care.
            </p>

            <label class="mt-4 flex items-start gap-3 rounded-lg bg-white p-3 text-sm leading-5 text-[var(--ink)]">
                <input
                    id="vampireAftercareAgreement"
                    name="vampire_aftercare_agreement"
                    type="checkbox"
                    value="1"
                    required
                    class="mt-0.5 accent-[#c98fa0]"
                >
                <span>
                    I agree to follow all pre-care and aftercare instructions provided to achieve the best
                    possible results and reduce the risk of complications.
                </span>
            </label>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg bg-white px-3 py-2.5">
                    <span class="block text-[10px] font-bold uppercase tracking-wide text-[var(--muted)]">
                        Treatment Selected
                    </span>
                    <strong class="mt-1 block text-sm text-[var(--ink)]">
                        Vampire Facial (PRP Microneedling)
                    </strong>
                </div>

                <div class="rounded-lg bg-white px-3 py-2.5">
                    <span class="block text-[10px] font-bold uppercase tracking-wide text-[var(--muted)]">
                        Date
                    </span>
                    <strong class="mt-1 block text-sm text-[var(--ink)]">
                        {{ now()->format('F j, Y') }}
                    </strong>
                </div>
            </div>
        </section>

        <section>
            <h4 class="border-b border-rose-100 pb-2 text-base font-bold text-[var(--ink)]">
                Client Information &amp; E-Signature
            </h4>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="text-xs font-semibold text-[var(--muted)]">
                    Patient / Client Full Name
                    <input
                        id="vampireClientName"
                        name="vampire_client_name"
                        class="theme-field mt-1.5 px-3 py-2.5"
                        required
                    >
                </label>

                <label class="text-xs font-semibold text-[var(--muted)]">
                    Date of Birth
                    <input
                        id="vampireDob"
                        name="vampire_date_of_birth"
                        type="date"
                        max="{{ now()->subDay()->toDateString() }}"
                        class="theme-field mt-1.5 px-3 py-2.5"
                        required
                    >
                </label>

                <label class="text-xs font-semibold text-[var(--muted)] sm:col-span-2">
                    E-Signature
                    <input
                        id="vampireSignature"
                        name="vampire_e_signature"
                        class="theme-field mt-1.5 px-3 py-2.5"
                        placeholder="Type your full name as your electronic signature"
                        required
                    >
                </label>

                <label class="text-xs font-semibold text-[var(--muted)]">
                    Email / Mobile Number
                    <input
                        id="vampireContact"
                        name="vampire_contact"
                        class="theme-field mt-1.5 px-3 py-2.5"
                        required
                    >
                </label>

                <label class="text-xs font-semibold text-[var(--muted)]">
                    Appointment Date
                    <input
                        id="vampireAppointmentDate"
                        name="vampire_appointment_date"
                        type="date"
                        class="theme-field mt-1.5 px-3 py-2.5"
                        required
                    >
                </label>

                <label class="text-xs font-semibold text-[var(--muted)] sm:col-span-2">
                    Treatment Area / Notes
                    <textarea
                        id="vampireTreatmentNotes"
                        name="vampire_treatment_notes"
                        rows="3"
                        class="theme-field mt-1.5 resize-y px-3 py-2.5"
                    ></textarea>
                </label>

                <label class="text-xs font-semibold text-[var(--muted)] sm:col-span-2">
                    Provider Name / E-Signature
                    <input
                        id="vampireProviderSignature"
                        name="vampire_provider_signature"
                        class="theme-field mt-1.5 px-3 py-2.5"
                        required
                    >
                </label>
            </div>
        </section>

    </div>
</section>
