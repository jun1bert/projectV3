<?php

// app/Http/Controllers/WelcomeController.php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\GalleryImage;
use App\Models\Service;

class WelcomeController extends Controller
{
    public function index()
    {
        $galleryImages = GalleryImage::where('is_published', true)
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get();

        $services = Service::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $bookedSlots = Appointment::query()
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->where(function ($query) {
                $query->where('booking_type', 'online')
                    ->orWhereNull('booking_type');
            })
            ->selectRaw('date, SUM(COALESCE(party_size, 1)) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        return view('welcome', compact('galleryImages', 'services', 'bookedSlots'));
    }

    public function catalog()
    {
        $services = Service::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return view('service-catalog', compact('services'));
    }
}
