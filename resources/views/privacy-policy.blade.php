@extends('layouts.app')

@section('title', 'Kebijakan Privasi - RentCar')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-8 sm:p-12">
        <h1 class="text-3xl font-black text-[#0f2557] tracking-tight">Kebijakan Privasi</h1>
        <p class="mt-2 text-sm text-slate-500">Terakhir diperbarui: {{ date('d F Y') }}</p>

        <div class="mt-8 space-y-6 text-sm text-slate-600 leading-relaxed">
            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">1. Pendahuluan</h2>
                <p>RentCar berkomitmen melindungi privasi Anda. Kebijakan ini menjelaskan data apa yang kami kumpulkan, bagaimana penggunaannya, dan hak Anda atas data tersebut saat menggunakan layanan rental mobil kami.</p>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">2. Data yang Kami Kumpulkan</h2>
                <ul class="list-disc pl-5 space-y-1.5">
                    <li><strong>Data akun:</strong> nama, alamat email, dan nomor telepon.</li>
                    <li><strong>Data pemesanan:</strong> nama & nomor kontak peminjam, tanggal sewa, layanan (lepas kunci / dengan sopir), metode pengambilan, dan catatan.</li>
                    <li><strong>Dokumen identitas:</strong> foto KTP dan foto SIM (untuk layanan lepas kunci) yang Anda unggah untuk verifikasi.</li>
                    <li><strong>Data pembayaran:</strong> metode pembayaran, nominal, dan bukti pembayaran yang Anda unggah.</li>
                    <li><strong>Data kendaraan:</strong> foto kondisi mobil saat serah terima dan pengembalian.</li>
                    <li><strong>Ulasan:</strong> rating dan komentar yang Anda berikan setelah penyewaan.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">3. Penggunaan Data</h2>
                <p>Data Anda digunakan semata untuk:</p>
                <ul class="list-disc pl-5 space-y-1.5 mt-2">
                    <li>Memproses dan memverifikasi pemesanan serta pembayaran.</li>
                    <li>Verifikasi identitas penyewa sesuai syarat & ketentuan.</li>
                    <li>Koordinasi serah terima, pengembalian, dan penanganan denda/kerusakan.</li>
                    <li>Menyediakan layanan pelanggan dan notifikasi status booking.</li>
                    <li>Meningkatkan kualitas layanan berdasarkan ulasan.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">4. Siapa yang Mengakses Data</h2>
                <p>Data Anda hanya dapat diakses oleh petugas admin dan staff RentCar yang berwenang untuk memproses pemesanan Anda. Data tidak dijual, disewakan, atau dibagikan kepada pihak ketiga untuk tujuan komersial.</p>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">5. Penyimpanan & Keamanan</h2>
                <p>Data disimpan pada server kami dengan akses terbatas. Dokumen identitas dan bukti pembayaran hanya digunakan untuk keperluan verifikasi transaksi dan disimpan selama masa berlaku akun serta kewajiban hukum yang berlaku.</p>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">6. Hak Anda</h2>
                <p>Anda berhak meminta informasi mengenai data pribadi Anda, meminta koreksi data yang keliru, atau meminta penghapusan akun beserta data terkait dengan menghubungi layanan pelanggan kami.</p>
            </section>

            <section>
                <h2 class="text-base font-bold text-slate-900 mb-2">7. Kontak</h2>
                <p>Untuk pertanyaan terkait privasi, hubungi kami melalui halaman <a href="{{ route('homepage') }}#kontak" class="text-blue-600 font-semibold hover:underline">Kontak</a>.</p>
            </section>
        </div>
    </div>
</div>
@endsection
