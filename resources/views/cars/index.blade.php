@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.app')

@section('title', 'Katalog Mobil - RentalMobil')

@section('content')
    <div class="border-b border-white/[0.07] py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Armada</p>
            <h1 class="mt-2 font-display text-3xl sm:text-4xl font-semibold text-white tracking-tight">Katalog Armada</h1>
            <p class="mt-2 text-sm text-slate-400">Cari mobil sesuai kebutuhan dan cek ketersediaan tanggal secara langsung.</p>

            <form action="{{ route('cars.index') }}" method="GET" class="mt-8 grid grid-cols-1 gap-px rounded-2xl border border-white/[0.08] bg-white/[0.06] overflow-hidden md:grid-cols-5">
                <div class="bg-ink-850 p-4 md:col-span-2">
                    <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Cari Merek / Model</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Contoh: Avanza, Brio, Innova..." class="w-full bg-transparent text-sm text-slate-200 placeholder-slate-600 focus:outline-none">
                </div>
                <div class="bg-ink-850 p-4">
                    <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Kategori</label>
                    <select name="category_id" class="w-full bg-transparent text-sm text-slate-200 focus:outline-none">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="bg-ink-850 p-4">
                    <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" min="{{ now()->format('Y-m-d') }}" class="w-full bg-transparent text-sm text-slate-200 focus:outline-none">
                </div>
                <div class="bg-ink-850 p-4 flex flex-col justify-between gap-2">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500">Sampai</label>
                    <div class="flex gap-2">
                        <input type="date" name="end_date" value="{{ $endDate }}" min="{{ now()->format('Y-m-d') }}" class="w-full bg-transparent text-sm text-slate-200 focus:outline-none">
                        <button type="submit" class="shrink-0 rounded-lg bg-white px-4 py-2 text-xs font-bold text-ink-950 hover:bg-brand-300 transition-colors">Cari</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @if($startDate && $endDate)
            <div class="mb-6 flex items-center justify-between rounded-xl border border-brand-500/25 bg-brand-500/10 px-4 py-3 text-sm text-brand-200">
                <span>Menampilkan mobil yang <strong>tersedia</strong> untuk tanggal <strong>{{ $startDate }}</strong> s/d <strong>{{ $endDate }}</strong>.</span>
                <a href="{{ route('cars.index') }}" class="font-semibold underline hover:text-brand-100">Reset Filter</a>
            </div>
        @endif

        @if($cars->isEmpty())
            <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-12 text-center">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl border border-white/[0.08] bg-ink-800">
                    <i data-lucide="search-x" class="w-6 h-6 text-slate-500"></i>
                </div>
                <p class="font-display font-semibold text-white">Tidak ada mobil yang sesuai</p>
                <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau reset pencarian.</p>
                <a href="{{ route('cars.index') }}" class="mt-5 inline-flex items-center gap-1.5 rounded-xl bg-white px-5 py-2.5 text-xs font-bold text-ink-950 hover:bg-brand-300 transition-colors">
                    Lihat Semua Mobil
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($cars as $car)
                    <x-car-card :car="$car" />
                @endforeach
            </div>

            <div class="mt-8">
                {{ $cars->links() }}
            </div>
        @endif

        {{-- Area Layanan --}}
        <div class="mt-14 rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
            <h2 class="font-display text-lg font-semibold text-white">Area Layanan & Titik Penjemputan</h2>
            <p class="mt-1.5 text-sm text-slate-400">Pilih ambil di kantor pusat, titik temu strategis, atau layanan antar-jemput langsung ke alamat Anda.</p>
            <div class="mt-5 grid grid-cols-1 gap-px rounded-xl border border-white/[0.06] bg-white/[0.04] overflow-hidden md:grid-cols-3">
                <div class="bg-ink-850/80 p-5">
                    <p class="text-sm font-display font-semibold text-white">Kantor Pusat (Gratis)</p>
                    <p class="mt-1.5 text-xs text-slate-400">{{ \App\Models\Setting::get('company_address') }}. {{ \App\Models\Setting::get('company_hours') }}.</p>
                </div>
                <div class="bg-ink-850/80 p-5">
                    <p class="text-sm font-display font-semibold text-white">Bandara & Stasiun Utama</p>
                    <p class="mt-1.5 text-xs text-slate-400">Bandara Soekarno-Hatta, Halim Perdanakusuma, Stasiun Gambir & Pasar Senen.</p>
                </div>
                <div class="bg-ink-850/80 p-5">
                    <p class="text-sm font-display font-semibold text-white">Antar-Jemput Alamat (Jabodetabek)</p>
                    <p class="mt-1.5 text-xs text-slate-400">Pengantaran langsung ke rumah, hotel, atau kantor saat mengisi form booking.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
