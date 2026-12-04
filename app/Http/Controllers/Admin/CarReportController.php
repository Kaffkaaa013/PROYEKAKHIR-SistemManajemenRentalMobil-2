<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\CarReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
     * Admin menandai laporan selesai; mobil kembali Available jika tidak ada laporan terbuka lain.
     */
    public function resolve(Request $request, CarReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'resolution_note' => ['nullable', 'string', 'max:500'],
        ]);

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