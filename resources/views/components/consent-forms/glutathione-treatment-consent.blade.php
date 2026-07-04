{{-- Glutathione Treatment Consent & Waiver Form --}}
<section data-consent-form="glutathione-treatment-consent" class="mt-4 hidden max-w-4xl mx-auto bg-white p-5 sm:p-8 rounded-2xl shadow">

    <h1 class="text-2xl font-bold text-center uppercase mb-6">
        Glutathione Treatment Consent & Waiver Form
    </h1>

    {{-- Client Info --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div>
            <label class="block font-semibold">Client Name:</label>
            <input id="glutathioneClientName" type="text" name="client_name" class="theme-field mt-1 px-3 py-2" required>
        </div>

        <div>
            <label class="block font-semibold">Date of Birth:</label>
            <input id="glutathioneDob" type="date" name="date_of_birth" class="theme-field mt-1 px-3 py-2" required>
        </div>

        <div>
            <label class="block font-semibold">Contact No.:</label>
            <input id="glutathioneContact" type="text" name="contact_no" class="theme-field mt-1 px-3 py-2" required>
        </div>

        <div>
            <label class="block font-semibold">Date of Treatment:</label>
            <input type="date" name="date_of_treatment" value="{{ now()->toDateString() }}" class="theme-field mt-1 px-3 py-2" required>
        </div>
    </div>

    {{-- Informed Consent --}}
    <section class="mb-6">
        <h2 class="text-lg font-bold uppercase mb-2">Informed Consent</h2>
        <p class="text-sm leading-7 text-gray-700">
            I voluntarily consent to receive Glutathione treatment. I understand that Glutathione is commonly used
            for antioxidant support and skin brightening. The procedure, expected benefits, risks, and alternatives
            have been explained to me, and I have had the opportunity to ask questions.
        </p>
    </section>

    {{-- Risks --}}
    <section class="mb-6">
        <h2 class="text-lg font-bold uppercase mb-2">Risks and Possible Side Effects</h2>
        <p class="text-sm mb-3 text-gray-700">
            I understand that possible side effects may include, but are not limited to:
        </p>

        <ul class="list-disc pl-6 text-sm leading-7 text-gray-700">
            <li>Pain, redness, swelling, or bruising at the injection site</li>
            <li>Headache, dizziness, nausea, or fatigue</li>
            <li>Allergic reactions or skin rash</li>
            <li>Infection or inflammation at the injection site</li>
            <li>Temporary discomfort or adverse reactions</li>
            <li>Uneven or unsatisfactory results</li>
        </ul>

        <p class="text-sm leading-7 text-gray-700 mt-3">
            I understand that results vary from person to person and that no guarantees regarding outcomes have been made.
        </p>
    </section>

    {{-- Health Declaration --}}
    <section class="mb-6">
        <h2 class="text-lg font-bold uppercase mb-2">Health Declaration</h2>
        <p class="text-sm mb-3 text-gray-700">Please check if applicable:</p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm text-gray-700">
            <label><input type="checkbox" name="health_conditions[]" value="pregnant_breastfeeding"> Pregnant or breastfeeding</label>
            <label><input type="checkbox" name="health_conditions[]" value="asthma"> Asthma</label>
            <label><input type="checkbox" name="health_conditions[]" value="kidney_disease"> Kidney disease</label>
            <label><input type="checkbox" name="health_conditions[]" value="liver_disease"> Liver disease</label>
            <label><input type="checkbox" name="health_conditions[]" value="heart_condition"> Heart condition</label>
            <label><input type="checkbox" name="health_conditions[]" value="diabetes"> Diabetes</label>
            <label><input type="checkbox" name="health_conditions[]" value="allergies"> Allergies to medications or supplements</label>
            <label><input type="checkbox" name="health_conditions[]" value="taking_medications"> Currently taking medications</label>
        </div>

        <div class="mt-4">
            <label class="block font-semibold text-sm">Other medical conditions:</label>
            <textarea name="other_medical_conditions" rows="2" class="theme-field mt-1 p-2"></textarea>
        </div>

        <p class="text-sm leading-7 text-gray-700 mt-3">
            I certify that I have disclosed all relevant medical conditions, medications, and allergies.
        </p>
    </section>

    {{-- Acknowledgment --}}
    <section class="mb-6">
        <h2 class="text-lg font-bold uppercase mb-2">Client Acknowledgment & Waiver</h2>
        <p class="text-sm mb-3 text-gray-700">I confirm that:</p>

        <ol class="list-decimal pl-6 text-sm leading-7 text-gray-700">
            <li>I have read and understood this consent form.</li>
            <li>I understand the risks, benefits, and possible side effects of the treatment.</li>
            <li>I am voluntarily undergoing this procedure.</li>
            <li>I will follow all aftercare instructions provided.</li>
            <li>
                I release and hold harmless the clinic, its owners, practitioners, and staff from any claims
                or liabilities arising from this treatment.
            </li>
        </ol>
    </section>

    {{-- Photo Consent --}}
    <section class="mb-8">
        <h2 class="text-lg font-bold uppercase mb-2">Photo Consent Optional</h2>

        <div class="space-y-3 text-sm text-gray-700">
            <label class="block">
                <input type="checkbox" name="photo_consent_medical" value="1">
                I authorize photos for medical documentation.
            </label>

            <label class="block">
                <input type="checkbox" name="photo_consent_marketing" value="1">
                I authorize the use of my photos for marketing purposes while maintaining confidentiality.
            </label>
        </div>
    </section>

    {{-- Signature --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 border-t pt-6">
        <div>
            <label class="block font-semibold">Client Signature:</label>
            <p class="mt-1 text-sm text-gray-600">Sign using the signature pad below.</p>
        </div>

        <div>
            <label class="block font-semibold">Date:</label>
            <input type="date" name="signature_date" value="{{ now()->toDateString() }}" class="theme-field mt-1 px-3 py-2" readonly>
        </div>

        <div class="md:col-span-2">
            <label class="block font-semibold">Printed Name:</label>
            <input id="glutathionePrintedName" type="text" name="printed_name" class="theme-field mt-1 px-3 py-2" required>
        </div>
    </div>

</section>
