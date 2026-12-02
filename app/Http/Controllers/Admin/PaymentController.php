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
        $search = $request->query('search');
        $date = $request->query('date');

        $payments = Payment::with(['booking.user', 'booking.car'])
            ->when($status, fn ($q) => $q->where('payment_status', $status))
            ->when($search, function ($q) use ($search) {
                $q->whereHas('booking', function ($b) use ($search) {
                    $b->where('borrower_name', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('car', fn ($c) => $c->withTrashed()->where('brand', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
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
        if ($payment->payment_status === 'verified') {
            return back()->with('error', 'Pembayaran ini sudah diverifikasi sebelumnya.');
        }

        if ($payment->booking && $payment->booking->booking_status === 'cancelled') {
            return back()->with('error', 'Booking ini sudah dibatalkan, pembayaran tidak dapat diverifikasi.');
        }

        if ($payment->booking?->isAwaitingDeliveryFee()) {
            return back()->with('error', 'Ongkos antar booking ini belum dikonfirmasi Admin. Nominal pembayaran belum final.');
        }

        DB::transaction(function () use ($payment): void {
            $payment->update([
                'payment_status' => 'verified',
                'paid_at' => $payment->paid_at ?? now(),
            ]);

            if ($payment->booking && $payment->booking->booking_status === 'pending') {
                $payment->booking->update([
                    'booking_status' => 'confirmed',
                    'deposit_status' => $payment->booking->deposit_amount > 0 ? 'held' : 'unpaid',
                ]);
            } elseif ($payment->booking && $payment->booking->deposit_amount > 0) {
                $payment->booking->update(['deposit_status' => 'held']);
            }
        });

        if ($payment->booking?->user) {
            $payment->booking->user->notify(new BookingStatusNotification(
                'Pembayaran Diverifikasi',
                "Pembayaran untuk booking #{$payment->booking->id} telah diverifikasi. Status booking kini Confirmed.",
                route('customer.rentals.show', $payment->booking),
                'success'
            ));
        }

        \App\Models\AdminActivityLog::log('payment.verified', $payment, "Pembayaran #{$payment->id} untuk booking #{$payment->booking_id} diverifikasi.");

        return back()->with('success', 'Pembayaran diverifikasi dan status booking menjadi Confirmed.');
    }

    /**
     * Tolak bukti pembayaran customer.
     */
    public function reject(Payment $payment): RedirectResponse
    {
        if ($payment->payment_status === 'verified') {
            return back()->with('error', 'Pembayaran yang sudah terverifikasi tidak dapat ditolak.');
        }

        DB::transaction(function () use ($payment): void {
            $payment->update(['payment_status' => 'rejected']);

            // Beri waktu baru agar customer sempat mengunggah ulang bukti yang benar.
            if ($payment->booking && $payment->booking->booking_status === 'pending') {
                $payment->booking->update([
                    'payment_deadline' => now()->addMinutes((int) \App\Models\Setting::get('payment_deadline_minutes')),
                ]);
            }
        });

        if ($payment->booking?->user) {
            $payment->booking->user->notify(new BookingStatusNotification(
                'Pembayaran Ditolak',
                "Bukti pembayaran untuk booking #{$payment->booking->id} ditolak. Silakan unggah ulang bukti pembayaran yang valid.",
                route('customer.rentals.show', $payment->booking),
                'warning'
            ));
        }

        \App\Models\AdminActivityLog::log('payment.rejected', $payment, "Pembayaran #{$payment->id} untuk booking #{$payment->booking_id} ditolak.");

        return back()->with('success', 'Pembayaran ditandai sebagai Ditolak (Rejected). Customer dapat mengunggah ulang bukti.');
    }
}
