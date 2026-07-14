<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClientMembership;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\MembershipPlan;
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
            'service_quantities.*' => 'integer|min:1|max:1000',
            'manual_prices' => 'nullable|array',
            'manual_prices.*' => 'numeric|min:0|max:999999.99',
            'discount_type' => 'nullable|in:none,percent,fixed',
            'discount_value' => 'nullable|numeric|min:0|max:999999.99',
            'avail_membership' => 'nullable|boolean',
            'membership_plan_id' => 'required_if:avail_membership,1|nullable|exists:membership_plans,id',
            'membership_price_paid' => 'required_if:avail_membership,1|nullable|numeric|min:0|max:999999.99',
            'membership_expires_at' => 'required_if:avail_membership,1|nullable|date|after_or_equal:today',
        ]);

        return DB::transaction(function () use ($request, $id) {
            $appointment = Appointment::with(['client.activeMembership.plan', 'service', 'services', 'participants.services', 'participants.payments', 'servicePackage', 'assignedStaffMembers'])
                ->lockForUpdate()
                ->findOrFail($id);

            $user = Auth::user();
            if ($user->role === 'staff' && ! $appointment->assignedStaffMembers->contains('id', $user->id)) {
                abort(403);
            }

            if ($appointment->status !== 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment can only be recorded for a completed appointment.',
                ], 422);
            }

            $invoice = $appointment->billing_invoice;
            $servicePrice = $appointment->servicePackage?->total_price
                ?? $appointment->services_total;

            if (! $appointment->servicePackage) {
                foreach ($appointment->participants as $participant) {
                    foreach ($participant->services as $service) {
                        $bookedPrice = (float) $service->pivot->price_at_booking;
                        if (in_array($service->name, ['Botox', 'Sclerotherapy - Per mL', 'Stretchmarks Reduction Treatment - Per 2.5 mL'], true)) {
                            $servicePrice += $bookedPrice * ((int) $request->input("service_quantities.{$service->id}", 1) - 1);
                        } elseif (in_array($service->name, ['Nail Art and Charms', 'BIAB Overlay', 'Hard Gel Overlay', 'Soft Gel Extensions', 'Removal Charges', 'Lash Refill', 'Warts Removal'], true)) {
                            $servicePrice += (float) $request->input("manual_prices.{$service->id}", $bookedPrice) - $bookedPrice;
                        }
                    }
                }
            }

            $membership = $appointment->client?->activeMembership;
            if ($request->boolean('avail_membership')) {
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
            $pricingDetails = $appointment->participants->flatMap(fn ($participant) => $participant->services)
                ->filter(fn ($service) => in_array($service->name, ['Botox', 'Sclerotherapy - Per mL', 'Stretchmarks Reduction Treatment - Per 2.5 mL', 'Nail Art and Charms', 'BIAB Overlay', 'Hard Gel Overlay', 'Soft Gel Extensions', 'Removal Charges', 'Lash Refill', 'Warts Removal'], true))
                ->groupBy('id')->map(function ($lines) use ($request) {
                    $service = $lines->first();
                    $count = $lines->count();
                    $unitPrice = (float) $service->pivot->price_at_booking;
                    $quantity = in_array($service->name, ['Botox', 'Sclerotherapy - Per mL', 'Stretchmarks Reduction Treatment - Per 2.5 mL'], true)
                        ? (int) $request->input("service_quantities.{$service->id}", 1)
                        : 1;
                    $linePrice = ! in_array($service->name, ['Botox', 'Sclerotherapy - Per mL', 'Stretchmarks Reduction Treatment - Per 2.5 mL'], true)
                        ? (float) $request->input("manual_prices.{$service->id}", $unitPrice)
                        : $unitPrice * $quantity;

                    return ['name' => $service->name, 'quantity' => $quantity, 'unit_price' => $unitPrice, 'client_count' => $count, 'total' => $linePrice * $count];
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

            $paymentType = $request->input('payment_type', 'full');
            $membershipPaymentAmount = $request->boolean('avail_membership')
                ? (float) $request->input('membership_price_paid', 0)
                : 0.0;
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
                $participantAmounts = $selected->mapWithKeys(function ($participant) {
                    $paid = (float) $participant->payments->sum(fn ($payment) => (float) $payment->pivot->amount);
                    return [$participant->id => max(0, $participant->total - $paid)];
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

            return response()->json([
                'success' => true,
                'invoice_id' => $invoice->id,
                'status' => $invoice->status,
                'balance' => $invoice->balance,
            ]);
        });
    }
}
