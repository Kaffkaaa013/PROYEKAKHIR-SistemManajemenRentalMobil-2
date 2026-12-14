<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Car;
use App\Models\CarReport;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarReportController extends Controller
{
    /**
     * Daftar booking yang bisa dilaporkan + status laporan masalah customer.
     */
    public function index(Request $request): View
    {
        $bookings = $request->user()
            ->bookings()
            ->with('car')
            ->whereIn('booking_status', ['ongoing', 'completed'])
            ->latest()
            ->get();

        $openReports = CarReport::open()
            ->where('reported_by', $request->user()->id)
            ->get()
            ->keyBy('car_id');

        return view('customer.car-reports.index', compact('bookings', 'openReports'));
    }

    /**
     * Form laporan masalah mobil untuk booking yang pernah disewa customer.
     */
    public function create(Request $request, Booking $booking): View|RedirectResponse
    {
        if ($error = $this->cannotReport($request, $booking)) {
            return redirect()->route('customer.rentals.show', $booking)->with('error', $error);
        }

        $booking->load('car');
        $existingReport = $this->openReport($request, $booking);

        return view('customer.rentals.report-issue', [
            'booking' => $booking,
            'issueTypes' => CarReport::ISSUE_TYPES,
            'existingReport' => $existingReport,
        ]);
    }

    /**
     * Simpan laporan: mobil otomatis berstatus Maintenance dan Admin diberi notifikasi.
     */
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        if ($error = $this->cannotReport($request, $booking)) {
            return redirect()->route('customer.rentals.show', $booking)->with('error', $error);
        }

        if ($this->openReport($request, $booking)) {
            return back()->with('error', 'Anda sudah memiliki laporan yang masih diproses untuk mobil ini.');
        }

        // VALIDASI: memeriksa dan membatasi input dari request
        $validated = $request->validate([
            'issue_type' => ['required', Rule::in(array_keys(CarReport::ISSUE_TYPES))],
            'description' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'issue_type.required' => 'Pilih jenis masalah terlebih dahulu.',
            'description.required' => 'Jelaskan masalah atau kebutuhan servis mobil.',
            'description.min' => 'Keterangan terlalu singkat.',
        ]);

        /** @var array{message: string, bookings: mixed}|null $rejection */
        $rejection = null;

        $report = DB::transaction(function () use ($request, $booking, $validated, &$rejection): ?CarReport {
            $car = Car::whereKey($booking->car_id)->lockForUpdate()->firstOrFail();

            // Berbeda dengan laporan internal admin: booking ongoing milik pelapor sendiri TIDAK menghalangi
            // (justru itu skenario utama — mobil bermasalah saat sedang disewa). Yang menghalangi hanyalah
            // pesanan mendatang (pending/confirmed) yang masih menunggu unit ini.
            if (! in_array($car->status, Car::PROBLEM_STATUSES, true)) {
                $upcoming = $car->problemStatusBlockers()['upcoming'];

                if ($upcoming->isNotEmpty()) {
                    $rejection = [
                        'message' => 'Mobil ini masih memiliki pesanan mendatang yang belum diproses. Hubungi Admin untuk penanganan prioritas.',
                        'bookings' => $upcoming,
                    ];

                    return null;
                }
            }

            $report = CarReport::create([
                'car_id' => $car->id,
                'reported_by' => $request->user()->id,
                'issue_type' => $validated['issue_type'],
                'description' => trim($validated['description']),
                'status' => 'open',
            ]);

            $car->update(['status' => 'maintenance']);

            return $report;
        });

        if (! $report) {
            return back()
                ->withInput()
                ->with('error', $rejection['message'] ?? 'Mobil tidak dapat dilaporkan bermasalah.')
                ->with('blocking_bookings', $rejection['bookings'] ?? []);
        }

        $carName = trim($booking->car->brand . ' ' . $booking->car->name) . ' (' . $booking->car->plate_number . ')';
        $message = "Customer {$request->user()->name} melaporkan {$carName} (booking #{$booking->id}): "
            . CarReport::ISSUE_TYPES[$report->issue_type] . '.';

        User::where('role', User::ROLE_ADMIN)->each(function (User $admin) use ($message): void {
            try {
                $admin->notify(new BookingStatusNotification(
                    'Laporan Masalah Mobil dari Customer',
                    $message,
                    route('admin.car-reports.index'),
                    'warning'
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        });

        return redirect()->route('customer.rentals.show', $booking)
            ->with('success', 'Laporan masalah berhasil dikirim. Mobil akan ditinjau Admin dan sementara tidak tampil untuk disewa.');
    }

    /**
     * Cek apakah customer boleh melaporkan masalah untuk booking ini.
     */
    private function cannotReport(Request $request, Booking $booking): ?string
    {
        if ($booking->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke booking ini.');
        }

        if (! in_array($booking->booking_status, ['ongoing', 'completed'], true)) {
            return 'Laporan masalah hanya dapat diajukan untuk booking yang sedang/selesai disewa.';
        }

        return null;
    }

    /**
     * Laporan open milik customer ini untuk mobil pada booking tersebut.
     */
    private function openReport(Request $request, Booking $booking): ?CarReport
    {
        return CarReport::open()
            ->where('car_id', $booking->car_id)
            ->where('reported_by', $request->user()->id)
            ->latest()
            ->first();
    }
}
