@extends('layouts.dashboard')

@section('title', 'Detail Booking #' . $booking->id)
@section('page-title', 'Detail Booking #' . $booking->id)

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <a href="{{ route('customer.rentals.index') }}" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1 mb-1">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Daftar Booking
            </a>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Detail Booking #{{ $booking->id }}</h1>
        </div>

        @if ($booking->booking_status === 'pending')
            <form action="{{ route('customer.rentals.cancel', $booking) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan booking ini?')">
                @csrf
                <button type="submit" class="px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold rounded-xl border border-rose-200 transition-colors cursor-pointer">
                    Batalkan Booking
                </button>
            </form>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Detail Mobil & Jadwal --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm">
                <div class="flex flex-col sm:flex-row gap-5">
                    <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-full sm:w-44 h-32 object-cover rounded-xl bg-slate-100">
                    <div class="flex-1 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-blue-600 uppercase">{{ $booking->car->category->name ?? 'Mobil' }}</span>
                            <span class="text-[11px] font-bold uppercase px-2.5 py-0.5 rounded-full {{ $booking->booking_status === 'cancelled' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700' }}">
                                {{ $booking->booking_status }}
                            </span>
                        </div>
                        <h2 class="text-xl font-black text-slate-900">{{ $booking->car->brand }} {{ $booking->car->name }}</h2>
                        <p class="text-xs text-slate-500">Plat: <strong class="font-mono">{{ $booking->car->plate_number }}</strong> &middot; {{ ucfirst($booking->car->transmission) }} &middot; {{ $booking->car->seats }} Kursi</p>

                        <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <span class="text-slate-400 block">Pinjam</span>
                                <span class="font-bold text-slate-800">{{ $booking->start_date->format('d M Y, H:i') }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Kembali</span>
                                <span class="font-bold text-slate-800">{{ $booking->end_date->format('d M Y, H:i') }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Total ({{ $booking->total_days }} hari)</span>
                                <span class="font-black text-[#0f2557]">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block">Peminjam</span>
                        <span class="font-bold text-slate-800">{{ $booking->borrower_name ?? $booking->user->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Kontak</span>
                        <span class="font-bold text-slate-800">{{ $booking->borrower_phone ?? $booking->user->phone ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Layanan</span>
                        <span class="font-bold text-slate-800">
                            {{ $booking->with_driver ? 'Dengan Sopir (+Rp ' . number_format($booking->driver_fee, 0, ',', '.') . ')' : 'Lepas Kunci' }}
                        </span>
                        @if ($booking->with_driver && $booking->driver)
                            <span class="block text-slate-600 mt-0.5">Sopir: <strong>{{ $booking->driver->name }}</strong> ({{ $booking->driver->phone }})</span>
                        @endif
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="sm:col-span-2">
                        <span class="text-slate-400 block">Pengambilan</span>
                        <span class="font-bold text-slate-800">
                            {{ $booking->pickup_type === 'delivery' ? 'Diantar ke Lokasi' . ($booking->delivery_zone ? ' - ' . $booking->delivery_zone : '') : 'Di Kantor' }}
                        </span>
                        <span class="block text-slate-600 mt-0.5">{{ $booking->pickup_type === 'delivery' ? $booking->delivery_address : $booking->pickup_location }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Ongkos Antar</span>
                        @if ($booking->isAwaitingDeliveryFee())
                            <span class="font-bold text-amber-600">Menunggu konfirmasi Admin</span>
                        @else
                            <span class="font-bold text-slate-800">Rp {{ number_format($booking->delivery_fee, 0, ',', '.') }}</span>
                        @endif
                    </div>
                    @if ($booking->denda_per_hari)
                        <div class="sm:col-span-3 text-slate-600">
                            Denda keterlambatan disetujui: <strong class="text-rose-600">Rp {{ number_format($booking->denda_per_hari, 0, ',', '.') }} / hari</strong>
                        </div>
                    @endif
                </div>

                @if ($booking->notes)
                    <div class="mt-4 pt-4 border-t border-slate-100 text-xs text-slate-600">
                        <strong class="text-slate-700">Catatan:</strong> {{ $booking->notes }}
                    </div>
                @endif
            </div>

            {{-- Info Pengembalian jika ada --}}
            @if ($booking->carReturn)
                @php
                    $ret = $booking->carReturn;
                    $cleanRetCondition = trim(str_replace([
                        '[PERMINTAAN_PEMBATALAN] Customer mengajukan permintaan pembatalan sewa (uang booking tidak dikembalikan).',
                        '[PERMINTAAN_PEMBATALAN] Customer membatalkan sewa (uang booking tidak dikembalikan).',
                        '[PERMINTAAN_PEMBATALAN]',
                    ], '', (string) $ret->condition_description));
                @endphp
                <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-3">Informasi Pengembalian</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs">
                        <div>
                            <span class="text-slate-400 block">Status Pengembalian</span>
                            <span class="font-bold uppercase text-slate-800">{{ $ret->return_status }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Waktu Kembali Aktual</span>
                            <span class="font-bold text-slate-800">{{ $ret->actual_return_date ? $ret->actual_return_date->format('d M Y H:i') : '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Keterlambatan</span>
                            <span class="font-bold {{ $ret->late_fee > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $ret->late_days }} hari (Rp {{ number_format($ret->late_fee, 0, ',', '.') }})
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Denda Kerusakan</span>
                            <span class="font-bold {{ $ret->denda_kerusakan > 0 ? 'text-rose-600' : 'text-emerald-600' }}">Rp {{ number_format($ret->denda_kerusakan, 0, ',', '.') }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Total Denda</span>
                            <span class="font-black {{ $ret->total_fine > 0 ? 'text-rose-600' : 'text-emerald-600' }}">Rp {{ number_format($ret->total_fine, 0, ',', '.') }}</span>
                        </div>
                        @if ($ret->hasFine())
                            <div>
                                <span class="text-slate-400 block">Status Denda</span>
                                <span class="font-bold uppercase {{ $ret->fine_status === 'paid' ? 'text-emerald-600' : ($ret->fine_status === 'waiting' ? 'text-amber-600' : 'text-rose-600') }}">
                                    {{ ['unpaid' => 'Belum Dibayar', 'waiting' => 'Menunggu Verifikasi', 'paid' => 'Lunas'][$ret->fine_status] ?? $ret->fine_status }}
                                </span>
                            </div>
                        @endif
                    </div>
                    @if ($ret->catatan_kerusakan)
                        <p class="mt-3 text-xs text-rose-700"><strong>Keterangan Kerusakan:</strong> {{ $ret->catatan_kerusakan }}</p>
                    @endif
                    @if ($cleanRetCondition !== '')
                        <p class="mt-3 text-xs text-slate-600"><strong>Kondisi:</strong> {{ $cleanRetCondition }}</p>
                    @endif

                    @if ($ret->hasOutstandingFine())
                        <a href="{{ route('customer.fines.index') }}" class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl">
                            {{ $ret->fine_status === 'waiting' ? 'Lihat Status Pelunasan Denda' : 'Lunasi Denda Sekarang' }}
                        </a>
                    @endif
                </div>
            @endif

            {{-- Permintaan Pengembalian & Pembatalan Mobil (Hanya muncul selama status booking ongoing & belum diselesaikan Admin) --}}
            @if ($booking->booking_status === 'ongoing' && ($booking->carReturn?->return_status ?? 'pending') !== 'completed')
                @php
                    $returnData = $booking->carReturn;
                    $defaultTemplates = [
                        'Mobil diserahkan kepada penyewa dalam kondisi baik.',
                        'Mobil masih dalam masa sewa (ongoing).',
                    ];
                    $rawCondition = $returnData ? trim((string) $returnData->condition_description) : '';
                    $hasCancelRequest = str_contains($rawCondition, '[PERMINTAAN_PEMBATALAN]');
                    $cleanRawCondition = trim(str_replace([
                        '[PERMINTAAN_PEMBATALAN] Customer mengajukan permintaan pembatalan sewa (uang booking tidak dikembalikan).',
                        '[PERMINTAAN_PEMBATALAN] Customer membatalkan sewa (uang booking tidak dikembalikan).',
                        '[PERMINTAAN_PEMBATALAN]',
                    ], '', $rawCondition));
                    $customerNote = ($cleanRawCondition !== '' && !in_array($cleanRawCondition, $defaultTemplates, true))
                        ? $cleanRawCondition
                        : '';
                    $hasSubmittedNote = $customerNote !== '';
                @endphp

                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div>
                            <h3 class="text-sm font-bold text-[#0f2557] uppercase tracking-wider">Permintaan Pengembalian</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Tuliskan catatan kondisi mobil saat ini sebelum menyerahkan kendaraan kepada Admin atau Petugas.
                            </p>
                        </div>
                        @if ($hasSubmittedNote)
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase bg-amber-100 text-amber-800 shrink-0">
                                Menunggu Konfirmasi Admin
                            </span>
                        @endif
                    </div>

                    @if ($hasSubmittedNote)
                        <div class="mb-4 p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-800">
                            Catatan kondisi mobil sudah tersimpan dan diteruskan ke Admin/Petugas. Anda masih dapat memperbarui catatan di bawah selama Admin/Petugas belum menekan <strong>Selesaikan Pengembalian</strong>.
                        </div>
                    @endif

                    <form action="{{ route('customer.rentals.request-return', $booking->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="condition_description" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Catatan Kondisi Mobil <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                name="condition_description"
                                id="condition_description"
                                rows="3"
                                required
                                placeholder="Contoh: Mobil diserahkan kembali dalam kondisi bersih, bensin terisi penuh, bodi mulus tanpa lecet."
                                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            >{{ old('condition_description', $customerNote) }}</textarea>
                            @error('condition_description')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Teks peringatan merah tepat di atas tombol --}}
                        @if ($hasCancelRequest)
                            <p class="text-xs font-bold text-rose-600">
                                *Permintaan pembatalan booking telah dikirim ke Admin dan Petugas (uang yang digunakan untuk booking tidak kembali).
                            </p>
                        @else
                            <p id="cancel-warning-text" class="hidden text-xs font-bold text-rose-600">
                                Uang yang digunakan untuk booking tidak akan kembali (klik sekali lagi untuk pembatalan)
                            </p>
                        @endif

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" name="action" value="update_note"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                                <i data-lucide="file-edit" class="w-3.5 h-3.5"></i>
                                <span>Perbarui Catatan</span>
                            </button>

                            <button type="submit" name="action" value="request_return"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                <span>Permintaan Pengembalian</span>
                            </button>

                            {{-- Tombol Permintaan Pembatalan (hilang otomatis jika sudah lewat batas sewa atau sudah diajukan) --}}
                            @if (! $hasCancelRequest && now()->lte($booking->end_date))
                                <button type="button" id="btn-request-cancel"
                                    onclick="handleCancelRequestClick()"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm transition-colors cursor-pointer">
                                    <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                    <span>Permintaan Pembatalan</span>
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            @elseif ($booking->booking_status === 'cancelled' && str_contains((string) ($booking->carReturn?->condition_description ?? ''), '[PERMINTAAN_PEMBATALAN]'))
                <div class="bg-white rounded-2xl border border-rose-200 p-6 shadow-sm">
                    <p class="text-xs font-bold text-rose-600">
                        *Booking ini telah dibatalkan atas permintaan Anda (uang yang digunakan untuk booking tidak kembali).
                    </p>
                </div>
            @endif

            {{-- Ulasan --}}
            @if ($booking->booking_status === 'completed')
                <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-3">Ulasan Anda</h3>
                    @if ($booking->review)
                        <div class="text-amber-500 text-lg tracking-widest">{{ str_repeat('★', $booking->review->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $booking->review->rating) }}</span></div>
                        @if ($booking->review->comment)
                            <p class="mt-1 text-sm text-slate-600">{{ $booking->review->comment }}</p>
                        @endif
                    @else
                        <p class="text-xs text-slate-500 mb-3">Sewa Anda telah selesai. Bagikan pengalaman Anda untuk membantu pelanggan lain.</p>
                        <a href="{{ route('customer.reviews.create', $booking) }}" class="inline-flex px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl">Beri Rating & Ulasan</a>
                    @endif
                </div>
            @endif
        </div>

        {{-- Panel Pembayaran & Upload Bukti --}}
        <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm h-fit">
            <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4">Status Pembayaran</h3>

            @if ($booking->payment)
                <div class="space-y-3 text-xs mb-5">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Metode</span>
                        <span class="font-bold text-slate-800">{{ $booking->payment->payment_method }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Jumlah</span>
                        <span class="font-bold text-slate-800">Rp {{ number_format($booking->payment->amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Status</span>
                        <span class="font-bold uppercase {{ $booking->payment->payment_status === 'verified' ? 'text-emerald-600' : ($booking->payment->payment_status === 'rejected' ? 'text-rose-600' : 'text-amber-600') }}">
                            {{ $booking->payment->payment_status }}
                        </span>
                    @if ($booking->payment->payment_status === 'verified')
                        <div class="mt-3">
                            <a href="{{ route('customer.rentals.invoice', $booking) }}" target="_blank"
                               class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                                Download / Cetak Invoice PDF
                            </a>
                        </div>
                    @endif
                    </div>
                </div>

                @if ($booking->payment->proof_image)
                    <div class="mb-5">
                        <span class="block text-xs font-bold text-slate-500 mb-2">Bukti Terunggah:</span>
                        <a href="{{ \App\Services\PublicStorageService::url($booking->payment->proof_image) }}" target="_blank">
                            <img src="{{ \App\Services\PublicStorageService::url($booking->payment->proof_image) }}" alt="Bukti Pembayaran" class="w-full h-44 object-cover rounded-xl border border-slate-200">
                        </a>
                    </div>
                @endif
            @endif

            @if ($booking->booking_status === 'pending' && $booking->isAwaitingDeliveryFee())
                <div class="mb-5 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                    <strong>Menunggu konfirmasi ongkos antar.</strong> Pengantaran ke luar Jabodetabek ditetapkan oleh Admin. Anda akan diberi notifikasi dan dapat membayar setelah nominal final ditetapkan; tenggat bayar baru berjalan saat itu.
                </div>
            @endif

            @if ($booking->booking_status === 'pending' && $booking->payment_deadline)
                <div class="mb-5 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                    Bayar sebelum <strong>{{ $booking->payment_deadline->format('d M Y, H:i') }}</strong>
                    ({{ $booking->payment_deadline->diffForHumans() }}). Setelah itu pesanan dibatalkan otomatis jika belum ada bukti pembayaran.
                </div>
                <div class="mb-5 p-3 rounded-xl bg-blue-50/70 border border-blue-100 text-xs text-slate-600 space-y-1">
                    <p class="font-bold text-blue-800">Info Pembayaran</p>
                    <p class="whitespace-pre-line">{{ $bankInfo }}</p>
                    <img src="{{ $qrisUrl }}" alt="QRIS" class="mt-2 w-32 h-32 object-contain bg-white rounded-lg border border-slate-200">
                </div>
            @elseif ($booking->booking_status === 'cancelled' && $booking->payment_deadline && $booking->payment_deadline->isPast() && (! $booking->payment || $booking->payment->payment_status !== 'verified'))
                <div class="mb-5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
                    Booking ini dibatalkan karena melewati tenggat pembayaran ({{ $booking->payment_deadline->format('d M Y, H:i') }}).
                </div>
            @endif

            @if ($booking->booking_status === 'pending' && ! $booking->isAwaitingDeliveryFee() && (! $booking->payment || $booking->payment->payment_status !== 'verified'))
                <form action="{{ route('customer.payments.store', $booking) }}" method="POST" enctype="multipart/form-data" class="space-y-3 pt-4 border-t border-slate-100">
                    @csrf
                    <div>
                        <label for="payment_method" class="block text-xs font-bold text-slate-700 mb-1">Metode Pembayaran</label>
                        <select name="payment_method" id="payment_method" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs">
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="E-Wallet">E-Wallet</option>
                            <option value="Tunai">Tunai</option>
                        </select>
                    </div>
                    <div>
                        <label for="proof_image" class="block text-xs font-bold text-slate-700 mb-1">Upload Bukti Transfer *</label>
                        <input type="file" name="proof_image" id="proof_image" accept="image/*" required
                            class="w-full px-2.5 py-2 border border-slate-200 rounded-xl text-xs file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700">
                    </div>
                    <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm cursor-pointer">
                        {{ ($booking->payment && $booking->payment->proof_image) ? 'Unggah Ulang Bukti' : 'Kirim Bukti Pembayaran' }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Konfirmasi Kondisi Awal Saat Serah Terima (Ongoing) --}}
    @if ($booking->booking_status === 'ongoing')
        <div class="bg-white rounded-2xl border border-slate-100 p-6 shadow-sm mt-6">
            <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-3">Konfirmasi Kondisi Serah Terima</h3>
            @if ($booking->handover_acknowledged_at)
                <p class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3">
                    Kondisi awal mobil telah Anda konfirmasi sesuai pada {{ $booking->handover_acknowledged_at->format('d M Y H:i') }}.
                </p>
            @else
                @if ($booking->handover_dispute_note)
                    <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 mb-3">
                        <strong>Laporan Anda:</strong> {{ $booking->handover_dispute_note }}
                    </p>
                @endif
                <div class="flex flex-wrap items-center gap-3">
                    <form action="{{ route('customer.rentals.acknowledge-handover', $booking) }}" method="POST">
                        @csrf
                        <input type="hidden" name="status" value="ok">
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">
                            Kondisi Sesuai
                        </button>
                    </form>
                    <form action="{{ route('customer.rentals.acknowledge-handover', $booking) }}" method="POST" class="flex flex-wrap items-center gap-2 flex-1">
                        @csrf
                        <input type="hidden" name="status" value="issue">
                        <input type="text" name="handover_dispute_note" required maxlength="500" placeholder="Jelaskan jika ada masalah kondisi awal..." class="flex-1 min-w-[200px] px-3 py-2 border border-slate-200 rounded-xl text-xs">
                        <button type="submit" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">
                            Ada Masalah
                        </button>
                    </form>
                </div>
            @endif
        </div>
    @endif

    {{-- Form tersembunyi & skrip klik dua kali untuk Permintaan Pembatalan --}}
    @if ($booking->booking_status === 'ongoing' && ! $booking->cancel_requested_at && now()->lte($booking->end_date))
        <form id="form-request-cancel" action="{{ route('customer.rentals.request-cancel', $booking) }}" method="POST" class="hidden">
            @csrf
        </form>

        <script>
            let cancelWarningShown = false;

            function handleCancelRequestClick() {
                const warningEl = document.getElementById('cancel-warning-text');
                const cancelForm = document.getElementById('form-request-cancel');

                if (!cancelWarningShown) {
                    if (warningEl) {
                        warningEl.classList.remove('hidden');
                    }
                    cancelWarningShown = true;
                    return;
                }

                if (cancelForm) {
                    cancelForm.submit();
                }
            }
        </script>
    @endif
@endsection