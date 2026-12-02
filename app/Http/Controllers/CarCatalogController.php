<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Car;
use App\Models\CarCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarCatalogController extends Controller
{
    /**
     * Halaman katalog mobil publik dengan filter tanggal ketersediaan & pagination.
     */
    public function index(Request $request): View
    {
        $query = Car::with(['category', 'images'])
            ->visibleToCustomers()
            ->withAvg(['reviews' => fn ($q) => $q->where('is_visible', true)], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->where('is_visible', true)]);

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('brand', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        if ($startDate && $endDate) {
            try {
                $start = Carbon::parse($startDate);
                $end = Carbon::parse($endDate);
                if ($end->greaterThanOrEqualTo($start)) {
                    $query->where('status', 'available')
                        ->whereDoesntHave('bookings', function ($q) use ($start, $end) {
                            $q->activeSchedule()
                                ->where('start_date', '<', $end)
                                ->where('end_date', '>', $start);
                        });
                }
            } catch (\Throwable) {
                // Abaikan format tanggal yang tidak valid
            }
        }

        $cars = $query->latest()->paginate(9)->withQueryString();
        $categories = CarCategory::orderBy('name')->get();

        return view('cars.index', compact('cars', 'categories', 'startDate', 'endDate'));
    }

    /**
     * Halaman detail mobil (publik) beserta ulasan customer & cek ketersediaan tanggal.
     */
    public function show(Car $car, Request $request): View
    {
        // Mobil Maintenance tidak ditampilkan ke customer/publik.
        abort_if($car->status === 'maintenance', 404);

        $car->load(['category', 'images'])
            ->loadAvg(['reviews' => fn ($q) => $q->where('is_visible', true)], 'rating')
            ->loadCount(['reviews' => fn ($q) => $q->where('is_visible', true)]);

        $reviews = $car->reviews()
            ->where('is_visible', true)
            ->with('user:id,name')
            ->latestFirst()
            ->paginate(10);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $availabilityChecked = false;
        $isAvailableForDates = null;

        if ($startDate && $endDate) {
            try {
                $start = Carbon::parse($startDate);
                $end = Carbon::parse($endDate);
                if ($end->greaterThanOrEqualTo($start)) {
                    $availabilityChecked = true;
                    $isAvailableForDates = $car->status === 'available'
                        && ! Booking::hasDateConflict($car->id, $start, $end);
                }
            } catch (\Throwable) {
                // Abaikan format tanggal tidak valid
            }
        }

        return view('cars.show', compact(
            'car',
            'reviews',
            'startDate',
            'endDate',
            'availabilityChecked',
            'isAvailableForDates'
        ));
    }
}
