@extends(auth()->check() ? 'layouts.dashboard' : 'layouts.app')

@section('title', $car->brand . ' ' . $car->name)

@section('content')
    <div class="mx-auto max-w-5xl px-4 sm:px-6 py-10">
        <a href="{{ route('cars.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-brand-300 transition-colors">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke katalog
        </a>

        <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-3">
                <div class="rounded-2xl border border-white/[0.08] bg-ink-850 p-6 flex items-center justify-center">
                    <img id="mainCarPhoto" src="{{ $car->image_url }}" alt="{{ $car->brand }} {{ $car->name }}" class="max-h-72 w-auto object-contain">
                </div>
                @if ($car->images->isNotEmpty())
                    <div class="grid grid-cols-4 gap-2">
                        <button type="button" data-photo-url="{{ $car->image_url }}" onclick="switchCarPhoto(this)" class="rounded-xl border-2 border-brand-400 bg-ink-800 p-1.5 overflow-hidden">
                            <img src="{{ $car->image_url }}" alt="Foto utama" class="h-14 w-full object-cover rounded-lg">
                        </button>
                        @foreach ($car->images as $img)
                            <button type="button" data-photo-url="{{ \App\Services\PublicStorageService::url($img->image_path) }}" onclick="switchCarPhoto(this)" class="rounded-xl border border-white/[0.08] bg-ink-800 p-1.5 overflow-hidden hover:border-brand-400/60 transition-colors">
                                <img src="{{ \App\Services\PublicStorageService::url($img->image_path) }}" alt="Galeri {{ $car->name }}" class="h-14 w-full object-cover rounded-lg">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="lg:sticky lg:top-24 self-start rounded-2xl border border-white/[0.08] bg-ink-850 p-6">
                <span class="text-[10px] font-bold text-brand-300 uppercase tracking-[0.18em]">{{ $car->category->name ?? 'Mobil' }}</span>
                <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">{{ $car->brand }} {{ $car->name }}</h1>
                <p class="mt-3 font-display text-2xl font-semibold text-white">Rp {{ number_format($car->price_per_day, 0, ',', '.') }} <span class="text-sm font-medium text-slate-500">/ hari</span></p>

                @php $avg = $car->averageRating(); @endphp
                <p class="mt-2.5 text-sm text-slate-400">
                    @if ($avg)
                        <span class="text-amber-400">&#9733;</span> <strong class="text-slate-200">{{ number_format($avg, 1) }}</strong> dari 5 ({{ $car->reviews_count }} ulasan)
                    @else
                        Belum ada ulasan.
                    @endif
                </p>

                <dl class="mt-6 grid grid-cols-2 gap-4 text-sm border-t border-white/[0.07] pt-5">
                    <div><dt class="text-slate-500 text-[10px] font-bold uppercase tracking-wider">Tahun</dt><dd class="font-semibold text-slate-200 mt-0.5">{{ $car->year }}</dd></div>
                    <div><dt class="text-slate-500 text-[10px] font-bold uppercase tracking-wider">Kursi</dt><dd class="font-semibold text-slate-200 mt-0.5">{{ $car->seats }}</dd></div>
                    <div><dt class="text-slate-500 text-[10px] font-bold uppercase tracking-wider">Transmisi</dt><dd class="font-semibold text-slate-200 mt-0.5">{{ ucfirst($car->transmission) }}</dd></div>
                    <div><dt class="text-slate-500 text-[10px] font-bold uppercase tracking-wider">Status</dt><dd class="font-semibold mt-0.5 {{ $car->status === 'available' ? 'text-emerald-300' : 'text-rose-300' }}">{{ $car->status === 'available' ? 'Tersedia' : 'Tidak tersedia' }}</dd></div>
                </dl>

                @if ($car->description)
                    <p class="mt-5 text-sm text-slate-400 leading-relaxed">{{ $car->description }}</p>
                @endif

                <form action="{{ route('cars.show', $car) }}" method="GET" class="mt-6 rounded-xl border border-white/[0.08] bg-ink-800/60 p-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-2.5">Cek Ketersediaan Tanggal</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <input type="date" name="start_date" value="{{ $startDate }}" min="{{ now()->format('Y-m-d') }}" required class="rounded-lg bg-ink-800 border border-white/10 px-3 py-2 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
                        <input type="date" name="end_date" value="{{ $endDate }}" min="{{ now()->format('Y-m-d') }}" required class="rounded-lg bg-ink-800 border border-white/10 px-3 py-2 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
                        <button type="submit" class="rounded-lg bg-white px-3 py-2 text-xs font-bold text-ink-950 hover:bg-brand-300 transition-colors">Cek</button>
                    </div>
                    @if ($availabilityChecked)
                        @if ($isAvailableForDates)
                            <p class="mt-2.5 text-xs font-semibold text-emerald-300">Tersedia untuk tanggal {{ $startDate }} s/d {{ $endDate }}.</p>
                        @else
                            <p class="mt-2.5 text-xs font-semibold text-rose-300">Tidak tersedia / sudah dibooking pada tanggal tersebut.</p>
                        @endif
                    @endif
                </form>

                @if ($car->status === 'available')
                    @auth
                        <a href="{{ route(auth()->user()->isStaffOrAdmin() ? 'admin.rentals.create' : 'customer.rentals.create', ['car_id' => $car->id]) }}"
                           class="mt-6 inline-flex px-6 py-3 bg-white text-ink-950 text-sm font-bold rounded-xl hover:bg-brand-300 transition-colors">Sewa Mobil Ini</a>
                    @else
                        <a href="{{ route('login') }}" class="mt-6 inline-flex px-6 py-3 bg-white text-ink-950 text-sm font-bold rounded-xl hover:bg-brand-300 transition-colors">Masuk untuk Menyewa</a>
                    @endauth
                @endif
            </div>
        </div>

        <section class="mt-12">
            <h2 class="font-display text-lg font-semibold text-white mb-4">Ulasan Pelanggan</h2>
            <div class="space-y-2.5">
                @forelse ($reviews as $review)
                    <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-display font-semibold text-white">{{ $review->user->name ?? 'Pelanggan' }}</span>
                            <span class="text-xs text-slate-500">{{ $review->created_at->format('d M Y') }}</span>
                        </div>
                        <div class="text-amber-400 tracking-widest mt-1">{{ str_repeat('★', $review->rating) }}<span class="text-slate-700">{{ str_repeat('★', 5 - $review->rating) }}</span></div>
                        @if ($review->comment)
                            <p class="mt-1.5 text-sm text-slate-400">{{ $review->comment }}</p>
                        @endif
                    </div>
                @empty
                    <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-6 text-center text-sm text-slate-500">
                        Belum ada ulasan untuk mobil ini.
                    </div>
                @endforelse
            </div>
            <div class="mt-4">{{ $reviews->links() }}</div>
        </section>
    </div>

    <script>
        function switchCarPhoto(btn) {
            const url = btn.getAttribute('data-photo-url');
            if (!url) return;
            document.getElementById('mainCarPhoto').src = url;
            btn.parentElement.querySelectorAll('button').forEach((el) => {
                el.classList.remove('border-2', 'border-brand-400');
                el.classList.add('border', 'border-white/[0.08]');
            });
            btn.classList.remove('border', 'border-white/[0.08]');
            btn.classList.add('border-2', 'border-brand-400');
        }
    </script>
@endsection
