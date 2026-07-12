<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientMembership;
use App\Models\MembershipPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MembershipController extends Controller
{
    public function index(Request $request)
    {
        $plans = MembershipPlan::orderByDesc('is_active')->orderBy('name')->get();
        $clients = Client::with(['activeMembership.plan', 'latestMembership.plan'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->search);
                $query->where(function ($match) use ($search) {
                    $match->where('full_name', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('full_name')
            ->limit(60)
            ->get();
        $memberships = ClientMembership::with(['client', 'plan', 'receiver'])
            ->latest()
            ->limit(80)
            ->get();

        return view('memberships.index', compact('plans', 'clients', 'memberships'));
    }

    public function storePlan(Request $request)
    {
        $this->authorizePlanManagement();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'price' => 'required|numeric|min:0|max:999999.99',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:0|max:999999.99',
            'is_active' => 'nullable|boolean',
        ]);

        MembershipPlan::create($validated + ['is_active' => $request->boolean('is_active', true)]);

        return back()->with('success', 'Membership plan created.');
    }

    public function updatePlan(Request $request, MembershipPlan $plan)
    {
        $this->authorizePlanManagement();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'price' => 'required|numeric|min:0|max:999999.99',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|numeric|min:0|max:999999.99',
            'is_active' => 'nullable|boolean',
        ]);

        $plan->update($validated + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Membership plan updated.');
    }

    public function enroll(Request $request)
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'management', 'reception'], true), 403);

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'membership_plan_id' => 'required|exists:membership_plans,id',
            'starts_at' => 'required|date',
            'expires_at' => 'required|date|after_or_equal:starts_at',
            'price_paid' => 'required|numeric|min:0|max:999999.99',
            'payment_method' => 'required|in:cash,gcash,card',
            'notes' => 'nullable|string|max:1000',
        ]);

        ClientMembership::create($validated + [
            'status' => 'active',
            'paid_at' => now(),
            'received_by' => Auth::id(),
        ]);

        return back()->with('success', 'Client membership activated.');
    }

    public function updateMembership(Request $request, ClientMembership $membership)
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'management', 'reception'], true), 403);

        $validated = $request->validate([
            'membership_plan_id' => 'required|exists:membership_plans,id',
            'starts_at' => 'required|date',
            'expires_at' => 'required|date|after_or_equal:starts_at',
            'status' => 'required|in:active,paused,cancelled,expired',
            'price_paid' => 'required|numeric|min:0|max:999999.99',
            'payment_method' => 'required|in:cash,gcash,card',
            'notes' => 'nullable|string|max:1000',
        ]);

        $membership->update($validated);

        return back()->with('success', 'Client membership updated.');
    }

    public function cancel(ClientMembership $membership)
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'management', 'reception'], true), 403);

        $membership->update(['status' => 'cancelled']);

        return back()->with('success', 'Membership cancelled.');
    }

    public function updateClientPhoto(Request $request, Client $client)
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'management', 'reception'], true), 403);

        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($client->photo_path) {
            Storage::disk('public')->delete($client->photo_path);
        }

        $client->update([
            'photo_path' => $request->file('photo')->store('client-photos', 'public'),
        ]);

        return back()->with('success', 'Client photo updated.');
    }

    public function removeClientPhoto(Client $client)
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'management', 'reception'], true), 403);

        if ($client->photo_path) {
            Storage::disk('public')->delete($client->photo_path);
        }

        $client->update(['photo_path' => null]);

        return back()->with('success', 'Client photo removed.');
    }

    private function authorizePlanManagement(): void
    {
        abort_unless(in_array(Auth::user()->role, ['admin', 'management'], true), 403);
    }
}
