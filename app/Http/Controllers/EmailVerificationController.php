<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    /**
     * Tampilkan halaman pemberitahuan verifikasi email.
     */
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route($request->user()->dashboardRoute());
        }

        return view('auth.verify-email');
    }

    /**
     * Proses verifikasi email via tautan bertanda tangan.
     */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route($request->user()->dashboardRoute())->with('info', 'Email sudah terverifikasi sebelumnya.');
        }

        if (! hash_equals(sha1($request->user()->getEmailForVerification()), (string) $request->route('hash'))) {
            abort(403, 'Tautan verifikasi tidak valid.');
        }

        $request->fulfill();

        event(new Verified($request->user()));

        return redirect()->route($request->user()->dashboardRoute())->with('success', 'Email berhasil diverifikasi. Selamat menggunakan RentCar!');
    }

    /**
     * Kirim ulang email verifikasi (dibatasi agar tidak spam).
     */
    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route($request->user()->dashboardRoute());
        }

        $throttleKey = 'verify-resend:' . $request->user()->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($throttleKey) / 60));

            return back()->with('error', "Terlalu banyak permintaan. Coba lagi dalam {$minutes} menit.");
        }

        RateLimiter::hit($throttleKey, 300);

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Email verifikasi telah dikirim ulang. Periksa inbox/spam Anda.');
    }
}
