<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Notifications\BookingStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * Tampilkan daftar pembayaran untuk diverifikasi admin.
     */
    public function index(Request $request): View
    {
        Booking::expireOverdue();

        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));
        $date = $request->query('date');

        $payments = Payment::with(['booking.user', 'booking.car'])
            ->when($status, fn ($q) => $q->where('payment_status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $term = '%' . mb_strtolower($search) . '%';
                $cleanId = ltrim($search, '#');

                $q->where(function ($sub) use ($term, $cleanId) {
                    $sub->whereRaw('LOWER(payment_method) LIKE ?', [$term])
                        ->orWhereHas('booking', function ($b) use ($term, $cleanId) {
                            $b->whereRaw('LOWER(borrower_name) LIKE ?', [$term])
                                ->orWhereRaw('LOWER(borrower_phone) LIKE ?', [$term])
                                ->orWhereHas('user', fn ($u) => $u
                                    ->whereRaw('LOWER(name) LIKE ?', [$term])
                                    ->orWhereRaw('LOWER(email) LIKE ?', [$term]))
                                ->orWhereHas('car', fn ($c) => $c->withTrashed()
                                    ->whereRaw('LOWER(brand) LIKE ?', [$term])
                                    ->orWhereRaw('LOWER(name) LIKE ?', [$term])
                                    ->orWhereRaw('LOWER(plate_number) LIKE ?', [$term]));

                            if (ctype_digit($cleanId)) {
                                $b->orWhere('id', (int) $cleanId);
                            }
                        });
                });
            })
            ->when($date, fn ($q) => $q->whereDate('created_at', $date))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.payments.index', compact('payments', 'status', 'search', 'date'));
    }

    /**
     * Verifikasi pembayaran customer dan konfirmasi booking.
     */
    public function verify(Payment $payment): RedirectResponse
    {
        // ini validasi: pastikan pembayaran belum terverifikasi, booking belum batal, dan ongkos antar sudah final
        if ($payment->payment_status === 'verified') {
            return back()->with('error', 'Pembayaran ini sudah diverifikasi sebelumnya.');
        }

        if ($payment->booking && $payment->booking->booking_status === 'cancelled') {
            return back()->with('error', 'Booking ini sudah dibatalkan, pembayaran tidak dapat diverifikasi.');
        }

        if ($payment->booking?->isAwaitingDeliveryFee()) {
            return back()->with('error', 'Ongkos antar booking ini belum dikonfirmasi Admin. Nominal pembayaran belum final.');
        }

        // Tunai: admin hanya menyetujui pesanan. Status bayar tetap pending (unpaid) dan baru menjadi
        // verified saat tombol "Terima Pembayaran Tunai & Serah Terima Unit" ditekan.
        if ($payment->isCash()) {
            // ini validasi: pesanan tunai harus masih pending untuk disetujui
            if (! $payment->booking || $payment->booking->booking_status !== 'pending') {
                return back()->with('error', 'Pesanan tunai ini sudah dikonfirmasi. Pembayaran tunai diterima saat serah terima unit.');
            }

            $payment->booking->update(['booking_status' => 'confirmed', 'expired_at' => null]);

            if ($payment->booking->user) {
                try {
                    $payment->booking->user->notify(new BookingStatusNotification(
                        'Pesanan Tunai Dikonfirmasi',
                        "Pesanan #{$payment->booking->id} dikonfirmasi. Silakan bayar tunai saat pengambilan unit.",
                        route('customer.rentals.show', $payment->booking),
                        'success'
                    ));
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            \App\Models\AdminActivityLog::log('booking.cash_confirmed', $payment->booking, "Pesanan tunai #{$payment->booking_id} dikonfirmasi (bayar saat serah terima).");

            return back()->with('success', 'Pesanan tunai dikonfirmasi. Status bayar tetap belum dibayar sampai tombol "Terima Pembayaran Tunai & Serah Terima Unit" ditekan.');
        }

        DB::transaction(function () use ($payment): void {
            $payment->update([
                'payment_status' => 'verified',
                'paid_at' => $payment->paid_at ?? now(),
            ]);

            if ($payment->booking && $payment->booking->booking_status === 'pending') {
                $payment->booking->update([
                    'booking_status' => 'confirmed',
                    'expired_at' => null,
                    'deposit_status' => $payment->booking->deposit_amount > 0 ? 'held' : 'unpaid',
                ]);
            } elseif ($payment->booking && $payment->booking->deposit_amount > 0) {
                $payment->booking->update(['deposit_status' => 'held']);
            }
        });

        if ($payment->booking?->user) {
            try {
                $payment->booking->user->notify(new BookingStatusNotification(
                    'Pembayaran Diverifikasi',
                    "Pembayaran untuk booking #{$payment->booking->id} telah diverifikasi. Status booking kini Confirmed.",
                    route('customer.rentals.show', $payment->booking),
                    'success'
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        \App\Models\AdminActivityLog::log('payment.verified', $payment, "Pembayaran #{$payment->id} untuk booking #{$payment->booking_id} diverifikasi.");

        return back()->with('success', 'Pembayaran diverifikasi dan status booking menjadi Confirmed.');
    }

    /**
     * Tolak bukti pembayaran customer.
     */
    public function reject(Payment $payment): RedirectResponse
    {
        // ini validasi: pembayaran yang sudah verified tidak dapat ditolak
        if ($payment->payment_status === 'verified') {
            return back()->with('error', 'Pembayaran yang sudah terverifikasi tidak dapat ditolak.');
        }

        // Tunai: tidak ada bukti yang bisa diunggah ulang, jadi penolakan = pesanan dibatalkan.
        if ($payment->isCash()) {
            DB::transaction(function () use ($payment): void {
                $payment->update(['payment_status' => 'rejected']);

                if ($payment->booking && $payment->booking->booking_status === 'pending') {
                    $payment->booking->update([
                        'booking_status' => 'cancelled',
                        'cancelled_reason' => 'Pesanan tunai ditolak oleh admin.',
                    ]);
                }
            });

            if ($payment->booking?->user) {
                try {
                    $payment->booking->user->notify(new BookingStatusNotification(
                        'Pesanan Tunai Ditolak',
                        "Pesanan #{$payment->booking->id} ditolak/dibatalkan oleh admin.",
                        route('customer.rentals.show', $payment->booking),
                        'warning'
                    ));
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            \App\Models\AdminActivityLog::log('payment.rejected', $payment, "Pesanan tunai #{$payment->booking_id} ditolak dan dibatalkan.");

            return back()->with('success', 'Pesanan tunai ditolak dan dibatalkan.');
        }

        DB::transaction(function () use ($payment): void {
            $payment->update(['payment_status' => 'rejected']);

            // Beri waktu baru agar customer sempat mengunggah ulang bukti yang benar.
            if ($payment->booking && $payment->booking->booking_status === 'pending') {
                $payment->booking->update([
                    'expired_at' => now()->addMinutes((int) \App\Models\Setting::get('payment_deadline_minutes')),
                ]);
            }
        });

        if ($payment->booking?->user) {
            try {
                $payment->booking->user->notify(new BookingStatusNotification(
                    'Pembayaran Ditolak',
                    "Bukti pembayaran untuk booking #{$payment->booking->id} ditolak. Silakan unggah ulang bukti pembayaran yang valid.",
                    route('customer.rentals.show', $payment->booking),
                    'warning'
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        \App\Models\AdminActivityLog::log('payment.rejected', $payment, "Pembayaran #{$payment->id} untuk booking #{$payment->booking_id} ditolak.");

        return back()->with('success', 'Pembayaran ditandai sebagai Ditolak (Rejected). Customer dapat mengunggah ulang bukti.');
    }
}