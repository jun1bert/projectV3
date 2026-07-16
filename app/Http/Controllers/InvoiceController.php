<?php

namespace App\Http\Controllers;

use App\Models\ClientMembership;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{
    public function receipt($id)
    {
        $invoice = Invoice::with(['appointment.service', 'appointment.services', 'appointment.participants.services', 'appointment.servicePackage', 'addOns', 'payments.receiver', 'payments.participants'])->findOrFail($id);

        $user = Auth::user();
        abort_unless(in_array($user->role, ['admin', 'management', 'reception'], true), 403);

        $membershipCharges = collect();
        if ($invoice->appointment) {
            $membershipCharges = ClientMembership::with(['client', 'plan'])
                ->where('notes', 'like', '%appointment #'.$invoice->appointment->id.' payment%')
                ->latest('paid_at')
                ->get();
        }

        return view('invoices.receipt', compact('invoice', 'membershipCharges'));
    }
}
