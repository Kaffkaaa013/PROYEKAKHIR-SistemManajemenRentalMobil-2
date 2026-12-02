{{--
    Kartu Mobil - Komponen Reusable Katalog Mobil (edisi premium)
    - Foto dengan treatment bersih + hover zoom halus
    - Harga & spesifikasi dengan hierarki jelas
    - Hover: border brighten, card lift, CTA state
--}}

@php
    $carName = $car->brand . ' ' . $car->name;
    $carCategory = $car->category->name ?? 'Mobil';
    $carSeats = $car->seats;
    $carTrans = ucfirst($car->transmission);
    $carPrice = $car->price_per_day;
    $carImgSrc = \App\Services\PublicStorageService::url($car->image);
    $isAvailable = $car->status === 'available';
    $carStatus = $isAvailable ? 'Tersedia' : ($car->status === 'maintenance' ? 'Perawatan' : 'Tidak Tersedia');
    $avgRating = $car->averageRating();
@endphp

<div class="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-white/[0.07] bg-ink-850 transition-all duration-300 hover:-translate-y-1 hover:border-brand-400/30 hover:shadow-[0_20px_50px_-12px_rgba(2,132,199,0.25)]">
    {{-- Area Foto --}}
    <a href="{{ route('cars.show', $car) }}" class="relative block h-52 overflow-hidden bg-gradient-to-b from-ink-800 to-ink-850">
        <img
            src="{{ $carImgSrc }}"
            alt="{{ $carName }}"
            class="h-full w-full object-contain p-6 transition-transform duration-700 ease-out group-hover:scale-[1.06]"
            loading="lazy"
            onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&w=600&q=80';"
        >

        {{-- Status ketersediaan --}}
        <span class="absolute left-4 top-4 rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider backdrop-blur-md {{ $isAvailable ? 'border-emerald-400/30 bg-emerald-950/60 text-emerald-300' : 'border-white/10 bg-ink-950/60 text-slate-400' }}">
            {{ $carStatus }}
        </span>

        {{-- Aksen garis bawah foto --}}
        <span class="absolute inset-x-0 bottom-0 h-px bg-gradient-to-r from-transparent via-white/10 to-transparent"></span>
    </a>

    {{-- Konten --}}
    <div class="flex flex-1 flex-col p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-slate-500">{{ $carCategory }}</p>
                <h3 class="mt-1 truncate font-display text-lg font-semibold text-white transition-colors group-hover:text-brand-300">
                    {{ $carName }}
                </h3>
            </div>
            @if ($avgRating)
                <span class="flex shrink-0 items-center gap-1 rounded-full bg-amber-400/10 px-2 py-1 text-[11px] font-bold text-amber-300">
                    <i data-lucide="star" class="h-3 w-3 fill-amber-300"></i>{{ number_format($avgRating, 1) }}
                </span>
            @endif
        </div>

        {{-- Harga --}}
        <div class="mt-3 flex items-baseline gap-1.5">
            <span class="font-display text-2xl font-bold tracking-tight text-white">
                Rp {{ number_format($carPrice, 0, ',', '.') }}
            </span>
            <span class="text-xs font-medium text-slate-500">/ hari</span>
        </div>

        {{-- Spesifikasi --}}
        <div class="mt-4 flex items-center gap-4 border-t border-white/[0.06] pt-4 text-xs font-medium text-slate-400">
            <span class="flex items-center gap-1.5">
                <i data-lucide="users" class="h-3.5 w-3.5 text-brand-400"></i>{{ $carSeats }} Kursi
            </span>
            <span class="h-3 w-px bg-white/10"></span>
            <span class="flex items-center gap-1.5">
                <i data-lucide="settings-2" class="h-3.5 w-3.5 text-brand-400"></i>{{ $carTrans }}
            </span>
        </div>

        {{-- Aksi --}}
        <div class="mt-auto flex gap-2 pt-5">
            <a
                href="{{ route('cars.show', $car) }}"
                class="flex-1 rounded-xl border border-white/10 bg-white/[0.03] py-2.5 text-center text-xs font-bold text-slate-300 transition-all duration-200 hover:border-white/20 hover:bg-white/[0.07] hover:text-white"
            >
                Detail
            </a>
            @auth
                @if (in_array(auth()->user()->role, ['customer', 'admin', 'staff'], true) && $isAvailable)
                    <a href="{{ route(auth()->user()->isStaffOrAdmin() ? 'admin.rentals.create' : 'customer.rentals.create', ['car_id' => $car->id]) }}"
                       class="flex-1 rounded-xl bg-brand-600 py-2.5 text-center text-xs font-bold text-white transition-all duration-200 hover:bg-brand-500 active:scale-[0.98]">
                        Sewa
                    </a>
                @endif
            @else
                <a href="{{ route('login') }}"
                   class="flex-1 rounded-xl bg-brand-600 py-2.5 text-center text-xs font-bold text-white transition-all duration-200 hover:bg-brand-500 active:scale-[0.98]">
                    Sewa
                </a>
            @endauth
        </div>
    </div>
</div>
