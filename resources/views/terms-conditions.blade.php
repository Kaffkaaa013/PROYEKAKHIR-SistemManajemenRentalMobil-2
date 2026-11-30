@extends('layouts.app')

@section('title', 'Syarat & Ketentuan - RentCar')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 sm:p-12">
        <h1 class="text-3xl font-black text-[#0f2557] tracking-tight">Syarat & Ketentuan</h1>
        <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: {{ date('d F Y') }}</p>

        <div class="mt-8 space-y-6 text-sm text-slate-600 leading-relaxed">
            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">1. Ketentuan Umum</h2>
                <p>Dengan melakukan pemesanan di RentCar, Anda menyetujui seluruh syarat dan ketentuan berikut. Layanan rental diberikan berdasarkan ketersediaan armada dan verifikasi yang berlaku.</p>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">2. Syarat Penyewa</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Wajib memiliki KTP yang masih berlaku.</li>
                    <li>Layanan <strong>Lepas Kunci</strong> wajib melampirkan foto SIM A yang masih berlaku.</li>
                    <li>Untuk layanan <strong>Dengan Sopir</strong>, SIM diurus oleh sopir yang ditugaskan.</li>
                    <li>Penyewa bertanggung jawab penuh atas barang bawaan dan penggunaan kendaraan selama masa sewa.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">3. Pembayaran & Deposit</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Pembayaran dilakukan di muka melalui metode yang tersedia (Transfer Bank / E-Wallet / Tunai).</li>
                    <li>Booking menunggu pembayaran akan otomatis dibatalkan setelah tenggat waktu yang ditentukan.</li>
                    <li>Deposit/jaminan ditagih bersama pembayaran dan <strong>dikembalikan</strong> setelah pengembalian mobil dinyatakan sesuai ketentuan.</li>
                    <li>Deposit dapat <strong>hangus</strong> untuk menutup denda keterlambatan, kerusakan, atau pelanggaran ketentuan.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">4. Pembatalan</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Penyewa dapat membatalkan booking selama berstatus menunggu pembayaran.</li>
                    <li>Pembatalan oleh pihak RentCar akan dinotifikasikan dan booking terkait dikembalikan sesuai kebijakan yang berlaku.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">5. Pengembalian & Denda</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Keterlambatan pengembalian dikenakan denda sesuai tarif yang berlaku (per jam atau per hari).</li>
                    <li>Kerusakan atau kehilangan yang disebabkan oleh penyewa akan ditagihkan di luar denda keterlambatan.</li>
                    <li>Kondisi mobil didokumentasikan saat serah terima dan pengembalian.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">6. Larangan</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li>Melanggar rute atau batas wilayah yang ditentukan tanpa izin.</li>
                    <li>Mengemudikan dalam pengaruh alkohol atau zat terlarang.</li>
                    <li>Membiarkan orang lain mengemudikan kendaraan untuk layanan Lepas Kunci.</li>
                    <li>Menggunakan kendaraan untuk kegiatan ilegal.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">7. Tanggung Jawab</h2>
                <p>RentCar berusaha menjaga ketersediaan dan kondisi armada, namun tidak bertanggung jawab atas kerugian tidak langsung yang timbul dari penggunaan kendaraan. Klaim atas kerusakan akan diverifikasi berdasarkan dokumentasi serah terima.</p>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">8. Perubahan Ketentuan</h2>
                <p>Kami dapat memperbarui syarat dan ketentuan ini sewaktu-waktu. Versi terbaru akan selalu tersedia di halaman ini.</p>
            </section>
        </div>
    </div>
</div>
@endsection
