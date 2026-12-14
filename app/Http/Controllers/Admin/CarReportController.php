<?php

namespace App\Http\Controllers\Admin;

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
     * Daftar laporan mobil bermasalah / butuh servis (Admin).
     */
    public function index(Request $request): View
    {
        $this->syncAvailableCars($request->user()->id);

        $status = $request->query('status', 'open');

        $reports = CarReport::with(['car', 'reporter', 'resolver'])
            ->when(in_array($status, ['open', 'resolved'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.car-reports.index', compact('reports', 'status'));
    }

    /**
     * Form lapor mobil bermasalah (Petugas & Admin — memilih unit langsung, tanpa perlu booking).
     */
    public function create(Request $request): View
    {
        $this->syncAvailableCars($request->user()->id);

        $cars = Car::orderBy('brand')->orderBy('name')->get();
        $selectedCarId = $request->integer('car_id') ?: null;

        $myReports = CarReport::with('car')
            ->where('reported_by', $request->user()->id)
            ->latest()
            ->take(8)
            ->get();

        return view('admin.car-reports.create', [
            'cars' => $cars,
            'selectedCarId' => $selectedCarId,
            'issueTypes' => CarReport::ISSUE_TYPES,
            'myReports' => $myReports,
        ]);
    }

    /**
     * Simpan laporan: mobil otomatis berstatus Maintenance (hilang dari halaman Customer) & Admin diberi notifikasi.
     */
    public function store(Request $request): RedirectResponse
    {
        // ini validasi: input form laporan mobil bermasalah
        $validated = $request->validate([
            'car_id' => ['required', Rule::exists('cars', 'id')->whereNull('deleted_at')],
            'issue_type' => ['required', Rule::in(array_keys(CarReport::ISSUE_TYPES))],
            'description' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'car_id.required' => 'Pilih mobil yang dilaporkan.',
            'description.required' => 'Jelaskan masalah atau kebutuhan servis mobil.',
            'description.min' => 'Keterangan terlalu singkat.',
        ]);

        /** @var array{message: string, bookings: mixed}|null $rejection */
        $rejection = null;

        $report = DB::transaction(function () use ($request, $validated, &$rejection): ?CarReport {
            $car = Car::whereKey($validated['car_id'])->lockForUpdate()->firstOrFail();

            // ini validasi: cegah duplikasi laporan terbuka (open) pada mobil yang sama
            if (CarReport::open()->where('car_id', $car->id)->exists()) {
                $rejection = ['message' => 'Mobil ini sudah memiliki laporan masalah yang masih diproses.', 'bookings' => []];

                return null;
            }

            // ini validasi: proteksi agar unit tidak ditandai bermasalah jika masih terikat booking aktif/mendatang
            if (! in_array($car->status, Car::PROBLEM_STATUSES, true)) {
                $rejection = $car->problemStatusRejection();

                if ($rejection) {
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

        $report->load(['car', 'reporter']);

        $upcoming = Booking::where('car_id', $report->car_id)
            ->activeSchedule()
            ->where('end_date', '>=', now())
            ->count();

        $carName = trim($report->car->brand . ' ' . $report->car->name) . ' (' . $report->car->plate_number . ')';
        $message = "{$report->reporter->name} melaporkan {$carName}: " . CarReport::ISSUE_TYPES[$report->issue_type] . '.'
            . ($upcoming > 0 ? " Ada {$upcoming} booking aktif/terjadwal pada mobil ini yang perlu ditindaklanjuti." : '');

        User::where('role', User::ROLE_ADMIN)->each(function (User $admin) use ($message): void {
            try {
                $admin->notify(new BookingStatusNotification(
                    'Laporan Mobil Bermasalah',
                    $message,
                    route('admin.car-reports.index'),
                    'warning'
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        });

        return redirect()->route('admin.car-reports.create')
            ->with('success', 'Laporan terkirim ke Admin. Mobil kini berstatus Maintenance dan tidak tampil di halaman Customer.');
    }

    /**
     * Admin menandai laporan selesai; mobil kembali Available jika tidak ada laporan terbuka lain.
     */
    public function resolve(Request $request, CarReport $report): RedirectResponse
    {
        // ini validasi: input catatan penyelesaian laporan masalah mobil
        $validated = $request->validate([
            'resolution_note' => ['nullable', 'string', 'max:500'],
        ]);

        // ini validasi: pastikan laporan belum berstatus resolved
        if ($report->status === 'resolved') {
            return back()->with('error', 'Laporan ini sudah diselesaikan.');
        }

        DB::transaction(function () use ($request, $report, $validated): void {
            $report->update([
                'status' => 'resolved',
                'resolved_by' => $request->user()->id,
                'resolved_at' => now(),
                'resolution_note' => $validated['resolution_note'] ?? null,
            ]);

            $stillOpen = CarReport::where('car_id', $report->car_id)->open()->exists();
            $car = Car::withTrashed()->find($report->car_id);

            if ($car && ! $stillOpen && $car->status === 'maintenance') {
                $car->update(['status' => 'available']);
            }
        });

        return back()->with('success', 'Laporan diselesaikan. Mobil kembali tersedia jika tidak ada laporan terbuka lainnya.');
    }

    /**
     * Tutup laporan yang masih open apabila status mobil sudah diubah menjadi available.
     */
    private function syncAvailableCars(int $userId): void
    {
        CarReport::where('status', 'open')
            ->whereHas('car', fn ($q) => $q->where('status', 'available'))
            ->update([
                'status' => 'resolved',
                'resolved_by' => $userId,
                'resolved_at' => now(),
                'resolution_note' => 'Status mobil sudah Available.',
            ]);
    }
}