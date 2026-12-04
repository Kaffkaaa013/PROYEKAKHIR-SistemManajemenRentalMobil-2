{{--
    Halaman Utama - Edisi Editorial Premium
    ======================================
    Prinsip desain:
    - Tipografi besar & tenang, sedikit dekorasi
    - Section bernomor dengan hairline, bukan kartu generik
    - Hover state yang disengaja di setiap elemen interaktif
    - Armada sebagai visual utama, bukan sekadar thumbnail
--}}

@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.app')

@section('title', 'RentCar - Rental Mobil Premium & Transparan')

@section('content')

{{-- =========================================================================
     HERO - Split editorial, headline besar, armada sebagai focal point
     ========================================================================= --}}
<section class="relative">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-14 pb-16 sm:pt-20 sm:pb-24">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-center">

            {{-- Kolom Kiri: Copy + Pencarian --}}
            <div class="lg:col-span-7">
                <div class="flex items-center gap-3 mb-7">
                    <span class="h-px w-10 bg-brand-400"></span>
                    <span class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-300">Rental Mobil — Jabodetabek</span>
                </div>

                <h1 class="font-display text-[2.75rem] leading-[1.02] sm:text-6xl lg:text-[4.25rem] font-semibold text-white tracking-tight">
                    Armada terbaik.<br>
                    <span class="text-slate-500">Harga yang jujur.</span>
                </h1>

                <p class="mt-6 max-w-md text-[15px] leading-relaxed text-slate-400">
                    {{ $cars->count() }} unit terawat dengan dokumen lengkap. Booking online, bayar transparan, dan pengembalian yang jelas aturannya.
                </p>

                {{-- Search bar - satu kesatuan, tanpa kartu --}}
                <form action="{{ route('cars.index') }}" method="GET" class="mt-9 max-w-2xl">
                    <div class="overflow-hidden rounded-2xl border border-white/10 bg-ink-850 divide-y divide-white/[0.07]">
                        <div class="grid grid-cols-1 sm:grid-cols-12 divide-y sm:divide-y-0 sm:divide-x divide-white/[0.07]">
                            <div class="sm:col-span-7 flex items-center gap-2.5 px-4">
                                <i data-lucide="search" class="h-4 w-4 shrink-0 text-slate-500"></i>
                                <input
                                    type="text"
                                    name="search"
                                    placeholder="Cari merek atau model…"
                                    class="w-full bg-transparent py-3.5 text-sm text-white placeholder-slate-500 focus:outline-none"
                                >
                            </div>
                            <div class="sm:col-span-5 flex items-center px-4">
                                <select name="category_id" class="w-full cursor-pointer bg-transparent py-3.5 text-sm text-slate-300 focus:outline-none [&>option]:bg-ink-800">
                                    <option value="">Semua tipe</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-12 divide-y sm:divide-y-0 sm:divide-x divide-white/[0.07]">
                            <div class="sm:col-span-4 flex items-center px-4">
                                <input type="date" name="start_date" min="{{ now()->format('Y-m-d') }}" title="Tanggal mulai" class="w-full bg-transparent py-3 text-xs text-slate-300 focus:outline-none [color-scheme:dark]">
                            </div>
                            <div class="sm:col-span-4 flex items-center px-4">
                                <input type="date" name="end_date" min="{{ now()->format('Y-m-d') }}" title="Tanggal selesai" class="w-full bg-transparent py-3 text-xs text-slate-300 focus:outline-none [color-scheme:dark]">
                            </div>
                            <button type="submit" class="sm:col-span-4 group/btn flex items-center justify-center gap-2 bg-white px-6 py-3 text-sm font-bold text-ink-950 transition-colors duration-200 hover:bg-brand-300 cursor-pointer">
                                <span>Cari</span>
                                <i data-lucide="arrow-right" class="h-4 w-4 transition-transform duration-200 group-hover/btn:translate-x-0.5"></i>
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Trust indicators — minimal, satu baris --}}
                <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-slate-500">
                    <span class="flex items-center gap-1.5"><i data-lucide="check" class="h-3.5 w-3.5 text-emerald-400"></i>Tanpa biaya tersembunyi</span>
                    <span class="flex items-center gap-1.5"><i data-lucide="check" class="h-3.5 w-3.5 text-emerald-400"></i>Bisa lepas kunci</span>
                    <span class="flex items-center gap-1.5"><i data-lucide="check" class="h-3.5 w-3.5 text-emerald-400"></i>Verifikasi cepat</span>
                </div>
            </div>

            {{-- Kolom Kanan: Visual armada --}}
            <div class="lg:col-span-5 relative">
                <div class="relative">
                    {{-- Frame tipis di sekitar foto --}}
                    <div class="absolute -inset-3 rounded-3xl border border-white/[0.06] pointer-events-none"></div>
                    <div class="absolute -inset-3 rounded-3xl bg-gradient-to-tr from-brand-500/[0.07] to-transparent pointer-events-none"></div>

                    <img
                        src="{{ \App\Services\PublicStorageService::url('cars/fortuner.jpg') }}"
                        alt="Armada RentCar"
                        class="relative w-full rounded-2xl object-contain drop-shadow-[0_40px_60px_rgba(0,0,0,0.55)]"
                    >

                    {{-- Floating rating card --}}
                    <div class="absolute -bottom-5 left-5 flex items-center gap-3 rounded-xl border border-white/10 bg-ink-900/90 px-4 py-3 backdrop-blur-md shadow-2xl shadow-black/50">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-400/15">
                            <i data-lucide="star" class="h-5 w-5 fill-amber-300 text-amber-300"></i>
                        </div>
                        <div>
                            <p class="font-display text-sm font-bold text-white leading-none">{{ $averageRating ? number_format($averageRating, 1) : '—' }} / 5.0</p>
                            <p class="mt-1 text-[11px] text-slate-400">dari {{ $allReviews->count() }} ulasan pelanggan</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Statistik — satu baris dengan pembatas tipis --}}
        <div class="mt-20 grid grid-cols-2 lg:grid-cols-4 border-t border-white/[0.07] pt-8">
            @foreach ([
                ['value' => (string) $cars->count(), 'label' => 'Unit armada'],
                ['value' => (string) \App\Models\Booking::where('booking_status', '!=', 'cancelled')->count(), 'label' => 'Total sewa'],
                ['value' => $averageRating ? number_format($averageRating, 1) : '—', 'label' => 'Rating layanan'],
                ['value' => \App\Models\Setting::get('company_hours', '24 jam'), 'label' => 'Jam operasional'],
            ] as $i => $stat)
                <div class="{{ $i > 0 ? 'lg:border-l lg:border-white/[0.07] lg:pl-8' : '' }} {{ $i % 2 === 1 ? 'border-l border-white/[0.07] pl-6 lg:pl-8' : '' }} py-1">
                    <p class="font-display text-3xl font-semibold tracking-tight text-white">{{ $stat['value'] }}</p>
                    <p class="mt-1 text-[11px] font-medium uppercase tracking-[0.15em] text-slate-500">{{ $stat['label'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- =========================================================================
     CARA SEWA - Daftar bernomor editorial
     ========================================================================= --}}
<section id="cara-sewa" class="border-t border-white/[0.06] scroll-mt-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-20 sm:py-28">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
            {{-- Label section sticky --}}
            <div class="lg:col-span-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-300">Proses</p>
                <h2 class="mt-4 font-display text-3xl sm:text-4xl font-semibold text-white tracking-tight leading-tight">
                    Sewa mobil dalam empat langkah.
                </h2>
                <p class="mt-4 text-sm leading-relaxed text-slate-400 max-w-xs">
                    Semua bisa dilakukan dari dashboard — tanpa datang ke kantor sebelum jadwal pengambilan.
                </p>
                <a href="{{ route('register') }}" class="mt-8 inline-flex items-center gap-2 text-sm font-bold text-white group">
                    <span class="border-b border-brand-400/50 pb-0.5 group-hover:border-brand-300 transition-colors">Mulai sekarang</span>
                    <i data-lucide="arrow-up-right" class="h-4 w-4 text-brand-400 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:-translate-y-0.5"></i>
                </a>
            </div>

            {{-- Langkah-langkah --}}
            <div class="lg:col-span-8 divide-y divide-white/[0.07] border-t border-white/[0.07]">
                @foreach ([
                    ['step' => '01', 'title' => 'Pilih mobil & tanggal', 'desc' => 'Jelajahi armada, cek ketersediaan real-time, dan lihat estimasi harga sebelum booking.'],
                    ['step' => '02', 'title' => 'Isi data & setujui syarat', 'desc' => 'Lengkapi data penyewa, pilih metode pengambilan, dan setujui ketentuan sewa yang tercatat.'],
                    ['step' => '03', 'title' => 'Bayar & verifikasi', 'desc' => 'Transfer sesuai tagihan lalu unggah bukti bayar. Tim kami memverifikasi maksimal 1×24 jam.'],
                    ['step' => '04', 'title' => 'Ambil, nikmati, kembalikan', 'desc' => 'Datang sesuai jadwal serah terima. Kondisi awal dan akhir dicatat lengkap dengan foto.'],
                ] as $step)
                    <div class="group grid grid-cols-[auto_1fr] sm:grid-cols-[80px_1fr] gap-5 sm:gap-8 py-7 transition-colors duration-300 hover:bg-white/[0.015] sm:px-4 -mx-4 rounded-xl">
                        <span class="font-display text-sm font-semibold text-brand-400/70 pt-1 group-hover:text-brand-300 transition-colors">{{ $step['step'] }}</span>
                        <div>
                            <h3 class="font-display text-lg font-semibold text-white group-hover:text-brand-200 transition-colors">{{ $step['title'] }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-400 max-w-lg">{{ $step['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- =========================================================================
     KATALOG - Grid armada dengan filter
     ========================================================================= --}}
<section id="katalog" class="border-t border-white/[0.06] scroll-mt-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-20 sm:py-28">
        {{-- Header section --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-6 mb-10">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-300">Armada</p>
                <h2 class="mt-4 font-display text-3xl sm:text-4xl font-semibold text-white tracking-tight">
                    Mobil pilihan minggu ini.
                </h2>
            </div>

            {{-- Filter kategori --}}
            <div class="flex items-center gap-1 overflow-x-auto rounded-full border border-white/10 bg-ink-850 p-1" id="filterTabs">
                <button
                    type="button"
                    onclick="setCategoryFilter('all', this)"
                    class="category-tab shrink-0 rounded-full px-4 py-1.5 text-xs font-bold transition-all duration-200 cursor-pointer bg-white text-ink-950"
                    data-category="all"
                >
                    Semua
                </button>
                @foreach($categories as $cat)
                    <button
                        type="button"
                        onclick="setCategoryFilter('{{ $cat->name }}', this)"
                        class="category-tab shrink-0 rounded-full px-4 py-1.5 text-xs font-bold transition-all duration-200 cursor-pointer text-slate-400 hover:text-white"
                        data-category="{{ $cat->name }}"
                    >
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Grid kartu mobil --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5" id="carCardsGrid">
            @forelse ($cars->take(8) as $car)
                <div
                    class="car-card-item"
                    data-name="{{ strtolower($car->name) }}"
                    data-brand="{{ strtolower($car->brand) }}"
                    data-category="{{ $car->category->name ?? '' }}"
                >
                    @include('components.car-card', ['car' => $car])
                </div>
            @empty
                <div class="col-span-full py-16 text-center border border-dashed border-white/10 rounded-2xl">
                    <i data-lucide="car-front" class="w-10 h-10 text-slate-600 mx-auto mb-4"></i>
                    <p class="font-display font-semibold text-white">Belum ada unit tersedia</p>
                    <p class="text-sm text-slate-500 mt-1">Jalankan seeder untuk mengisi data armada.</p>
                </div>
            @endforelse
        </div>

        {{-- Empty state --}}
        <div id="noResultsMessage" class="hidden py-16 text-center border border-dashed border-white/10 rounded-2xl my-4">
            <i data-lucide="search-x" class="w-10 h-10 text-slate-600 mx-auto mb-4"></i>
            <p class="font-display font-semibold text-white">Tidak ada mobil yang cocok</p>
            <p class="text-sm text-slate-500 mt-1 mb-6">Coba kata kunci atau tipe lain.</p>
            <button
                type="button"
                onclick="resetFilters()"
                class="px-5 py-2.5 bg-white text-ink-950 rounded-xl text-xs font-bold hover:bg-brand-300 transition-colors cursor-pointer"
            >
                Reset filter
            </button>
        </div>

        <div class="mt-12 flex items-center justify-between">
            <p class="text-xs text-slate-500">Menampilkan {{ min($cars->count(), 8) }} dari {{ $cars->count() }} unit tersedia</p>
            <a href="{{ route('cars.index') }}" class="group inline-flex items-center gap-2 text-sm font-bold text-white">
                <span class="border-b border-white/20 pb-0.5 group-hover:border-brand-300 transition-colors">Lihat seluruh armada</span>
                <i data-lucide="arrow-right" class="h-4 w-4 text-brand-400 transition-transform duration-200 group-hover:translate-x-1"></i>
            </a>
        </div>
    </div>
</section>

{{-- =========================================================================
     KEUNGGULAN - List editorial dua kolom, bukan 4 kartu
     ========================================================================= --}}
<section id="keunggulan" class="border-t border-white/[0.06] scroll-mt-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-20 sm:py-28">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
            <div class="lg:col-span-4">
                <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-300">Kenapa kami</p>
                <h2 class="mt-4 font-display text-3xl sm:text-4xl font-semibold text-white tracking-tight leading-tight">
                    Standar yang sama di setiap unit.
                </h2>
            </div>

            <div class="lg:col-span-8">
                <div class="divide-y divide-white/[0.07] border-t border-white/[0.07]">
                    @foreach ([
                        ['icon' => 'car', 'title' => 'Armada terawat & lengkap', 'desc' => 'Setiap unit melewati inspeksi berkala, servis terjadwal, dan dilengkapi dokumen legalitas yang valid.'],
                        ['icon' => 'receipt-text', 'title' => 'Harga tanpa kejutan', 'desc' => 'Tarif harian, denda, dan ongkos antar dihitung transparan di depan — sebelum Anda booking.'],
                        ['icon' => 'shield-check', 'title' => 'Perlindungan dua arah', 'desc' => 'Kondisi kendaraan dicatat dengan foto saat serah terima dan pengembalian, melindungi penyewa maupun pemilik.'],
                        ['icon' => 'clock', 'title' => 'Respons cepat', 'desc' => 'Bukti pembayaran diverifikasi maksimal 1×24 jam. Butuh bantuan? Tim kami siap membantu.'],
                    ] as $feat)
                        <div class="group flex gap-6 py-7 transition-colors duration-300 hover:bg-white/[0.015] sm:px-4 -mx-4 rounded-xl">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/[0.08] bg-ink-800 text-brand-300 transition-colors duration-300 group-hover:border-brand-400/30 group-hover:bg-brand-500/10">
                                <i data-lucide="{{ $feat['icon'] }}" class="h-5 w-5"></i>
                            </div>
                            <div>
                                <h3 class="font-display text-base font-semibold text-white group-hover:text-brand-200 transition-colors">{{ $feat['title'] }}</h3>
                                <p class="mt-1.5 text-sm leading-relaxed text-slate-400 max-w-xl">{{ $feat['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =========================================================================
     TESTIMONI - Kutipan besar, minimal
     ========================================================================= --}}
@if ($testimonials->isNotEmpty())
<section class="border-t border-white/[0.06]">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-20 sm:py-28">
        <div class="mb-12 flex items-end justify-between">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-300">Testimoni</p>
                <h2 class="mt-4 font-display text-3xl sm:text-4xl font-semibold text-white tracking-tight">
                    Kata para penyewa.
                </h2>
            </div>
            <div class="hidden sm:flex items-center gap-3">
                <div class="flex items-center gap-1.5 text-sm font-bold text-amber-300">
                    <i data-lucide="star" class="h-4 w-4 fill-amber-300"></i>
                    {{ $averageRating ? number_format($averageRating, 1) : '—' }} rata-rata
                </div>
                @if ($allReviews->isNotEmpty())
                    <button type="button" onclick="openReviewsModal()"
                            class="px-4 py-2 rounded-lg border border-white/10 text-xs font-bold text-slate-300 hover:border-brand-400/50 hover:text-white transition-colors cursor-pointer">
                        Lihat semua ulasan
                    </button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-px bg-white/[0.06] border border-white/[0.06] rounded-2xl overflow-hidden">
            @foreach ($testimonials->take(3) as $review)
                <figure class="bg-ink-900 p-7 flex flex-col transition-colors duration-300 hover:bg-ink-850">
                    <div class="flex gap-1 mb-5">
                        @for ($i = 1; $i <= 5; $i++)
                            <i data-lucide="star" class="h-3.5 w-3.5 {{ $i <= $review->rating ? 'fill-amber-300 text-amber-300' : 'text-slate-700' }}"></i>
                        @endfor
                    </div>
                    <blockquote class="text-[15px] leading-relaxed text-slate-300 flex-grow">
                        "{{ \Illuminate\Support\Str::limit($review->comment, 180) }}"
                    </blockquote>
                    <figcaption class="mt-6 flex items-center gap-3 border-t border-white/[0.06] pt-4">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-xs font-bold text-white">
                            {{ strtoupper(substr($review->user->name ?? 'P', 0, 1)) }}
                        </div>
                        <div class="leading-tight">
                            <div class="text-sm font-bold text-white">{{ $review->user->name ?? 'Pelanggan' }}</div>
                            <div class="text-[11px] text-slate-500">{{ $review->car ? $review->car->brand . ' ' . $review->car->name : 'RentCar' }}</div>
                        </div>
                    </figcaption>
                </figure>
            @endforeach
        </div>

        @if ($allReviews->isNotEmpty())
            <div class="mt-8 sm:hidden">
                <button type="button" onclick="openReviewsModal()"
                        class="px-4 py-2 rounded-lg border border-white/10 text-xs font-bold text-slate-300 hover:border-brand-400/50 hover:text-white transition-colors cursor-pointer">
                    Lihat semua ulasan
                </button>
            </div>
        @endif
    </div>
</section>
@endif

{{-- =========================================================================
     MODAL SEMUA ULASAN - Popup dengan filter bintang
     ========================================================================= --}}
@if ($allReviews->isNotEmpty())
<div id="reviewsModal" class="fixed inset-0 z-[90] hidden items-center justify-center p-4">
    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeReviewsModal()"></div>

    {{-- Panel --}}
    <div class="relative w-full max-w-2xl max-h-[85vh] flex flex-col rounded-2xl border border-white/10 bg-ink-900 shadow-2xl shadow-black/60 overflow-hidden">
        {{-- Header --}}
        <div class="flex items-center justify-between border-b border-white/[0.07] px-6 py-5">
            <div>
                <h3 class="font-display text-lg font-semibold text-white">Semua Ulasan Pelanggan</h3>
                <p class="mt-0.5 text-xs text-slate-500">{{ $allReviews->count() }} ulasan ·
                    <span class="text-amber-300 font-semibold">{{ $averageRating ? number_format($averageRating, 1) : '—' }}/5</span> rata-rata
                </p>
            </div>
            <button type="button" onclick="closeReviewsModal()" class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:text-white hover:bg-white/5 transition-colors cursor-pointer" aria-label="Tutup">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        {{-- Filter bintang --}}
        <div class="flex flex-wrap items-center gap-1.5 border-b border-white/[0.07] px-6 py-3">
            <button type="button" data-star="all" onclick="filterReviews('all', this)"
                    class="review-star-btn px-3 py-1.5 rounded-lg text-xs font-bold transition-colors bg-white text-ink-950 cursor-pointer">Semua</button>
            @for ($i = 5; $i >= 1; $i--)
                <button type="button" data-star="{{ $i }}" onclick="filterReviews({{ $i }}, this)"
                        class="review-star-btn flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold transition-colors text-slate-400 hover:text-white hover:bg-white/5 cursor-pointer">
                    <i data-lucide="star" class="h-3.5 w-3.5 fill-amber-300 text-amber-300"></i> {{ $i }}
                </button>
            @endfor
        </div>

        {{-- Daftar ulasan --}}
        <div id="reviewsModalList" class="flex-1 overflow-y-auto px-6 py-4 divide-y divide-white/[0.05]">
            @foreach ($allReviews as $review)
                <div class="review-item py-4" data-rating="{{ (int) $review->rating }}">
                    <div class="flex items-start gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-xs font-bold text-white">
                            {{ strtoupper(mb_substr($review->user->name ?? 'P', 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="text-sm font-semibold text-white">{{ $review->user->name ?? 'Pelanggan' }}</span>
                                <span class="text-xs text-slate-600">·</span>
                                <span class="text-xs text-slate-500">{{ $review->created_at->format('d M Y') }}</span>
                            </div>
                            <div class="mt-1 flex items-center gap-1">
                                @for ($s = 1; $s <= 5; $s++)
                                    <i data-lucide="star" class="h-3 w-3 {{ $s <= $review->rating ? 'fill-amber-300 text-amber-300' : 'text-slate-700' }}"></i>
                                @endfor
                                <span class="ml-1 text-[11px] text-slate-500">{{ $review->car ? $review->car->brand . ' ' . $review->car->name : '' }}</span>
                            </div>
                            @if ($review->comment)
                                <p class="mt-1.5 text-sm text-slate-400 leading-relaxed">"{{ $review->comment }}"</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
            <p id="reviewsModalEmpty" class="hidden py-10 text-center text-sm text-slate-500">Tidak ada ulasan dengan rating tersebut.</p>
        </div>
    </div>
</div>
@endif

{{-- =========================================================================
     TENTANG - Asimetris
     ========================================================================= --}}
<section id="tentang" class="border-t border-white/[0.06] scroll-mt-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-20 sm:py-28">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-5 relative">
                <div class="absolute -inset-3 rounded-3xl border border-white/[0.06] pointer-events-none"></div>
                <img
                    src="{{ \App\Services\PublicStorageService::url('cars/xpander.jpg') }}"
                    alt="Armada RentCar"
                    class="relative w-full rounded-2xl object-cover h-[380px] border border-white/[0.08]"
                >
                <div class="absolute -bottom-5 -right-3 sm:-right-5 rounded-xl border border-white/10 bg-ink-900/95 px-5 py-3.5 backdrop-blur shadow-2xl shadow-black/50">
                    <p class="font-display text-2xl font-bold text-white leading-none">Sejak 2019</p>
                    <p class="mt-1 text-[11px] text-slate-400">Melayani perjalanan Anda</p>
                </div>
            </div>

            <div class="lg:col-span-7 lg:pl-6">
                <p class="text-[11px] font-bold uppercase tracking-[0.25em] text-brand-300">Tentang kami</p>
                <h2 class="mt-4 font-display text-3xl sm:text-4xl font-semibold text-white tracking-tight leading-tight">
                    Rental mobil yang dipikirkan seperti layanan, bukan sekadar transaksi.
                </h2>
                <p class="mt-5 text-[15px] leading-relaxed text-slate-400 max-w-xl">
                    RentCar melayani penyewaan harian, mingguan, dan lepas kunci untuk individu maupun perusahaan. Setiap unit melewati inspeksi kelayakan berkala dan pembersihan menyeluruh sebelum diserahkan.
                </p>
                <p class="mt-4 text-[15px] leading-relaxed text-slate-400 max-w-xl">
                    Yang membedakan kami: dokumentasi serah terima yang rapi, aturan denda yang disetujui di awal, dan tim yang benar-benar menjawab saat Anda butuh.
                </p>

                <div class="mt-8 flex items-center gap-10 border-t border-white/[0.07] pt-7">
                    <div>
                        <p class="font-display text-2xl font-semibold text-white">{{ \App\Models\Booking::where('booking_status', '!=', 'cancelled')->count() }}</p>
                        <p class="mt-0.5 text-[11px] font-medium uppercase tracking-wider text-slate-500">Total Sewa</p>
                    </div>
                    <div class="h-8 w-px bg-white/[0.08]"></div>
                    <div>
                        <p class="font-display text-2xl font-semibold text-white">{{ $cars->count() }}</p>
                        <p class="mt-0.5 text-[11px] font-medium uppercase tracking-wider text-slate-500">Unit</p>
                    </div>
                    <div class="h-8 w-px bg-white/[0.08]"></div>
                    <div>
                        <p class="font-display text-2xl font-semibold text-amber-300">{{ $averageRating ? number_format($averageRating, 1) : '—' }}★</p>
                        <p class="mt-0.5 text-[11px] font-medium uppercase tracking-wider text-slate-500">Rating</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =========================================================================
     KONTAK / CTA
     ========================================================================= --}}
<section id="kontak" class="border-t border-white/[0.06] scroll-mt-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-20 sm:py-28">
        <div class="relative overflow-hidden rounded-3xl border border-white/[0.08] bg-ink-900">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(14,165,233,0.12),transparent_55%)]"></div>

            <div class="relative grid grid-cols-1 lg:grid-cols-2">
                <div class="p-8 sm:p-14">
                    <h2 class="font-display text-3xl sm:text-[2.75rem] font-semibold text-white tracking-tight leading-[1.1]">
                        Siap berangkat?
                    </h2>
                    <p class="mt-5 max-w-md text-[15px] leading-relaxed text-slate-400">
                        Booking bisa dilakukan kapan saja. Tim kami siap membantu memilih unit yang tepat untuk kebutuhan Anda.
                    </p>
                    <div class="mt-9 flex flex-col sm:flex-row gap-3">
                        <a href="#katalog" class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-7 py-3.5 text-sm font-bold text-ink-950 transition-colors duration-200 hover:bg-brand-300">
                            Lihat armada
                            <i data-lucide="arrow-right" class="h-4 w-4"></i>
                        </a>
                        <a href="https://wa.me/6281234567890" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 rounded-xl border border-white/15 px-7 py-3.5 text-sm font-bold text-white transition-colors duration-200 hover:border-emerald-400/50 hover:bg-emerald-500/10">
                            <i data-lucide="message-circle" class="h-4 w-4 text-emerald-400"></i>
                            WhatsApp CS
                        </a>
                    </div>
                </div>

                <div class="border-t lg:border-t-0 lg:border-l border-white/[0.07] bg-ink-950/40 p-8 sm:p-14">
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-500 mb-6">Hubungi kami</p>
                    <ul class="space-y-5">
                        @foreach ([
                            ['icon' => 'map-pin', 'label' => 'Kantor', 'value' => \App\Models\Setting::get('company_address')],
                            ['icon' => 'phone', 'label' => 'Telepon', 'value' => \App\Models\Setting::get('company_phone')],
                            ['icon' => 'mail', 'label' => 'Email', 'value' => \App\Models\Setting::get('company_email')],
                            ['icon' => 'clock', 'label' => 'Operasional', 'value' => \App\Models\Setting::get('company_hours')],
                        ] as $contact)
                            <li class="flex items-start gap-4 group">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-white/[0.08] bg-ink-800 text-brand-300 transition-colors duration-200 group-hover:border-brand-400/30">
                                    <i data-lucide="{{ $contact['icon'] }}" class="h-4 w-4"></i>
                                </span>
                                <span>
                                    <span class="block text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">{{ $contact['label'] }}</span>
                                    <span class="mt-0.5 block text-sm font-medium text-slate-200">{{ $contact['value'] }}</span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
    // State Filter Aktif
    let currentCategory = 'all';

    // Filter Mobil Berdasarkan Tab Kategori
    function filterCars() {
        const cards = document.querySelectorAll('.car-card-item');
        let visibleCount = 0;

        cards.forEach(card => {
            const category = card.dataset.category || '';
            const matchesCategory = currentCategory === 'all' || category === currentCategory;

            if (matchesCategory) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const noResults = document.getElementById('noResultsMessage');
        if (visibleCount === 0) {
            noResults.classList.remove('hidden');
        } else {
            noResults.classList.add('hidden');
        }
    }

    // Set Kategori dari Tab Pill
    function setCategoryFilter(category, clickedButton) {
        currentCategory = category;

        // Update tampilan tab: aktif = solid putih, nonaktif = transparan
        document.querySelectorAll('.category-tab').forEach(tab => {
            tab.classList.remove('bg-white', 'text-ink-950', 'shadow-sm');
            tab.classList.add('text-slate-400', 'hover:text-white');
        });

        if (clickedButton) {
            clickedButton.classList.remove('text-slate-400', 'hover:text-white');
            clickedButton.classList.add('bg-white', 'text-ink-950', 'shadow-sm');
        }

        // Sinkronkan ke dropdown jika ada
        const select = document.getElementById('categorySelect');
        if (select) {
            select.value = category;
        }

        filterCars();
    }

    // Reset Semua Filter
    function resetFilters() {
        const searchInput = document.getElementById('searchInput');
        if (searchInput) searchInput.value = '';

        const select = document.getElementById('categorySelect');
        if (select) select.value = 'all';

        setCategoryFilter('all', document.querySelector('.category-tab[data-category="all"]'));
    }

    // Modal Semua Ulasan
    function openReviewsModal() {
        const modal = document.getElementById('reviewsModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        if (window.lucide) lucide.createIcons();
    }

    function closeReviewsModal() {
        const modal = document.getElementById('reviewsModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    function filterReviews(star, btn) {
        document.querySelectorAll('.review-item').forEach(item => {
            const match = star === 'all' || item.dataset.rating === String(star);
            item.classList.toggle('hidden', !match);
        });
        document.querySelectorAll('.review-star-btn').forEach(b => {
            const active = b === btn;
            b.classList.toggle('bg-white', active);
            b.classList.toggle('text-ink-950', active);
            b.classList.toggle('text-slate-400', !active);
            b.classList.toggle('hover:bg-white/5', !active);
        });
        const visible = document.querySelectorAll('.review-item:not(.hidden)').length;
        document.getElementById('reviewsModalEmpty').classList.toggle('hidden', visible > 0);
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeReviewsModal();
    });

</script>
@endpush
