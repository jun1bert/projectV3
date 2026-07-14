<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClientMembership;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReportController extends Controller
{
    private const MAX_REPORT_DAYS = 366;
    public function index(Request $request)
    {
        try {
            return view('reports.index', $this->reportData($request));
        } catch (\Throwable $e) {
            Log::error('Report page failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return back()->with('error', 'Unable to load report. Please try again.');
        }
    }

    public function downloadReport(Request $request)
    {
        $type = in_array($request->query('type'), ['summary', 'sales', 'clients', 'memberships'], true)
            ? $request->query('type')
            : 'summary';

        $pdf = Pdf::loadView('reports.print', $this->reportData($request) + [
            'reportType' => $type,
        ])->setPaper('a4', 'portrait');

        return $pdf->download($type.'-report-'.now()->format('Ymd-His').'.pdf');
    }

    public function customerServices(Request $request)
    {
        [$from, $to, $range] = $this->resolveDateRange($request);
        $search = trim((string) $request->query('search', ''));
        $status = in_array($request->query('status', 'completed'), ['completed', 'confirmed', 'pending', 'cancelled', 'all'], true)
            ? $request->query('status', 'completed') : 'completed';

        $appointmentsQuery = Appointment::with(['client.activeMembership.plan', 'service', 'services', 'participants.services', 'participants.serviceAssignments.staff', 'serviceAssignments.staff', 'assignedStaffMembers', 'invoice.payments.participants'])
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->when($status === 'confirmed', fn ($query) => $query->whereIn('status', ['confirmed', 'in_progress']))
            ->when(! in_array($status, ['all', 'confirmed'], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->where('full_name', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('participants', fn ($participants) => $participants
                            ->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('full_name')
            ->orderByDesc('date')
            ->orderByDesc('time');

        $appointments = $appointmentsQuery->get();

        $customerVisits = $appointments->flatMap(function ($appointment) {
            $participants = $appointment->participants->isNotEmpty()
                ? $appointment->participants
                : collect([(object) ['name' => $appointment->full_name, 'position' => 1, 'services' => $appointment->services, 'serviceAssignments' => collect()]]);

            return $participants->map(function ($participant) use ($appointment) {
                $name = $participant->display_name ?? ($participant->name ?: $appointment->full_name);
                $services = $participant->services->reject(fn ($service) => ($service->pivot->status ?? 'scheduled') === 'rescheduled');
                $serviceTotal = (float) $services->sum(fn ($service) => (float) ($service->pivot->price_at_booking ?? $service->price));
                $paidShare = $this->participantPaidShare($appointment, $participant, $serviceTotal);
                $assignments = $participant->serviceAssignments ?? collect();
                $staff = $assignments->pluck('staff')->filter()->unique('id')->pluck('name')->join(', ');

                return [
                    'customer_key' => ($participant->position === 1 && $appointment->client_id
                        ? 'client:'.$appointment->client_id
                        : 'participant:'.mb_strtolower(trim($name)).'|'.$appointment->contact_number),
                    'name' => $name,
                    'contact' => $appointment->contact_number,
                    'email' => $participant->position === 1 ? $appointment->email : null,
                    'photo_url' => $participant->position === 1 ? $appointment->client?->photo_url : null,
                    'membership' => $participant->position === 1 && $appointment->client?->activeMembership ? [
                        'name' => $appointment->client->activeMembership->plan->name,
                        'discount_type' => $appointment->client->activeMembership->plan->discount_type,
                        'discount_value' => (float) $appointment->client->activeMembership->plan->discount_value,
                        'starts_at' => $appointment->client->activeMembership->starts_at->toDateString(),
                        'expires_at' => $appointment->client->activeMembership->expires_at->toDateString(),
                    ] : null,
                    'date' => $appointment->date,
                    'time' => $appointment->formatted_time,
                    'service' => $services->pluck('name')->join(', ') ?: 'No active service',
                    'service_count' => $services->count(),
                    'staff' => $staff ?: 'Unassigned',
                    'status' => $appointment->status,
                    'payment_status' => str_replace('_', ' ', $appointment->payment_status ?? 'unpaid'),
                    'booking_type' => $appointment->booking_type ?? 'online',
                    'price' => $serviceTotal,
                    'amount_paid' => $paidShare,
                    'receipt_url' => $appointment->invoice ? route('invoices.receipt', $appointment->invoice->id) : null,
                ];
            });
        });

        $customers = $customerVisits
            ->groupBy('customer_key')
            ->map(function ($visits) {
                $first = $visits->first();

                return [
                    'name' => $first['name'],
                    'contact' => $first['contact'],
                    'email' => $visits->pluck('email')->filter()->first(),
                    'photo_url' => $visits->pluck('photo_url')->filter()->first(),
                    'membership' => $visits->pluck('membership')->filter()->first(),
                    'visits' => $visits->count(),
                    'total_spent' => $visits->sum('amount_paid'),
                    'last_visit' => $visits->sortByDesc('date')->first()['date'],
                    'services' => $visits->sortByDesc('date')->values(),
                ];
            })
            ->sortBy('name')
            ->values();

        $customerTransactions = $customers->map(function ($customer) {
            return [
                'name' => $customer['name'],
                'contact' => $customer['contact'],
                'email' => $customer['email'],
                'photo_url' => $customer['photo_url'],
                'membership' => $customer['membership'],
                'visits' => $customer['visits'],
                'total_spent' => $customer['total_spent'],
                'last_visit' => $customer['last_visit'],
                'transactions' => $customer['services']->map(function ($visit) {
                    return [
                        'date' => $visit['date'],
                        'time' => $visit['time'],
                        'service' => $visit['service'],
                        'staff' => $visit['staff'],
                        'service_assignments' => '',
                        'status' => $visit['status'],
                        'payment_status' => $visit['payment_status'],
                        'booking_type' => $visit['booking_type'],
                        'amount' => $visit['amount_paid'],
                        'receipt_url' => $visit['receipt_url'],
                    ];
                })->values(),
            ];
        })->values();

        return view('reports.customer-services', [
            'customers' => $customers,
            'customerTransactions' => $customerTransactions,
            'totalCustomers' => $customers->count(),
            'totalServices' => $customerVisits->sum('service_count'),
            'totalRevenue' => $customerVisits->sum('amount_paid'),
            'range' => $range,
            'from' => $from,
            'to' => $to,
            'search' => $search,
            'status' => $status,
        ]);
    }

    private function participantPaidShare(Appointment $appointment, object $participant, float $serviceTotal): float
    {
        $invoice = $appointment->invoice;
        if (! $invoice || $serviceTotal <= 0) {
            return 0.0;
        }

        $payments = $invoice->relationLoaded('payments') ? $invoice->payments : $invoice->payments()->with('participants')->get();
        $participantId = (int) ($participant->id ?? 0);

        $exactParticipantPayments = $participantId > 0
            ? $payments->sum(function ($payment) use ($participantId) {
                return (float) $payment->participants
                    ->where('id', $participantId)
                    ->sum(fn ($paidParticipant) => (float) $paidParticipant->pivot->amount);
            })
            : 0.0;

        $wholeOrCustomPayments = (float) $payments
            ->filter(fn ($payment) => $payment->participants->isEmpty())
            ->sum(fn ($payment) => (float) $payment->amount);

        if ($wholeOrCustomPayments <= 0) {
            return $exactParticipantPayments;
        }

        $invoiceServiceTotal = max(0.01, (float) $invoice->service_total);
        $discountShare = (float) $invoice->discount_amount * ($serviceTotal / $invoiceServiceTotal);
        $netServiceTotal = max(0, $serviceTotal - $discountShare);
        $netInvoiceServiceTotal = max(0.01, (float) $invoice->service_total - (float) $invoice->discount_amount);
        $servicePaymentPool = min($wholeOrCustomPayments, $netInvoiceServiceTotal);

        return $exactParticipantPayments + ($servicePaymentPool * ($netServiceTotal / $netInvoiceServiceTotal));
    }

    private function reportData(Request $request): array
    {
        [$from, $to, $range] = $this->resolveDateRange($request);

        $dateFrom = $from->toDateString();
        $dateTo = $to->toDateString();

        $appointmentsQuery = Appointment::whereBetween('date', [$dateFrom, $dateTo]);

        $totalAppointments = (clone $appointmentsQuery)->count();
        $completed = (clone $appointmentsQuery)->where('status', 'completed')->count();
        $cancelled = (clone $appointmentsQuery)->where('status', 'cancelled')->count();
        $pending = (clone $appointmentsQuery)->where('status', 'pending')->count();
        $confirmed = (clone $appointmentsQuery)->whereIn('status', ['confirmed', 'in_progress'])->count();

        $totalRevenue = Invoice::query()
            ->whereHas('appointment', fn ($query) => $query->whereBetween('date', [$dateFrom, $dateTo]))
            ->sum('amount_paid');

        $membershipRows = ClientMembership::with(['client', 'plan', 'receiver'])
            ->whereBetween('paid_at', [$from, $to])
            ->latest('paid_at')
            ->get();
        $membershipRevenue = (float) $membershipRows->sum(fn ($membership) => (float) $membership->price_paid);
        $membershipCount = $membershipRows->count();

        $appointments = Appointment::with(['client', 'service', 'services', 'participants.services', 'participants.serviceAssignments.staff', 'serviceAssignments.staff', 'assignedStaffMembers', 'invoice'])
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->orderBy('date')
            ->orderBy('time')
            ->get();

        $topServices = DB::table('appointment_participant_service')
            ->join('appointment_participants', 'appointment_participants.id', '=', 'appointment_participant_service.appointment_participant_id')
            ->join('appointments', 'appointments.id', '=', 'appointment_participants.appointment_id')
            ->join('services', 'services.id', '=', 'appointment_participant_service.service_id')
            ->whereBetween('appointments.date', [$dateFrom, $dateTo])
            ->where('appointments.status', '!=', 'cancelled')
            ->where('appointment_participant_service.status', '!=', 'rescheduled')
            ->select('services.id', 'services.name', DB::raw('COUNT(*) as total'))
            ->groupBy('services.id', 'services.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => (object) [
                'service' => (object) ['id' => $row->id, 'name' => $row->name],
                'total' => (int) $row->total,
            ]);

        $salesRows = $appointments
            ->where('status', 'completed')
            ->values();

        $clientRows = $appointments->flatMap(function ($appointment) {
            $participants = $appointment->participants->isNotEmpty()
                ? $appointment->participants
                : collect([(object) ['name' => $appointment->full_name, 'position' => 1, 'services' => $appointment->services]]);
            return $participants->map(function ($participant) use ($appointment) {
                $name = $participant->display_name ?? ($participant->name ?: $appointment->full_name);
                $serviceTotal = (float) $participant->services
                    ->reject(fn ($service) => ($service->pivot->status ?? 'scheduled') === 'rescheduled')
                    ->sum(fn ($service) => (float) ($service->pivot->price_at_booking ?? $service->price));
                $appointmentTotal = max(0.01, (float) $appointment->services_total);
                return [
                    'key' => ($participant->position === 1 && $appointment->client_id ? 'client:'.$appointment->client_id : 'guest:'.mb_strtolower(trim($name)).'|'.$appointment->contact_number),
                    'name' => $name, 'contact' => $appointment->contact_number,
                    'email' => $participant->position === 1 ? $appointment->email : null,
                    'photo_url' => $participant->position === 1 ? $appointment->client?->photo_url : null,
                    'date' => $appointment->date,
                    'spent' => (float) ($appointment->invoice?->amount_paid ?? 0) * ($serviceTotal / $appointmentTotal),
                ];
            });
        })->groupBy('key')->map(function ($visits) {
            $first = $visits->first();
            return [
                'name' => $first['name'], 'contact' => $first['contact'],
                'email' => $visits->pluck('email')->filter()->first(),
                'photo_url' => $visits->pluck('photo_url')->filter()->first(),
                'visits' => $visits->count(), 'last_visit' => $visits->max('date'),
                'total_spent' => $visits->sum('spent'),
            ];
        })
            ->sortBy('name')
            ->values();

        return compact(
            'range',
            'from',
            'to',
            'totalAppointments',
            'completed',
            'cancelled',
            'pending',
            'confirmed',
            'totalRevenue',
            'membershipRows',
            'membershipRevenue',
            'membershipCount',
            'topServices',
            'appointments',
            'salesRows',
            'clientRows'
        );
    }

    private function resolveDateRange(Request $request): array
    {
        $range = in_array($request->range, ['today', 'yesterday', 'week', 'month', 'last_month', 'custom'], true)
            ? $request->range : 'month';

        switch ($range) {
            case 'today':
                $from = Carbon::now()->startOfDay();
                $to = Carbon::now()->endOfDay();
                break;
            case 'yesterday':
                $from = Carbon::now()->subDay()->startOfDay();
                $to = Carbon::now()->subDay()->endOfDay();
                break;
            case 'week':
                $from = Carbon::now()->startOfWeek();
                $to = Carbon::now()->endOfWeek();
                break;
            case 'last_month':
                $from = Carbon::now()->subMonth()->startOfMonth();
                $to = Carbon::now()->subMonth()->endOfMonth();
                break;
            case 'custom':
                try {
                    $from = $request->from ? Carbon::parse($request->from)->startOfDay() : Carbon::now()->startOfMonth();
                    $to = $request->to ? Carbon::parse($request->to)->endOfDay() : Carbon::now()->endOfMonth();
                } catch (\Throwable) {
                    $from = Carbon::now()->startOfMonth();
                    $to = Carbon::now()->endOfMonth();
                }
                if ($from->greaterThan($to)) [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                break;
            default:
                $range = 'month';
                $from = Carbon::now()->startOfMonth();
                $to = Carbon::now()->endOfMonth();
                break;
        }

        if ($from->diffInDays($to) >= self::MAX_REPORT_DAYS) {
            $from = $to->copy()->subDays(self::MAX_REPORT_DAYS - 1)->startOfDay();
        }

        return [$from, $to, $range];
    }
}
