<section data-consent-form="lash-lift-brow-lamination-consent" class="mt-4 hidden overflow-hidden rounded-2xl border border-rose-100 bg-[#fffdfc] shadow-sm">
 <header class="border-b border-rose-100 bg-rose-50/60 p-6 text-center"><img src="{{ asset('images/martinis-logo.png') }}" alt="Martinis & Manicures" class="mx-auto h-16 w-auto"><h3 class="mt-4 text-xl font-bold uppercase tracking-wide text-[#d69cab]">Lash Lift &amp; Brow Lamination Consent</h3><p class="mt-2 text-xs font-semibold text-[var(--muted)]">Date: {{ now()->format('F j, Y') }}</p></header>
 <div class="space-y-5 p-5 sm:p-8">
  <label class="block text-xs font-semibold text-[var(--muted)]">Full Name<input id="lashLiftClientName" name="lash_lift_client_name" class="theme-field mt-1.5 px-3 py-2.5" required></label>
  <div class="space-y-4 rounded-xl border border-rose-100 bg-white p-4 text-sm leading-6 text-[var(--ink)]">
   <p>I understand that lash lift and eyebrow lamination involve chemical solutions that may cause temporary irritation, redness, sensitivity, or allergic reaction. I also understand there is a small risk of hair damage, over-processing, or uneven results depending on my hair type and aftercare.</p>
   <p>I confirm that I have disclosed any known allergies or eye/skin conditions and agree to follow all aftercare instructions provided.</p>
   <p>I release Martinis and Manicures and its staff from any liability for reactions or results that may occur before, during, or after the procedure.</p>
  </div>
  <label class="flex items-start gap-2 rounded-xl bg-rose-50/60 p-4 text-sm font-semibold"><input id="lashLiftAcknowledged" name="lash_lift_acknowledged" value="1" type="checkbox" class="mt-0.5 accent-[#c98fa0]" required><span>I have read, understood, and agree to this consent.</span></label>
  <div class="grid gap-4 sm:grid-cols-2"><div class="rounded-xl border border-rose-100 p-3"><p class="text-xs font-semibold text-[var(--muted)]">Client Signature</p><p class="mt-1 text-sm">Sign using the signature pad below.</p></div><label class="text-xs font-semibold text-[var(--muted)]">Staff Signature / Name<input id="lashLiftStaffSignature" name="lash_lift_staff_signature" class="theme-field mt-1.5 px-3 py-2.5" required></label></div>
 </div>
</section>
