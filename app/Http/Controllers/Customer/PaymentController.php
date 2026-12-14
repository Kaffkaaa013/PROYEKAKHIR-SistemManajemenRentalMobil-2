<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\PublicStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * Tampilkan daftar tagihan & riwayat pembayaran milik customer.
     */
    public function index(Request $request): View
    {
        Booking::expireOverdue();

        $bookings = $request->user()
            ->bookings()
            ->with(['car', 'payment'])
            ->where('booking_status', '!=', 'cancelled')
            ->latest()
            ->get();

        return view('customer.payments.index', compact('bookings'));
    }

    /**
     * Unggah atau perbarui bukti pembayaran untuk booking tertentu.
     */
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        if ($booking->user_id !== $request->user()->id) {
            abort(403);
        }

        Booking::expireOverdue();
        $booking->refresh();

        if ($booking->booking_status === 'cancelled') {
            return back()->with('error', 'Booking dibatalkan karena melewati tenggat pembayaran atau telah dibatalkan.');
        }

        if ($booking->booking_status !== 'pending') {
            return back()->with('error', 'Pembayaran hanya dapat diunggah untuk booking berstatus pending.');
        }

        if ($booking->isAwaitingDeliveryFee()) {
            return back()->with('error', 'Ongkos antar masih menunggu konfirmasi Admin. Anda dapat membayar setelah nominal final ditetapkan.');
        }

        $existing = $booking->payment;

        // Tunai: tidak ada instruksi transfer / upload bukti. Bayar saat pengambilan unit setelah admin mengonfirmasi.
        if ($existing && $existing->isCash()) {
            return back()->with('error', 'Pesanan Anda menggunakan pembayaran Tunai: tidak perlu mengunggah bukti. Bayar saat pengambilan unit setelah dikonfirmasi admin.');
        }

        if ($existing && $existing->payment_status === 'verified') {
            return back()->with('error', 'Pembayaran sudah terverifikasi.');
        }

        // Bukti sudah diunggah dan belum ditolak -> menunggu admin; form upload disembunyikan.
        if ($existing && $existing->proof_image && $existing->payment_status === 'pending') {
            return back()->with('error', 'Bukti pembayaran sudah diunggah dan sedang menunggu verifikasi admin.');
        }

        // VALIDASI: memeriksa dan membatasi input dari request
        $validated = $request->validate([
            'payment_method' => ['required', 'in:Transfer Bank,E-Wallet'],
            'proof_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Unggah bukti hanya untuk Transfer Bank atau E-Wallet. Untuk Tunai, bayar saat pengambilan unit.',
            'proof_image.required' => 'Bukti pembayaran wajib diunggah.',
            'proof_image.image' => 'File bukti harus berupa gambar.',
            'proof_image.max' => 'Ukuran gambar maksimal 2MB.',
        ]);

        $payment = $booking->payment;
        if ($payment && $payment->proof_image) {
            PublicStorageService::delete($payment->proof_image);
        }

        $proofPath = PublicStorageService::store($request->file('proof_image'), 'payments');

        Payment::updateOrCreate(
            ['booking_id' => $booking->id],
            [
                'payment_method' => $validated['payment_method'],
                'amount' => (float) $booking->total_price + (float) $booking->deposit_amount,
                'proof_image' => $proofPath,
                'payment_status' => 'pending',
                'paid_at' => now(),
            ]
        );

        // Beri admin waktu untuk memverifikasi; setelah batas ini pesanan yang belum diverifikasi dibatalkan otomatis.
        $booking->update([
            'expired_at' => now()->addMinutes((int) Setting::get('verification_window_minutes')),
        ]);

        return back()->with('success', 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi admin.');
    }
}
