<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Service;
use Illuminate\Support\Facades\Auth;

class CustomerBookingController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $contact = str_starts_with((string) $user->phone, '+63')
            ? '0'.substr($user->phone, 3)
            : $user->phone;

        $client = $user->client;
        if (! $client) {
            $client = Client::whereNull('user_id')
                ->where('contact_number', $contact)
                ->where('full_name', $user->name)
                ->first();

            if ($client) {
                $client->update([
                    'user_id' => $user->id,
                    'email' => $client->email ?: $user->email,
                ]);
            }
        }

        $relations = ['service', 'services', 'participants.services', 'servicePackage', 'assignedStaffMembers', 'invoice'];
        $upcoming = $client
            ? $client->appointments()->with($relations)
                ->whereDate('date', '>=', now()->toDateString())
                ->whereNotIn('status', ['completed', 'cancelled'])
                ->orderBy('date')->orderBy('time')->limit(12)->get()
            : collect();
        $history = $client
            ? $client->appointments()->with($relations)
                ->where(function ($query) {
                    $query->whereDate('date', '<', now()->toDateString())
                        ->orWhereIn('status', ['completed', 'cancelled']);
                })
                ->orderByDesc('date')->orderByDesc('time')
                ->paginate(15, ['*'], 'history_page')->withQueryString()
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);
        $packages = $client
            ? $client->servicePackages()
                ->with(['service', 'appointments' => fn ($query) => $query->orderBy('date')->orderBy('time')])
                ->orderByDesc('created_at')
                ->get()
            : collect();
        $services = Service::where('is_active', true)->orderBy('category')->orderBy('name')->get();
        $bookingClient = $client;
        return view('customer.bookings.index', compact('upcoming', 'history', 'packages', 'services', 'bookingClient'));
    }
}
