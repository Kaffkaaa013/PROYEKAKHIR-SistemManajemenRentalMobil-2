<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\CarReport;
use App\Models\CarReturn;
use App\Models\Payment;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan dashboard admin dengan ringkasan statistik seluruh sistem.
     */
    public function index(): View
    {
        // Statistik ringkasan
        $totalCars = Car::count();
        $availableCars = Car::where('status', 'available')->count();
        $totalCustomers = User::where('role', 'customer')->count();
        $totalBookings = Booking::count();

        // Query pendapatan sewa: non-tunai terverifikasi (aktif/selesai/batal saat ongoing) + tunai yang sudah ongoing/selesai
        $verifiedRevenueQuery = Booking::where(function ($q) {
            $q->whereHas('payment', fn ($p) => $p->where('payment_method', '!=', 'Tunai')->where('payment_status', 'verified'))
                ->where(function ($sub) {
                    $sub->where('booking_status', '!=', 'cancelled')
                        ->orWhereNotNull('cancel_requested_at')
                        ->orWhereHas('carReturn', fn ($r) => $r->where('condition_description', 'like', '%[PERMINTAAN_PEMBATALAN]%'));
                });
        })->orWhere(function ($q) {
            $q->whereHas('payment', fn ($p) => $p->where('payment_method', 'Tunai'))
                ->where(function ($sub) {
                    $sub->whereIn('booking_status', ['ongoing', 'completed'])
                        ->orWhereNotNull('cancel_requested_at')
                        ->orWhereHas('carReturn', fn ($r) => $r->where('condition_description', 'like', '%[PERMINTAAN_PEMBATALAN]%'));
                });
        });

        // Pendapatan = sewa (tanpa deposit) terverifikasi + denda lunas
        $totalRevenue = (float) (clone $verifiedRevenueQuery)->sum('total_price')
            + (float) CarReturn::where('fine_status', 'paid')->sum('total_fine');

        // Status booking breakdown
        $bookingsByStatus = [
            'pending' => Booking::where('booking_status', 'pending')->count(),
            'confirmed' => Booking::where('booking_status', 'confirmed')->count(),
            'ongoing' => Booking::where('booking_status', 'ongoing')->count(),
            'completed' => Booking::where('booking_status', 'completed')->count(),
            'cancelled' => Booking::where('booking_status', 'cancelled')->count(),
        ];

        // Jumlah pembayaran menunggu verifikasi
        $pendingPayments = Payment::where('payment_status', 'pending')->count();

        // 5 booking terbaru
        $recentBookings = Booking::with(['user', 'car', 'payment'])
            ->latest()
            ->take(5)
            ->get();

        // Mobil yang sedang disewa (booking ongoing)
        $ongoingRentals = Booking::with(['user', 'car'])
            ->where('booking_status', 'ongoing')
            ->get();

        // Grafik 6 bulan: satu query, dikelompokkan per bulan
        $monthly = (clone $verifiedRevenueQuery)
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->get(['created_at', 'total_price'])
            ->groupBy(fn ($b) => $b->created_at->format('Y-m'))
            ->map(fn ($g) => (float) $g->sum('total_price'));

        $chartLabels = [];
        $chartRevenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $chartLabels[] = $month->translatedFormat('M Y');
            $chartRevenue[] = $monthly[$month->format('Y-m')] ?? 0;
        }

        // Okupansi armada: mobil ongoing tidak dihitung sebagai tersedia
        $rentedIds = Booking::where('booking_status', 'ongoing')->pluck('car_id')->unique();
        $fleetOccupancy = [
            'available' => Car::where('status', 'available')->whereNotIn('id', $rentedIds)->count(),
            'rented' => $rentedIds->count(),
            'maintenance' => Car::where('status', 'maintenance')->count(),
        ];

        $openReportsCount = CarReport::open()->count();
        $openReports = CarReport::open()->with(['car', 'reporter'])->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'openReportsCount',
            'openReports',
            'totalCars',
            'availableCars',
            'totalCustomers',
            'totalBookings',
            'totalRevenue',
            'bookingsByStatus',
            'pendingPayments',
            'recentBookings',
            'ongoingRentals',
            'chartLabels',
            'chartRevenue',
            'fleetOccupancy'
        ));
    }
}