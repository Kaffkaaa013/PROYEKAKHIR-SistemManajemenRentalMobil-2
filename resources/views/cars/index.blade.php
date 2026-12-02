@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.app')

@section('title', 'Katalog Mobil - RentalMobil')

@section('content')
    <div class="bg-gradient-to-br from-slate-50 via-blue-50/40 to-white border-b border-slate-200 py-12 text-slate-900">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold tracking-tight text-slate-900">Katalog Armada Lengkap</h1>
            <p class="mt-2 text-slate-600">Cari mobil sesuai kebutuhan dan cek ketersediaan tanggal secara langsung.</p>

            <form action="{{ route('cars.index') }}" method="GET" class="mt-6 grid grid-cols-1 gap-3 rounded-2xl bg-white p-4 text-slate-900 shadow-lg md:grid-cols-5">
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Cari Merek / Model</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Contoh: Avanza, Brio, Innova..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Kategori</label>
                    <select name="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Tanggal Mulai</label>
                    <input type="date" name="start_date" value="{{ $startDate }}" min="{{ now()->format('Y-m-d') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                </div>
                <div class="flex flex-col justify-end gap-2 sm:flex-row md:flex-col">
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Tanggal Selesai</label>
                    <div class="flex gap-2">
                        <input type="date" name="end_date" value="{{ $endDate }}" min="{{ now()->format('Y-m-d') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                        <button type="submit" class="shrink-0 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Cari</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @if($startDate && $endDate)
            <div class="mb-6 flex items-center justify-between rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                <span>Menampilkan mobil yang <strong>tersedia</strong> untuk tanggal <strong>{{ $startDate }}</strong> s/d <strong>{{ $endDate }}</strong>.</span>
                <a href="{{ route('cars.index') }}" class="font-semibold underline hover:text-blue-950">Reset Filter</a>
            </div>
        @endif

        @if($cars->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-12 text-center">
                <p class="text-lg font-semibold text-slate-700">Tidak ada mobil yang sesuai dengan filter Anda.</p>
                <a href="{{ route('cars.index') }}" class="mt-4 inline-block rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Lihat Semua Mobil</a>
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

        <!-- Area Layanan & Titik Penjemputan -->
        <div class="mt-14 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-xl font-bold text-slate-900">Area Layanan & Titik Penjemputan</h2>
            <p class="mt-1 text-sm text-slate-600">Pilih ambil di kantor pusat, titik temu strategis, atau layanan antar-jemput langsung ke alamat Anda.</p>
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="font-semibold text-slate-900">Kantor Pusat (Gratis)</p>
                    <p class="mt-1 text-xs text-slate-600">{{ \App\Models\Setting::get('company_address') }}. {{ \App\Models\Setting::get('company_hours') }}.</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="font-semibold text-slate-900">Bandara & Stasiun Utama</p>
                    <p class="mt-1 text-xs text-slate-600">Bandara Soekarno-Hatta, Halim Perdanakusuma, Stasiun Gambir & Pasar Senen.</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="font-semibold text-slate-900">Antar-Jemput Alamat (Jabodetabek)</p>
                    <p class="mt-1 text-xs text-slate-600">Tersedia pengantaran langsung ke rumah, hotel, atau kantor saat mengisi form booking.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
