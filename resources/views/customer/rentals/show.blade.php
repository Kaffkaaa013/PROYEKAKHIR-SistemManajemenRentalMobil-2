@extends('layouts.dashboard')

@section('title', 'Detail Booking #' . $booking->id)
@section('page-title', 'Detail Booking #' . $booking->id)

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <a href="{{ route('customer.rentals.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-brand-300 transition-colors mb-3">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Daftar Booking
            </a>
            <h1 class="font-display text-3xl font-semibold text-white tracking-tight">Booking #{{ $booking->id }}</h1>
            <p class="mt-1.5 text-sm text-slate-400">{{ $booking->car->brand }} {{ $booking->car->name }} · Invoice {{ $booking->display_invoice_number }}</p>
        </div>

        @if ($booking->booking_status === 'pending')
            <form action="{{ route('customer.rentals.cancel', $booking) }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan booking ini?')">
                @csrf
                <button type="submit" class="px-4 py-2 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-bold rounded-xl transition-colors cursor-pointer">
                    Batalkan Booking
                </button>
            </form>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Detail Mobil & Jadwal --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
                <div class="flex flex-col sm:flex-row gap-5">
                    <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-full sm:w-44 h-32 object-cover rounded-xl bg-ink-800 border border-white/[0.06]">
                    <div class="flex-1 space-y-2.5">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-[10px] font-bold text-brand-300 uppercase tracking-[0.18em]">{{ $booking->car->category->name ?? 'Mobil' }}</span>
                            @php
                                $statusBadge = [
                                    'pending' => ['Menunggu', 'bg-amber-400/10 text-amber-300 border-amber-400/20'],
                                    'confirmed' => ['Dikonfirmasi', 'bg-brand-400/10 text-brand-300 border-brand-400/20'],
                                    'ongoing' => ['Berjalan', 'bg-indigo-400/10 text-indigo-300 border-indigo-400/20'],
                                    'completed' => ['Selesai', 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20'],
                                    'cancelled' => ['Dibatalkan', 'bg-rose-400/10 text-rose-300 border-rose-400/20'],
                                ][$booking->booking_status] ?? [$booking->booking_status, 'bg-white/5 text-slate-400 border-white/10'];
                            @endphp
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full border {{ $statusBadge[1] }}">{{ $statusBadge[0] }}</span>
                        </div>
                        <h2 class="font-display text-xl font-semibold text-white">{{ $booking->car->brand }} {{ $booking->car->name }}</h2>
                        <p class="text-xs text-slate-500">Plat: <span class="font-mono text-slate-300">{{ $booking->car->plate_number }}</span> · {{ ucfirst($booking->car->transmission) }} · {{ $booking->car->seats }} Kursi</p>

                        <div class="pt-3 border-t border-white/[0.06] grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Pinjam</span>
                                <span class="font-semibold text-slate-200">{{ $booking->start_date->format('d M Y, H:i') }}</span>
                            </div>
                            <div>
                                <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Kembali</span>
                                <span class="font-semibold text-slate-200">{{ $booking->end_date->format('d M Y, H:i') }}</span>
                            </div>
                            <div>
                                <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Total ({{ $booking->total_days }} hari)</span>
                                <span class="font-display font-bold text-white">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-white/[0.06] grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div>
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Peminjam</span>
                        <span class="font-semibold text-slate-200">{{ $booking->borrower_name ?? $booking->user->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Kontak</span>
                        <span class="font-semibold text-slate-200">{{ $booking->borrower_phone ?? $booking->user->phone ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Layanan</span>
                        <span class="font-semibold text-slate-200">
                            {{ $booking->with_driver ? 'Dengan Sopir (+Rp ' . number_format($booking->driver_fee, 0, ',', '.') . ')' : 'Lepas Kunci' }}
                        </span>
                        @if ($booking->with_driver && $booking->driver)
                            <span class="block text-slate-400 mt-0.5">Sopir: <strong class="text-slate-300">{{ $booking->driver->name }}</strong> ({{ $booking->driver->phone }})</span>
                        @endif
                    </div>
                </div>

                <div class="mt-5 pt-4 border-t border-white/[0.06] grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="sm:col-span-2">
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Pengambilan</span>
                        <span class="font-semibold text-slate-200">
                            {{ $booking->pickup_type === 'delivery' ? 'Diantar ke Lokasi' . ($booking->delivery_zone ? ' — ' . $booking->delivery_zone : '') : 'Di Kantor' }}
                        </span>
                        <span class="block text-slate-400 mt-0.5">{{ $booking->pickup_type === 'delivery' ? $booking->delivery_address : $booking->pickup_location }}</span>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Ongkos Antar</span>
                        @if ($booking->isAwaitingDeliveryFee())
                            <span class="font-semibold text-amber-300">Menunggu konfirmasi Admin</span>
                        @else
                            <span class="font-display font-semibold text-slate-200">Rp {{ number_format($booking->delivery_fee, 0, ',', '.') }}</span>
                        @endif
                    </div>
                    @if ($booking->denda_per_hari)
                        <div class="sm:col-span-3 text-slate-400">
                            Denda keterlambatan disetujui: <strong class="text-rose-300">Rp {{ number_format($booking->denda_per_hari, 0, ',', '.') }} / hari</strong>
                        </div>
                    @endif
                </div>

                @if ($booking->notes)
                    <div class="mt-5 pt-4 border-t border-white/[0.06] text-xs text-slate-400">
                        <strong class="text-slate-300">Catatan:</strong> {{ $booking->notes }}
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
                <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
                    <h3 class="text-xs font-bold text-slate-300 uppercase tracking-[0.18em] mb-4">Informasi Pengembalian</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs">
                        <div>
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Status</span>
                            <span class="font-semibold text-slate-200 uppercase">{{ $ret->return_status }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Kembali Aktual</span>
                            <span class="font-semibold text-slate-200">{{ $ret->actual_return_date ? $ret->actual_return_date->format('d M Y H:i') : '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Keterlambatan</span>
                            <span class="font-semibold {{ $ret->late_fee > 0 ? 'text-rose-300' : 'text-emerald-300' }}">
                                {{ $ret->late_days }} hari (Rp {{ number_format($ret->late_fee, 0, ',', '.') }})
                            </span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Denda Kerusakan</span>
                            <span class="font-semibold {{ $ret->denda_kerusakan > 0 ? 'text-rose-300' : 'text-emerald-300' }}">Rp {{ number_format($ret->denda_kerusakan, 0, ',', '.') }}</span>
                        </div>
                        <div>
                            <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Total Denda</span>
                            <span class="font-display font-bold {{ $ret->total_fine > 0 ? 'text-rose-300' : 'text-emerald-300' }}">Rp {{ number_format($ret->total_fine, 0, ',', '.') }}</span>
                        </div>
                        @if ($ret->hasFine())
                            <div>
                                <span class="text-slate-500 block text-[10px] font-bold uppercase tracking-wider mb-0.5">Status Denda</span>
                                <span class="font-semibold {{ $ret->fine_status === 'paid' ? 'text-emerald-300' : ($ret->fine_status === 'waiting' ? 'text-amber-300' : 'text-rose-300') }}">
                                    {{ ['unpaid' => 'Belum Dibayar', 'waiting' => 'Menunggu Verifikasi', 'paid' => 'Lunas'][$ret->fine_status] ?? $ret->fine_status }}
                                </span>
                            </div>
                        @endif
                    </div>
                    @if ($ret->catatan_kerusakan)
                        <p class="mt-4 text-xs text-rose-300"><strong>Keterangan Kerusakan:</strong> {{ $ret->catatan_kerusakan }}</p>
                    @endif
                    @if ($cleanRetCondition !== '')
                        <p class="mt-3 text-xs text-slate-400"><strong class="text-slate-300">Kondisi:</strong> {{ $cleanRetCondition }}</p>
                    @endif

                    @if ($ret->hasOutstandingFine())
                        <a href="{{ route('customer.fines.index') }}" class="mt-5 inline-flex items-center gap-1.5 px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold rounded-lg transition-colors">
                            {{ $ret->fine_status === 'waiting' ? 'Lihat Status Pelunasan Denda' : 'Lunasi Denda Sekarang' }}
                        </a>
                    @endif
                </div>
            @endif

            {{-- Permintaan Pengembalian & Pembatalan Mobil --}}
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

                <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div>
                            <h3 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Permintaan Pengembalian</h3>
                            <p class="text-xs text-slate-500 mt-1">
                                Tuliskan catatan kondisi mobil sebelum menyerahkan kendaraan kepada Admin atau Petugas.
                            </p>
                        </div>
                        @if ($hasSubmittedNote)
                            <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-400/10 text-amber-300 border border-amber-400/20 shrink-0">
                                Menunggu Konfirmasi
                            </span>
                        @endif
                    </div>

                    @if ($hasSubmittedNote)
                        <div class="mb-4 p-3.5 rounded-xl bg-brand-500/10 border border-brand-500/20 text-xs text-brand-200">
                            Catatan kondisi mobil sudah tersimpan dan diteruskan ke Admin/Petugas. Anda masih dapat memperbarui catatan di bawah selama Admin/Petugas belum menekan <strong>Selesaikan Pengembalian</strong>.
                        </div>
                    @endif

                    <form action="{{ route('customer.rentals.request-return', $booking->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="condition_description" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">
                                Catatan Kondisi Mobil <span class="text-rose-400">*</span>
                            </label>
                            <textarea
                                name="condition_description"
                                id="condition_description"
                                rows="3"
                                required
                                placeholder="Contoh: Mobil diserahkan kembali dalam kondisi bersih, bensin terisi penuh, bodi mulus tanpa lecet."
                                class="w-full rounded-xl border border-white/10 bg-ink-800 px-3.5 py-2.5 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none"
                            >{{ old('condition_description', $customerNote) }}</textarea>
                            @error('condition_description')
                                <p class="text-xs text-rose-400 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        @if ($hasCancelRequest)
                            <p class="text-xs font-bold text-rose-400">
                                *Permintaan pembatalan booking telah dikirim ke Admin dan Petugas (uang yang digunakan untuk booking tidak kembali).
                            </p>
                        @else
                            <p id="cancel-warning-text" class="hidden text-xs font-bold text-rose-400">
                                Uang yang digunakan untuk booking tidak akan kembali (klik sekali lagi untuk pembatalan)
                            </p>
                        @endif

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" name="action" value="update_note"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-white/15 bg-white/[0.03] hover:bg-white/[0.08] text-slate-200 text-xs font-bold transition-colors cursor-pointer">
                                <i data-lucide="file-edit" class="w-3.5 h-3.5"></i>
                                <span>Perbarui Catatan</span>
                            </button>

                            <button type="submit" name="action" value="request_return"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-colors cursor-pointer">
                                <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                <span>Permintaan Pengembalian</span>
                            </button>

                            @if (! $hasCancelRequest && now()->lte($booking->end_date))
                                <button type="button" id="btn-request-cancel"
                                    onclick="handleCancelRequestClick()"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition-colors cursor-pointer">
                                    <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                    <span>Permintaan Pembatalan</span>
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            @elseif ($booking->booking_status === 'cancelled' && str_contains((string) ($booking->carReturn?->condition_description ?? ''), '[PERMINTAAN_PEMBATALAN]'))
                <div class="rounded-2xl border border-rose-400/20 bg-rose-500/5 p-6">
                    <p class="text-xs font-bold text-rose-300">
                        *Booking ini telah dibatalkan atas permintaan Anda (uang yang digunakan untuk booking tidak kembali).
                    </p>
                </div>
            @endif

            {{-- Laporan masalah mobil --}}
            @if (in_array($booking->booking_status, ['ongoing', 'completed'], true))
                <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
                    <h3 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Masalah pada Mobil</h3>
                    @php($openReport = \App\Models\CarReport::open()->where('car_id', $booking->car_id)->where('reported_by', auth()->id())->latest()->first())
                    @if ($openReport)
                        <div class="rounded-xl border border-amber-400/20 bg-amber-400/[0.06] px-4 py-3 text-xs text-amber-200/90">
                            Laporan Anda ({{ \App\Models\CarReport::ISSUE_TYPES[$openReport->issue_type] ?? $openReport->issue_type }},
                            {{ $openReport->created_at->format('d M Y H:i') }}) sedang diproses Admin.
                            Mobil sementara tidak tampil untuk disewa.
                        </div>
                    @else
                        <p class="text-xs text-slate-500 mb-4">Menemukan kerusakan atau mobil perlu servis? Laporkan ke Admin — unit otomatis disembunyikan dari customer lain.</p>
                        <a href="{{ route('customer.rentals.report-issue', $booking) }}" class="inline-flex items-center gap-1.5 px-4 py-2 border border-amber-400/30 text-amber-300 hover:bg-amber-500/10 text-xs font-bold rounded-lg transition-colors">
                            <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> Laporkan Masalah
                        </a>
                    @endif
                </div>
            @endif

            {{-- Ulasan --}}
            @if ($booking->booking_status === 'completed')
                <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
                    <h3 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Ulasan Anda</h3>
                    @if ($booking->review)
                        <div class="text-amber-400 text-lg tracking-widest">{{ str_repeat('★', $booking->review->rating) }}<span class="text-slate-700">{{ str_repeat('★', 5 - $booking->review->rating) }}</span></div>
                        @if ($booking->review->comment)
                            <p class="mt-2 text-sm text-slate-300">{{ $booking->review->comment }}</p>
                        @endif
                    @else
                        <p class="text-xs text-slate-500 mb-4">Sewa Anda telah selesai. Bagikan pengalaman Anda untuk membantu pelanggan lain.</p>
                        <a href="{{ route('customer.reviews.create', $booking) }}" class="inline-flex px-4 py-2 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-lg transition-colors">Beri Rating & Ulasan</a>
                    @endif
                </div>
            @endif
        </div>

        {{-- Panel Pembayaran --}}
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 h-fit">
            <h3 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-5">Pembayaran</h3>

            @if ($booking->payment)
                <div class="space-y-3 text-xs mb-5">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Metode</span>
                        <span class="font-semibold text-slate-200">{{ $booking->payment->payment_method }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Jumlah</span>
                        <span class="font-display font-semibold text-slate-200">Rp {{ number_format($booking->payment->amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Status</span>
                        <span class="font-bold uppercase {{ $booking->payment->payment_status === 'verified' ? 'text-emerald-300' : ($booking->payment->payment_status === 'rejected' ? 'text-rose-300' : 'text-amber-300') }}">
                            {{ $booking->payment->payment_status }}
                        </span>
                    </div>
                    @if ($booking->canViewInvoice())
                        <div class="pt-2">
                            <a href="{{ route('customer.rentals.invoice', $booking) }}" target="_blank"
                               class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-500 transition-colors">
                                <i data-lucide="file-down" class="w-3.5 h-3.5"></i>{{ $booking->booking_status === 'completed' ? 'Invoice Final' : 'Invoice' }}
                            </a>
                        </div>
                    @endif
                </div>

                @if ($booking->payment->proof_image && ! $booking->payment->isCash())
                    <div class="mb-5">
                        <span class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Bukti Terunggah</span>
                        <a href="{{ \App\Services\PublicStorageService::url($booking->payment->proof_image) }}" target="_blank" class="block group">
                            <img src="{{ \App\Services\PublicStorageService::url($booking->payment->proof_image) }}" alt="Bukti Pembayaran" class="w-full h-44 object-cover rounded-xl border border-white/[0.08] transition-opacity group-hover:opacity-90">
                        </a>
                    </div>
                @endif
            @endif

            @if ($booking->booking_status === 'pending' && $booking->isAwaitingDeliveryFee())
                <div class="mb-5 p-3.5 rounded-xl bg-amber-400/10 border border-amber-400/20 text-xs text-amber-200">
                    <strong>Menunggu konfirmasi ongkos antar.</strong> Pengantaran ke luar Jabodetabek ditetapkan oleh Admin. Anda akan diberi notifikasi dan dapat membayar setelah nominal final ditetapkan; tenggat bayar baru berjalan saat itu.
                </div>
            @elseif ($stage === 'cash_awaiting_admin')
                <div class="mb-2 p-3.5 rounded-xl bg-amber-400/10 border border-amber-400/20 text-xs text-amber-200 space-y-1">
                    <p class="font-bold">Menunggu Konfirmasi Admin (Bayar Tunai saat Pengambilan Unit)</p>
                    <p>Tidak perlu transfer atau mengunggah bukti. Siapkan uang tunai saat mengambil unit.
                        @if ($booking->expired_at)
                            Jika belum dikonfirmasi sebelum {{ $booking->expired_at->format('d M Y, H:i') }}, pesanan dibatalkan otomatis.
                        @endif
                    </p>
                </div>
            @elseif ($stage === 'cash_pay_at_pickup')
                <div class="mb-2 p-3.5 rounded-xl bg-brand-500/10 border border-brand-500/20 text-xs text-brand-200">
                    <p class="font-bold">Pesanan dikonfirmasi.</p>
                    <p>Bayar tunai kepada petugas saat serah terima unit.</p>
                </div>
            @elseif ($stage === 'awaiting_verification')
                <div class="mb-2 p-3.5 rounded-xl bg-amber-400/10 border border-amber-400/20 text-xs text-amber-200">
                    <p class="font-bold">Menunggu Verifikasi Pembayaran oleh Admin</p>
                    <p>Bukti pembayaran Anda sudah diterima. Tidak perlu mengunggah ulang.</p>
                </div>
            @elseif ($stage === 'verified' && $booking->booking_status !== 'cancelled')
                <div class="mb-2 p-3.5 rounded-xl bg-emerald-400/10 border border-emerald-400/20 text-xs text-emerald-200">Pembayaran sudah terverifikasi.</div>
            @elseif (in_array($stage, ['unpaid', 'rejected'], true) && $booking->booking_status === 'pending')
                @if ($booking->expired_at)
                    <div class="mb-5 p-3.5 rounded-xl bg-amber-400/10 border border-amber-400/20 text-xs text-amber-200">
                        @if ($stage === 'rejected')<strong>Bukti sebelumnya ditolak.</strong> @endif
                        Bayar sebelum <strong>{{ $booking->expired_at->format('d M Y, H:i') }}</strong>
                        ({{ $booking->expired_at->diffForHumans() }}). Setelah itu pesanan dibatalkan otomatis.
                    </div>
                @endif
                <div class="mb-5 p-3.5 rounded-xl bg-brand-500/10 border border-brand-500/20 text-xs text-slate-300 space-y-1.5">
                    <p class="font-bold text-brand-200 text-[10px] uppercase tracking-wider">Info Pembayaran</p>
                    <p class="whitespace-pre-line text-slate-300">{{ $bankInfo }}</p>
                    <img src="{{ $qrisUrl }}" alt="QRIS" class="mt-2 w-32 h-32 object-contain bg-white rounded-lg p-1.5">
                </div>
                <form action="{{ route('customer.payments.store', $booking) }}" method="POST" enctype="multipart/form-data" class="space-y-3.5 pt-5 border-t border-white/[0.07]">
                    @csrf
                    <div>
                        <label for="payment_method" class="block text-xs font-bold text-slate-300 mb-1.5">Metode Pembayaran</label>
                        <select name="payment_method" id="payment_method" required class="w-full px-3 py-2.5 bg-ink-800 border border-white/10 rounded-xl text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
                            <option value="Transfer Bank" @selected($booking->payment?->payment_method === 'Transfer Bank')>Transfer Bank</option>
                            <option value="E-Wallet" @selected($booking->payment?->payment_method === 'E-Wallet')>E-Wallet</option>
                        </select>
                    </div>
                    <div>
                        <label for="proof_image" class="block text-xs font-bold text-slate-300 mb-1.5">Upload Bukti Transfer *</label>
                        <input type="file" name="proof_image" id="proof_image" accept="image/*" required
                            class="w-full px-2.5 py-2.5 bg-ink-800 border border-white/10 rounded-xl text-xs text-slate-300 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-brand-600 file:text-white hover:file:bg-brand-500">
                        @error('proof_image') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="w-full py-3 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">
                        {{ $stage === 'rejected' ? 'Unggah Ulang Bukti' : 'Kirim Bukti Pembayaran' }}
                    </button>
                </form>
            @elseif ($booking->booking_status === 'cancelled' && $booking->cancelled_reason && str_contains($booking->cancelled_reason, 'otomatis'))
                <div class="mb-5 p-3.5 rounded-xl bg-rose-400/10 border border-rose-400/20 text-xs text-rose-200">
                    Booking ini dibatalkan otomatis karena melewati batas waktu pembayaran/konfirmasi.
                </div>
            @endif
        </div>
    </div>

    {{-- Konfirmasi Kondisi Awal Saat Serah Terima (Ongoing) --}}
    @if ($booking->booking_status === 'ongoing')
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 mt-6">
            <h3 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Konfirmasi Kondisi Serah Terima</h3>
            @if ($booking->handover_acknowledged_at)
                <p class="text-xs font-semibold text-emerald-200 bg-emerald-400/10 border border-emerald-400/20 rounded-xl px-4 py-3">
                    Kondisi awal mobil telah Anda konfirmasi sesuai pada {{ $booking->handover_acknowledged_at->format('d M Y H:i') }}.
                </p>
            @else
                @if ($booking->handover_dispute_note)
                    <p class="text-xs text-amber-200 bg-amber-400/10 border border-amber-400/20 rounded-xl px-4 py-3 mb-3">
                        <strong>Laporan Anda:</strong> {{ $booking->handover_dispute_note }}
                    </p>
                @endif
                <div class="flex flex-wrap items-center gap-3">
                    <form action="{{ route('customer.rentals.acknowledge-handover', $booking) }}" method="POST">
                        @csrf
                        <input type="hidden" name="status" value="ok">
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-lg transition-colors cursor-pointer">
                            Kondisi Sesuai
                        </button>
                    </form>
                    <form action="{{ route('customer.rentals.acknowledge-handover', $booking) }}" method="POST" class="flex flex-wrap items-center gap-2 flex-1">
                        @csrf
                        <input type="hidden" name="status" value="issue">
                        <input type="text" name="handover_dispute_note" required maxlength="500" placeholder="Jelaskan jika ada masalah kondisi awal..." class="flex-1 min-w-[200px] px-3 py-2 bg-ink-800 border border-white/10 rounded-xl text-xs text-slate-200 placeholder-slate-600">
                        <button type="submit" class="px-4 py-2 bg-amber-500 hover:bg-amber-400 text-ink-950 text-xs font-bold rounded-lg transition-colors cursor-pointer">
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
