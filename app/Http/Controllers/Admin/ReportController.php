<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to, $status] = $this->filters($request);

        $bookings = $this->query($from, $to, $status)->latest()->paginate(15)->withQueryString();

        return view('admin.reports.index', [
            'bookings' => $bookings,
            'summary' => $this->summary($from, $to, $status),
            'from' => $from?->toDateString() ?? '',
            'to' => $to?->toDateString() ?? '',
            'status' => $status,
        ]);
    }

    public function print(Request $request): View
    {
        [$from, $to, $status] = $this->filters($request);

        return view('admin.reports.print', [
            'bookings' => $this->query($from, $to, $status)->latest()->get(),
            'summary' => $this->summary($from, $to, $status),
            'from' => $from?->toDateString() ?? '',
            'to' => $to?->toDateString() ?? '',
            'status' => $status,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to, $status] = $this->filters($request);
        $rangeLabel = ($from ? $from->toDateString() : 'semua') . '_' . ($to ? $to->toDateString() : now()->toDateString());
        $filename = 'laporan-rentcar-' . $rangeLabel . '.csv';

        return response()->streamDownload(function () use ($from, $to, $status): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['ID', 'Tanggal Order', 'Customer', 'Peminjam', 'Mobil', 'Mulai', 'Selesai', 'Hari', 'Sopir', 'Biaya Sopir', 'Total Sewa', 'Status Booking', 'Status Bayar', 'Denda Telat', 'Denda Kerusakan', 'Total Denda', 'Status Denda']);

            // Cegah formula injection di Excel/Sheets: awali sel teks berbahaya dengan tanda petik.
            $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;

            $this->query($from, $to, $status)->orderBy('id')->chunkById(200, function ($rows) use ($out, $safe): void {
                foreach ($rows as $b) {
                    fputcsv($out, [
                        $b->id,
                        $b->created_at->format('Y-m-d H:i'),
                        $safe($b->user->name ?? '-'),
                        $safe($b->borrower_name ?? '-'),
                        $safe(trim(($b->car->brand ?? '') . ' ' . ($b->car->name ?? ''))),
                        $b->start_date->format('Y-m-d H:i'),
                        $b->end_date->format('Y-m-d H:i'),
                        $b->total_days,
                        $b->with_driver ? 'Ya' : 'Tidak',
                        (float) $b->driver_fee,
                        (float) $b->total_price,
                        $b->booking_status,
                        $b->payment->payment_status ?? '-',
                        (float) ($b->carReturn->late_fee ?? 0),
                        (float) ($b->carReturn->denda_kerusakan ?? 0),
                        (float) ($b->carReturn->total_fine ?? 0),
                        $b->carReturn->fine_status ?? '-',
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: ?Carbon, 1: ?Carbon, 2: ?string} */
    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', 'in:pending,confirmed,ongoing,completed,cancelled'],
        ]);

        $from = ! empty($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : null;
        $to = ! empty($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : null;

        return [$from, $to, $validated['status'] ?? null];
    }

    private function query(?Carbon $from, ?Carbon $to, ?string $status): Builder
    {
        return Booking::query()
            ->with(['user', 'car', 'payment', 'carReturn'])
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->when($status, fn ($q) => $q->where('booking_status', $status));
    }

    /**
     * Pendapatan = total sewa (tanpa deposit) dari booking terverifikasi (aktif/selesai/batal saat ongoing)
     * + denda yang sudah lunas (sinkron dengan DashboardController).
     *
     * @return array<string, float|int>
     */
    private function summary(?Carbon $from, ?Carbon $to, ?string $status): array
    {
        $rows = $this->query($from, $to, $status)->get();

        $paid = $rows->filter(function ($b) {
            $isCancelledOngoing = $b->cancel_requested_at !== null
                || str_contains((string) ($b->carReturn?->condition_description ?? ''), '[PERMINTAAN_PEMBATALAN]');

            if ($b->payment?->payment_method === 'Tunai') {
                return in_array($b->booking_status, ['ongoing', 'completed'], true) || $isCancelledOngoing;
            }

            if ($b->payment?->payment_status !== 'verified') {
                return false;
            }

            return $b->booking_status !== 'cancelled' || $isCancelledOngoing;
        });

        $rental = (float) $paid->sum(fn ($b) => (float) $b->total_price); // tanpa deposit
        $driver = (float) $paid->sum(fn ($b) => (float) $b->driver_fee);
        $fines = (float) $rows->filter(fn ($b) => $b->carReturn?->fine_status === 'paid')
            ->sum(fn ($b) => (float) $b->carReturn->total_fine);
        $depositHeld = (float) $rows->filter(fn ($b) => $b->deposit_status === 'held')->sum(fn ($b) => (float) $b->deposit_amount);
        $fineReceivable = (float) $rows->filter(fn ($b) => in_array($b->carReturn?->fine_status, ['unpaid', 'waiting'], true))
            ->sum(fn ($b) => (float) ($b->carReturn->fine_amount_due > 0 ? $b->carReturn->fine_amount_due : $b->carReturn->total_fine));

        return [
            'transactions' => $rows->count(),
            'completed' => $rows->where('booking_status', 'completed')->count(),
            'cancelled' => $rows->where('booking_status', 'cancelled')->count(),
            'rental_revenue' => $rental,
            'driver_revenue' => $driver,
            'fine_revenue' => $fines,
            'total_revenue' => $rental + $fines,
            'deposit_held' => $depositHeld,
            'fine_receivable' => $fineReceivable,
        ];
    }
}