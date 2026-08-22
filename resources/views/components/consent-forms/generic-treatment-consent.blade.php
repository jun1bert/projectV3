<section data-consent-form="{{ $formKey }}" class="mt-4 hidden overflow-hidden rounded-2xl border border-rose-100 bg-[#fffdfc] shadow-sm" data-generic-consent-form="1">
 <header class="border-b border-rose-100 bg-rose-50/60 p-6 text-center"><img src="{{ asset('images/martinis-logo.png') }}" alt="Martinis & Manicures" class="mx-auto h-16 w-auto"><h3 class="mt-4 text-xl font-bold uppercase tracking-wide text-[#d69cab]">{{ $title }}</h3><p class="mt-2 text-xs font-semibold text-[var(--muted)]">Date: {{ now()->format('F j, Y') }}</p></header>
 <div class="space-y-5 p-5 sm:p-8">
  <div class="grid gap-4 sm:grid-cols-2">
   <label class="text-xs font-semibold text-[var(--muted)]">Full Name<input name="generic_client_name" data-generic-client-name class="theme-field mt-1.5 px-3 py-2.5" required></label>
   <label class="text-xs font-semibold text-[var(--muted)]">Contact Number<input name="generic_contact_number" data-generic-contact-number class="theme-field mt-1.5 px-3 py-2.5" required></label>
   <label class="text-xs font-semibold text-[var(--muted)]">Birthday <span class="font-normal">(optional)</span><input name="generic_birthdate" data-generic-birthdate type="date" class="theme-field mt-1.5 px-3 py-2.5"></label>
   <label class="text-xs font-semibold text-[var(--muted)]">Emergency Contact Number <span class="font-normal">(optional)</span><input name="generic_emergency_number" data-generic-emergency-number class="theme-field mt-1.5 px-3 py-2.5"></label>
  </div>
  <label class="block text-xs font-semibold text-[var(--muted)]">Notes / disclosed conditions <span class="font-normal">(optional)</span><textarea name="generic_notes" data-generic-notes rows="3" class="theme-field mt-1.5 px-3 py-2.5"></textarea></label>
  <label class="flex items-start gap-2 rounded-xl bg-rose-50/60 p-4 text-sm font-semibold"><input name="generic_acknowledged" data-generic-acknowledged value="1" type="checkbox" required class="mt-0.5 accent-[#c98fa0]"><span>I have read, understood, and agree to this consent form.</span></label>
  <div class="grid gap-4 sm:grid-cols-2"><div class="rounded-xl border border-rose-100 p-3"><p class="text-xs font-semibold text-[var(--muted)]">Client Signature</p><p class="mt-1 text-sm">Sign using the signature pad below.</p></div><label class="text-xs font-semibold text-[var(--muted)]">Staff Signature / Name<input name="generic_staff_signature" data-generic-staff-signature class="theme-field mt-1.5 px-3 py-2.5" required></label></div>
 </div>
</section>
