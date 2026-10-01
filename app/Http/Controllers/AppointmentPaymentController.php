<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentParticipantService;
use App\Models\ConsentForm;
use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\MembershipPlan;
use App\Models\ServicePackage;
use App\Support\ServicePricing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AppointmentPaymentController extends Controller
{
    public function store(Request $request, $id)
    {
        $request->validate([
            'method' => 'required|in:cash,gcash,card',
            'payment_type' => 'nullable|in:full,partial,per_client',
            'amount' => 'required_if:payment_type,partial|nullable|numeric|min:0.01',
            'client_count' => 'required_if:payment_type,per_client|nullable|integer|min:1',
            'participant_ids' => 'nullable|array|min:1',
            'participant_ids.*' => 'integer|distinct',
            'add_ons' => 'nullable|array|max:20',
            'add_ons.*.name' => 'required|string|max:255',
            'add_ons.*.quantity' => 'required|integer|min:1|max:100',
            'add_ons.*.unit_price' => 'required|numeric|min:0.01|max:999999.99',
            'notes' => 'nullable|string|max:1000',
            'service_quantities' => 'nullable|array',
            'service_quantities.*' => 'numeric|min:0.01|max:1000',
            'manual_prices' => 'nullable|array',
            'manual_prices.*' => 'numeric|min:0|max:999999.99',
            'discount_type' => 'nullable|in:none,percent,fixed',
            'discount_value' => 'nullable|numeric|min:0|max:999999.99',
            'avail_membership' => 'nullable|boolean',
            'membership_plan_id' => 'required_if:avail_membership,1|nullable|exists:membership_plans,id',
            'membership_price_paid' => 'required_if:avail_membership,1|nullable|numeric|min:0|max:999999.99',
            'membership_expires_at' => 'required_if:avail_membership,1|nullable|date|after_or_equal:today',
            'participant_memberships' => 'nullable|array',
            'participant_memberships.*.avail' => 'nullable|boolean',
            'participant_memberships.*.membership_plan_id' => 'required_if:participant_memberships.*.avail,1|nullable|exists:membership_plans,id',
            'participant_memberships.*.membership_price_paid' => 'required_if:participant_memberships.*.avail,1|nullable|numeric|min:0|max:999999.99',
            'participant_memberships.*.membership_expires_at' => 'required_if:participant_memberships.*.avail,1|nullable|date|after_or_equal:today',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $appointment = Appointment::with(['client.activeMembership.plan', 'service', 'services', 'participants.client.activeMembership.plan', 'participants.services', 'participants.payments', 'servicePackage', 'assignedStaffMembers'])
                ->lockForUpdate()
                ->findOrFail($id);

            $user = Auth::user();
            abort_unless(in_array($user->role, ['admin', 'management', 'reception'], true), 403);

            $walkInReadyForPayment = $appointment->booking_type === 'walk-in'
                && in_array($appointment->status, ['confirmed', 'in_progress'], true)
                && $this->allRequiredConsentsSigned($appointment);

            if ($appointment->status !== 'completed' && ! $walkInReadyForPayment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment can only be recorded after the appointment is completed or the walk-in consent forms are signed.',
                ], 422);
            }

            $invoice = $appointment->billing_invoice;
            $servicePrice = $appointment->servicePackage?->total_price
                ?? $appointment->services_total;

            if (! $appointment->servicePackage) {
                foreach ($appointment->participants as $participant) {
                    foreach ($participant->services as $service) {
                        $bookedPrice = (float) $service->pivot->price_at_booking;
                        if (ServicePricing::usesQuantity($service->name)) {
                            $servicePrice += $bookedPrice * ((float) $request->input("service_quantities.{$service->id}", 1) - 1);
                        } elseif (ServicePricing::usesManualPrice($service->name)) {
                            $servicePrice += (float) $request->input("manual_prices.{$service->id}", $bookedPrice) - $bookedPrice;
                        }
                    }
                }
            }

            $paymentType = $request->input('payment_type', 'full');
            $membership = $appointment->client?->activeMembership;
            if ($paymentType !== 'per_client' && $request->boolean('avail_membership')) {
                $plan = MembershipPlan::whereKey($request->input('membership_plan_id'))
                    ->where('is_active', true)
                    ->firstOrFail();

                $membership = ClientMembership::create([
                    'client_id' => $appointment->client_id,
                    'membership_plan_id' => $plan->id,
                    'starts_at' => today(),
                    'expires_at' => $request->input('membership_expires_at'),
                    'status' => 'active',
                    'price_paid' => (float) $request->input('membership_price_paid'),
                    'payment_method' => $request->method,
                    'paid_at' => now(),
                    'received_by' => $user->id,
                    'notes' => 'Availed during appointment #'.$appointment->id.' payment.',
                ]);
                $membership->setRelation('plan', $plan);
            }

            $discountType = $request->input('discount_type', 'none');
            $discountValue = (float) $request->input('discount_value', 0);
            if ($membership && $discountType === 'none' && $discountValue <= 0) {
                $discountType = $membership->plan->discount_type;
                $discountValue = (float) $membership->plan->discount_value;
            }
            $discountAmount = $discountType === 'percent'
                ? $servicePrice * min(100, $discountValue) / 100
                : ($discountType === 'fixed' ? min($servicePrice, $discountValue) : 0);
            $participantMemberships = collect();
            $participantDiscounts = collect();
            if ($paymentType === 'per_client') {
                $selectedIds = collect($request->input('participant_ids', []))->map(fn ($id) => (int) $id);
                $participantMemberships = $this->createParticipantMemberships($request, $appointment, $selectedIds);
                $participantDiscounts = $this->participantMembershipDiscounts($appointment, $participantMemberships);
                $discountAmount = (float) $participantDiscounts->sum('amount');
            }
            $pricingDetails = $appointment->participants->flatMap(fn ($participant) => $participant->services)
                ->filter(fn ($service) => ServicePricing::isVariable($service->name))
                ->groupBy('id')->map(function ($lines) use ($request) {
                    $service = $lines->first();
                    $count = $lines->count();
                    $unitPrice = (float) $service->pivot->price_at_booking;
                    $usesQuantity = ServicePricing::usesQuantity($service->name);
                    $quantity = $usesQuantity
                        ? (float) $request->input("service_quantities.{$service->id}", 1)
                        : 1;
                    $linePrice = ! $usesQuantity
                        ? (float) $request->input("manual_prices.{$service->id}", $unitPrice)
                        : $unitPrice * $quantity;

                    return [
                        'name' => $service->name,
                        'quantity' => $quantity,
                        'quantity_unit' => ServicePricing::quantityUnit($service->name),
                        'unit_price' => $unitPrice,
                        'client_count' => $count,
                        'total' => $linePrice * $count,
                    ];
                })->values()->all();
            if ($membership && $discountAmount > 0) {
                $pricingDetails[] = [
                    'name' => 'Membership discount: '.$membership->plan->name,
                    'discount_type' => $discountType,
                    'discount_value' => $discountValue,
                    'discount_amount' => $discountAmount,
                    'membership_id' => $membership->id,
                ];
            }
            foreach ($participantDiscounts as $discount) {
                if ($discount['amount'] <= 0) {
                    continue;
                }
                $pricingDetails[] = [
                    'name' => 'Membership discount: '.$discount['membership']->plan->name.' - '.$discount['participant']->display_name,
                    'discount_type' => $discount['membership']->plan->discount_type,
                    'discount_value' => (float) $discount['membership']->plan->discount_value,
                    'discount_amount' => (float) $discount['amount'],
                    'membership_id' => $discount['membership']->id,
                    'participant_id' => $discount['participant']->id,
                ];
            }

            if (! $invoice) {
                $invoice = Invoice::create([
                    'appointment_id' => $appointment->id,
                    'service_total' => $servicePrice,
                    'discount_amount' => $discountAmount,
                    'pricing_details' => $pricingDetails,
                    'grand_total' => $servicePrice - $discountAmount,
                    'amount_paid' => 0,
                    'status' => 'unpaid',
                ]);
            }

            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ((float) $invoice->amount_paid <= 0) {
                $invoice->service_total = $servicePrice;
                $invoice->discount_amount = $discountAmount;
                $invoice->pricing_details = $pricingDetails;
                $invoice->grand_total = $servicePrice - $discountAmount + (float) $invoice->addOns()->selectRaw('COALESCE(SUM(quantity * unit_price), 0) as aggregate')->value('aggregate');
                $invoice->save();
            }
            $newAddOnTotal = 0;
            foreach ($request->input('add_ons', []) as $addOn) {
                $item = $invoice->addOns()->create([
                    'name' => trim($addOn['name']),
                    'quantity' => (int) $addOn['quantity'],
                    'unit_price' => (float) $addOn['unit_price'],
                ]);
                $newAddOnTotal += $item->total;
            }
            if ($newAddOnTotal > 0) {
                $addOnTotal = (float) $invoice->addOns()
                    ->selectRaw('COALESCE(SUM(quantity * unit_price), 0) as aggregate')->value('aggregate');
                $invoice->grand_total = (float) $invoice->service_total - (float) $invoice->discount_amount + $addOnTotal;
                $invoice->save();
            }
            $balance = $invoice->balance;
            if ($balance <= 0) {
                return response()->json(['success' => false, 'message' => 'This invoice is already fully paid.'], 422);
            }

            $membershipPaymentAmount = $request->boolean('avail_membership')
                ? (float) $request->input('membership_price_paid', 0)
                : 0.0;
            if ($paymentType === 'per_client') {
                $membershipPaymentAmount = (float) $participantMemberships->sum(fn ($membership) => (float) $membership->price_paid);
            }
            $clientCount = null;
            $participantAmounts = collect();
            if ($paymentType === 'per_client') {
                $available = $appointment->participants->filter(fn ($participant) =>
                    $participant->total - (float) $participant->payments->sum(fn ($payment) => (float) $payment->pivot->amount) > 0.009
                );
                $selectedIds = collect($request->input('participant_ids', []))->map(fn ($id) => (int) $id);
                $selected = $selectedIds->isNotEmpty()
                    ? $available->whereIn('id', $selectedIds)
                    : $available->take((int) $request->client_count);
                if ($selected->count() !== ($selectedIds->isNotEmpty() ? $selectedIds->count() : (int) $request->client_count)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'One or more selected clients are invalid or already fully paid.',
                    ], 422);
                }
                $participantAmounts = $selected->mapWithKeys(function ($participant) use ($participantDiscounts) {
                    $paid = (float) $participant->payments->sum(fn ($payment) => (float) $payment->pivot->amount);
                    $discount = (float) ($participantDiscounts->firstWhere('participant.id', $participant->id)['amount'] ?? 0);
                    return [$participant->id => max(0, $participant->total - $discount - $paid)];
                });
                $clientCount = $selected->count();
                $amount = (float) $participantAmounts->sum() + $newAddOnTotal;
            } else {
                $amount = $paymentType === 'partial'
                    ? max(0, (float) $request->amount - $membershipPaymentAmount)
                    : $balance;
            }

            if ($amount > $balance) {
                return response()->json(['success' => false, 'message' => 'Payment cannot exceed the remaining balance.'], 422);
            }

            $payment = InvoicePayment::create([
                'invoice_id' => $invoice->id,
                'amount' => $amount,
                'payment_scope' => $paymentType === 'per_client' ? 'per_client' : ($paymentType === 'partial' ? 'custom' : 'whole'),
                'client_count' => $clientCount,
                'payment_method' => $request->method,
                'notes' => $request->notes,
                'received_by' => $user->id,
            ]);
            if ($participantAmounts->isNotEmpty()) {
                $payment->participants()->attach($participantAmounts->map(fn ($amount) => ['amount' => $amount])->all());
            }

            $invoice->amount_paid = (float) $invoice->amount_paid + $amount;
            $invoice->payment_method = $request->method;
            $invoice->status = $invoice->amount_paid >= (float) $invoice->grand_total ? 'paid' : 'partially_paid';
            $invoice->save();

            if ($invoice->status === 'paid') {
                $this->completePaidAppointment($appointment);
            }

            return response()->json([
                'success' => true,
                'invoice_id' => $invoice->id,
                'status' => $invoice->status,
                'appointment_status' => $appointment->fresh()->status,
                'balance' => $invoice->balance,
            ]);
        });
    }

    private function createParticipantMemberships(Request $request, Appointment $appointment, $selectedIds)
    {
        $membershipInputs = collect($request->input('participant_memberships', []));
        if ($membershipInputs->isEmpty()) {
            return collect();
        }

        $user = Auth::user();

        return $appointment->participants
            ->whereIn('id', $selectedIds)
            ->mapWithKeys(function ($participant) use ($membershipInputs, $appointment, $request, $user) {
                $input = $membershipInputs->get((string) $participant->id) ?? $membershipInputs->get($participant->id);
                if (empty($input['avail'])) {
                    return [];
                }

                $client = $participant->client ?: $this->resolveParticipantClient($participant, $appointment);
                $plan = MembershipPlan::whereKey($input['membership_plan_id'] ?? null)
                    ->where('is_active', true)
                    ->firstOrFail();

                $membership = ClientMembership::create([
                    'client_id' => $client->id,
                    'membership_plan_id' => $plan->id,
                    'starts_at' => today(),
                    'expires_at' => $input['membership_expires_at'],
                    'status' => 'active',
                    'price_paid' => (float) $input['membership_price_paid'],
                    'payment_method' => $request->method,
                    'paid_at' => now(),
                    'received_by' => $user->id,
                    'notes' => 'Availed by '.$participant->display_name.' during appointment #'.$appointment->id.' payment.',
                ]);
                $membership->setRelation('plan', $plan);
                $participant->setRelation('client', $client->setRelation('activeMembership', $membership));

                return [$participant->id => $membership];
            });
    }

    private function participantMembershipDiscounts(Appointment $appointment, $createdMemberships)
    {
        return $appointment->participants
            ->map(function ($participant) use ($createdMemberships) {
                $membership = $createdMemberships->get($participant->id)
                    ?? $participant->client?->activeMembership;

                if (! $membership?->plan) {
                    return null;
                }

                $serviceTotal = (float) $participant->total;
                $amount = $membership->plan->discount_type === 'percent'
                    ? $serviceTotal * min(100, (float) $membership->plan->discount_value) / 100
                    : min($serviceTotal, (float) $membership->plan->discount_value);

                return [
                    'participant' => $participant,
                    'membership' => $membership,
                    'amount' => max(0, $amount),
                ];
            })
            ->filter()
            ->values();
    }

    private function resolveParticipantClient($participant, Appointment $appointment): Client
    {
        $contact = $this->normalizeContactNumber($appointment->contact_number);
        $name = $participant->display_name ?: $appointment->full_name;

        $client = Client::firstOrCreate(
            ['contact_number' => $contact, 'full_name' => $name],
            ['email' => (int) $participant->position === 1 ? $appointment->email : null]
        );

        $participant->forceFill(['client_id' => $client->id])->save();

        return $client;
    }

    private function normalizeContactNumber(string $contact): string
    {
        $contact = preg_replace('/\s+/', '', $contact);

        return str_starts_with($contact, '+63') ? '0'.substr($contact, 3) : $contact;
    }

    private function allRequiredConsentsSigned(Appointment $appointment): bool
    {
        $appointment->loadMissing(['participants.services']);

        foreach ($appointment->participants as $participant) {
            foreach ($participant->services as $service) {
                if (! $service->requires_consent) {
                    continue;
                }

                $signed = ConsentForm::where('appointment_id', $appointment->id)
                    ->where('appointment_participant_id', $participant->id)
                    ->where('service_id', $service->id)
                    ->exists();

                if (! $signed) {
                    return false;
                }
            }
        }

        return true;
    }

    private function completePaidAppointment(Appointment $appointment): void
    {
        $appointment->refresh();

        if ($appointment->status === 'completed') {
            return;
        }

        AppointmentParticipantService::whereHas(
            'participant',
            fn ($query) => $query->where('appointment_id', $appointment->id)
        )
            ->whereIn('status', ['scheduled', 'in_progress', 'not_completed'])
            ->update([
                'status' => 'completed',
                'completed_at' => now(),
                'updated_at' => now(),
            ]);

        $oldStatus = $appointment->status;
        $appointment->forceFill(['status' => 'completed'])->save();
        $this->handlePackageSessionCompletion($appointment, $oldStatus);
    }

    private function handlePackageSessionCompletion(Appointment $appointment, string $oldStatus): void
    {
        if (! $appointment->service_package_id || $oldStatus === 'completed' || $appointment->package_session_consumed) {
            return;
        }

        $package = ServicePackage::lockForUpdate()->findOrFail($appointment->service_package_id);
        if ($package->remaining_sessions < 1) {
            return;
        }

        $package->increment('used_sessions');
        $appointment->forceFill(['package_session_consumed' => true])->save();
        $package->refresh();
        $package->update(['status' => $package->remaining_sessions === 0 ? 'completed' : 'active']);
    }
}
