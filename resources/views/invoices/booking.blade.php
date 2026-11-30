<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #{{ str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT) }} - RentalMobil</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-slate-100 py-8 px-4 text-slate-900">
    <div class="mx-auto max-w-3xl rounded-2xl bg-white p-8 shadow-sm border border-slate-200">
        <div class="no-print mb-6 flex items-center justify-between border-b border-slate-200 pb-4">
            <a href="{{ url()->previous() }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            <button onclick="window.print()" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                Download / Cetak PDF
            </button>
        </div>

        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <h1 class="text-2xl font-black text-blue-600">RentalMobil</h1>
                <p class="text-xs text-slate-500 mt-1">Jl. Merdeka No. 123, Jakarta Pusat</p>
                <p class="text-xs text-slate-500">Telp: (021) 555-0199 | info@rentalmobil.id</p>
            </div>
            <div class="text-right">
                <span class="inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold uppercase text-emerald-700">LUNAS / VERIFIED</span>
                <p class="mt-2 text-sm font-bold text-slate-900">INVOICE #INV-{{ str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT) }}</p>
                <p class="text-xs text-slate-500">Tanggal Cetak: {{ now()->format('d M Y H:i') }}</p>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 text-sm">
            <div>
                <p class="text-xs font-bold uppercase text-slate-400">Penyewa</p>
                <p class="mt-1 font-bold text-slate-900">{{ $booking->borrower_name }}</p>
                <p class="text-slate-600">{{ $booking->borrower_phone }}</p>
                <p class="text-slate-500 text-xs">{{ $booking->user->email ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase text-slate-400">Detail Sewa</p>
                <p class="mt-1 font-bold text-slate-900">{{ $booking->car->brand }} {{ $booking->car->model }} ({{ $booking->car->license_plate }})</p>
                <p class="text-slate-600">{{ $booking->start_date->format('d M Y H:i') }} s/d {{ $booking->end_date->format('d M Y H:i') }}</p>
                <p class="text-slate-500 text-xs">
                    Pengambilan: {{ $booking->pickup_type === 'delivery' ? 'Antar ke Alamat (' . $booking->delivery_address . ')' : ($booking->pickup_location ?? 'Kantor Pusat') }}
                </p>
            </div>
        </div>

        <table class="mt-8 w-full border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200 text-left text-xs uppercase text-slate-500">
                    <th class="py-3">Deskripsi</th>
                    <th class="py-3 text-right">Qty</th>
                    <th class="py-3 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr>
                    <td class="py-3">Sewa Mobil {{ $booking->car->brand }} {{ $booking->car->model }}</td>
                    <td class="py-3 text-right">{{ $booking->total_days }} hari</td>
                    <td class="py-3 text-right">Rp {{ number_format($booking->total_price - $booking->driver_fee, 0, ',', '.') }}</td>
                </tr>
                @if($booking->with_driver)
                <tr>
                    <td class="py-3">Jasa Sopir {{ $booking->driver ? '(' . $booking->driver->name . ' - ' . $booking->driver->license_number . ')' : '' }}</td>
                    <td class="py-3 text-right">{{ $booking->total_days }} hari</td>
                    <td class="py-3 text-right">Rp {{ number_format($booking->driver_fee, 0, ',', '.') }}</td>
                </tr>
                @endif
                @if($booking->delivery_fee > 0)
                <tr>
                    <td class="py-3">Biaya Antar-Jemput ({{ $booking->delivery_address }})</td>
                    <td class="py-3 text-right">1x</td>
                    <td class="py-3 text-right">Rp {{ number_format($booking->delivery_fee, 0, ',', '.') }}</td>
                </tr>
                @endif
                @if($booking->deposit_amount > 0)
                <tr>
                    <td class="py-3">Deposit / Jaminan ({{ strtoupper($booking->deposit_status) }})</td>
                    <td class="py-3 text-right">1x</td>
                    <td class="py-3 text-right">Rp {{ number_format($booking->deposit_amount, 0, ',', '.') }}</td>
                </tr>
                @endif
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-200 font-bold text-slate-900">
                    <td class="py-4" colspan="2">Total Pembayaran ({{ $booking->payment->payment_method }})</td>
                    <td class="py-4 text-right text-lg text-blue-600">Rp {{ number_format($booking->payment->amount, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="mt-8 border-t border-slate-200 pt-4 text-center text-xs text-slate-500">
            Terima kasih telah mempercayakan perjalanan Anda kepada RentalMobil. Dokumen ini sah sebagai bukti transaksi resmi.
        </div>
    </div>
</body>
</html>
