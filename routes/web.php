<?php

use App\Http\Controllers\Admin\CarController as AdminCarController;
use App\Http\Controllers\Admin\CarReportController as AdminCarReportController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FineController as AdminFineController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\RentalController as AdminRentalController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarCatalogController;
use App\Http\Controllers\Customer\CarReportController as CustomerCarReportController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\FineController as CustomerFineController;
use App\Http\Controllers\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Customer\RentalController as CustomerRentalController;
use App\Http\Controllers\Customer\ReviewController as CustomerReviewController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Halaman Utama & Detail Mobil (publik, menampilkan ulasan)
Route::get('/', [HomepageController::class, 'index'])->name('homepage');
Route::get('/cars', [CarCatalogController::class, 'index'])->name('cars.index');
Route::get('/cars/{car}', [CarCatalogController::class, 'show'])->name('cars.show');

// Halaman legal statis (publik)
Route::view('/kebijakan-privasi', 'privacy-policy')->name('privacy');
Route::view('/syarat-ketentuan', 'terms-conditions')->name('terms');

// Rute Autentikasi untuk Tamu (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Rute Autentikasi Pengguna Masuk (Auth)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Verifikasi Email
    Route::get('/email/verify', [\App\Http\Controllers\EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [\App\Http\Controllers\EmailVerificationController::class, 'verify'])
        ->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [\App\Http\Controllers\EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');

    // Edit Profil & Ganti Password (semua role)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Dashboard redirect otomatis berdasarkan role
    Route::get('/dashboard', function () {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        return redirect()->route($user->dashboardRoute());
    })->name('dashboard');
});

/*
|--------------------------------------------------------------------------
| Khusus Admin (role:admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Data master armada: mobil, kategori, driver (khusus admin)
    Route::resource('cars', AdminCarController::class)->except(['show']);
    Route::resource('categories', AdminCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('drivers', \App\Http\Controllers\Admin\DriverController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('/drivers/{driver}/toggle-status', [\App\Http\Controllers\Admin\DriverController::class, 'toggleStatus'])->name('drivers.toggle-status');

    // Laporan mobil bermasalah: daftar & penyelesaian (admin saja)
    Route::get('/car-reports', [AdminCarReportController::class, 'index'])->name('car-reports.index');
    Route::post('/car-reports/{report}/resolve', [AdminCarReportController::class, 'resolve'])->name('car-reports.resolve');

    // Perubahan status manual & penetapan ongkos antar: admin saja (staff diblokir di backend)
    Route::patch('/bookings/{booking}/status', [AdminRentalController::class, 'updateStatus'])->name('bookings.status');
    Route::post('/rentals/{booking}/delivery-fee', [AdminRentalController::class, 'setDeliveryFee'])->name('rentals.delivery-fee');

    // Manajemen akun (admin, staff, customer)
    Route::resource('users', AdminUserController::class)->except(['show']);
    Route::patch('/users/{user}/toggle-blacklist', [AdminUserController::class, 'toggleBlacklist'])->name('users.toggle-blacklist');
    Route::get('/activity-logs', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('activity-logs.index');

    // Laporan transaksi & pendapatan
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [AdminReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/print', [AdminReportController::class, 'print'])->name('reports.print');

    // Pengaturan sistem
    Route::get('/settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [AdminSettingController::class, 'update'])->name('settings.update');
});

/*
|--------------------------------------------------------------------------
| Operasional pelanggan: Petugas (staff) & Admin (role:admin,staff)
| Booking, serah terima, pengembalian, verifikasi pembayaran & denda.
| Data master (mobil, kategori, driver), akun, laporan, pengaturan = admin saja.
| Nama route tetap "admin.*" agar view yang sudah ada tidak berubah.
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin,staff'])->prefix('admin')->name('admin.')->group(function () {
    // Kelola Booking, Serah Terima, dan Pengembalian
    Route::get('/rentals', [AdminRentalController::class, 'index'])->name('rentals.index');
    Route::get('/rentals/create', [AdminRentalController::class, 'create'])->name('rentals.create');
    Route::post('/rentals', [AdminRentalController::class, 'store'])->name('rentals.store');
    Route::get('/rentals/{booking}', [AdminRentalController::class, 'show'])->name('rentals.show');
    Route::post('/rentals/{booking}/handover', [AdminRentalController::class, 'handover'])->name('rentals.handover');
    Route::post('/rentals/{booking}/return', [AdminRentalController::class, 'returnCar'])->name('rentals.return');
    Route::post('/rentals/{booking}/cancel', [AdminRentalController::class, 'cancel'])->name('rentals.cancel');
    Route::post('/rentals/{booking}/reschedule', [AdminRentalController::class, 'reschedule'])->name('rentals.reschedule');
    Route::post('/rentals/{booking}/reassign-car', [AdminRentalController::class, 'reassignCar'])->name('rentals.reassign-car');

    // Lapor mobil bermasalah / butuh servis (petugas & admin — pilih unit langsung)
    Route::get('/car-reports/create', [AdminCarReportController::class, 'create'])->name('car-reports.create');
    Route::post('/car-reports', [AdminCarReportController::class, 'store'])->name('car-reports.store');

    // Verifikasi Pembayaran
    Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments/{payment}/verify', [AdminPaymentController::class, 'verify'])->name('payments.verify');
    Route::post('/payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');

    // Verifikasi Pelunasan Denda
    Route::get('/fines', [AdminFineController::class, 'index'])->name('fines.index');
    Route::post('/fines/{carReturn}/verify', [AdminFineController::class, 'verify'])->name('fines.verify');
    Route::post('/fines/{carReturn}/reject', [AdminFineController::class, 'reject'])->name('fines.reject');

    // Moderasi Ulasan
    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/toggle-visibility', [AdminReviewController::class, 'toggleVisibility'])->name('reviews.toggle-visibility');
    Route::patch('/reviews/{review}/toggle-featured', [AdminReviewController::class, 'toggleFeatured'])->name('reviews.toggle-featured');
});

// Dashboard Petugas
Route::middleware(['auth', 'role:staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/dashboard', [StaffDashboardController::class, 'index'])->name('dashboard');
});

/*
|--------------------------------------------------------------------------
| Khusus Customer (role:customer)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:customer'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');

    // Booking / Rental Customer
    // Catatan: verifikasi email tersedia (route verification.*) tapi tidak wajib untuk demo —
    // aktifkan middleware 'verified' di sini jika SMTP produksi sudah siap.
    Route::get('/rentals', [CustomerRentalController::class, 'index'])->name('rentals.index');
    Route::get('/rentals/create', [CustomerRentalController::class, 'create'])->name('rentals.create');
    Route::post('/rentals', [CustomerRentalController::class, 'store'])->name('rentals.store');
    Route::get('/rentals/{booking}', [CustomerRentalController::class, 'show'])->name('rentals.show');
    Route::get('/rentals/{booking}/invoice', [CustomerRentalController::class, 'invoice'])->name('rentals.invoice');
    Route::post('/rentals/{booking}/request-return', [CustomerRentalController::class, 'requestReturn'])->name('rentals.request-return');
    Route::post('/rentals/{booking}/request-cancel', [CustomerRentalController::class, 'requestCancel'])->name('rentals.request-cancel');
    Route::post('/rentals/{booking}/acknowledge-handover', [CustomerRentalController::class, 'acknowledgeHandover'])->name('rentals.acknowledge-handover');
    Route::post('/rentals/{booking}/cancel', [CustomerRentalController::class, 'cancel'])->name('rentals.cancel');
    Route::post('/bookings/{booking}/cancel', [CustomerRentalController::class, 'cancel'])->name('bookings.cancel');

    // Pembayaran Customer
    Route::get('/payments', [CustomerPaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{booking}/create', [CustomerRentalController::class, 'show'])->name('payments.create');
    Route::post('/payments/{booking}', [CustomerPaymentController::class, 'store'])->name('payments.store');

    // Pengembalian Mobil Customer
    Route::get('/returns', [CustomerRentalController::class, 'returns'])->name('returns.index');

    // Pelunasan Denda
    Route::get('/fines', [CustomerFineController::class, 'index'])->name('fines.index');
    Route::post('/fines/{booking}', [CustomerFineController::class, 'store'])->name('fines.store');

    // Laporan masalah mobil (customer melaporkan unit yang disewanya)
    Route::get('/car-reports', [CustomerCarReportController::class, 'index'])->name('car-reports.index');
    Route::get('/rentals/{booking}/report-issue', [CustomerCarReportController::class, 'create'])->name('rentals.report-issue');
    Route::post('/rentals/{booking}/report-issue', [CustomerCarReportController::class, 'store'])->name('rentals.report-issue.store');

    // Ulasan (hanya untuk booking completed milik sendiri)
    Route::get('/rentals/{booking}/review', [CustomerReviewController::class, 'create'])->name('reviews.create');
    Route::post('/rentals/{booking}/review', [CustomerReviewController::class, 'store'])->name('reviews.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.read');
});

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Endpoint untuk cron eksternal (mis. Vercel Cron) — scheduler Laravel tidak berjalan di serverless.
// Panggil: GET /cron/bookings-expire?key={CRON_SECRET}
Route::get('/cron/bookings-expire', function () {
    $secret = env('CRON_SECRET');
    abort_unless($secret && hash_equals($secret, (string) request('key')), 403);

    Artisan::call('bookings:expire');

    return response()->json(['ok' => true]);
})->name('cron.bookings-expire');