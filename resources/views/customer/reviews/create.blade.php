@extends('layouts.dashboard')

@section('title', 'Beri Ulasan')
@section('page-title', 'Beri Ulasan')

@section('content')
    <div class="mb-8">
        <a href="{{ route('customer.rentals.show', $booking) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-brand-300 transition-colors mb-3">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Detail Booking
        </a>
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Ulasan</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">{{ $booking->car->brand }} {{ $booking->car->name }}</h1>
        <p class="mt-2 text-sm text-slate-400">Booking #{{ $booking->id }} · {{ $booking->start_date->format('d M Y') }} – {{ $booking->end_date->format('d M Y') }}</p>
    </div>

    <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 max-w-xl">
        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-rose-400/10 border border-rose-400/20 text-rose-200 text-xs">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('customer.reviews.store', $booking) }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <span class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-3">Rating *</span>
                <div class="flex flex-row-reverse justify-start gap-1.5">
                    @for ($i = 5; $i >= 1; $i--)
                        <input type="radio" name="rating" id="rating{{ $i }}" value="{{ $i }}" class="peer sr-only" {{ (int) old('rating') === $i ? 'checked' : '' }} required>
                        <label for="rating{{ $i }}" title="{{ $i }} bintang"
                            class="text-3xl cursor-pointer text-slate-700 transition-colors peer-checked:text-amber-400 peer-hover:text-amber-300 hover:text-amber-300 select-none">&#9733;</label>
                    @endfor
                </div>
            </div>

            <div>
                <label for="comment" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Ulasan <span class="text-slate-500 font-normal normal-case">(opsional)</span></label>
                <textarea name="comment" id="comment" rows="4" maxlength="1000" placeholder="Ceritakan pengalaman Anda menyewa mobil ini..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none resize-none">{{ old('comment') }}</textarea>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('customer.rentals.show', $booking) }}" class="px-5 py-2.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-bold rounded-xl transition-colors">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">Kirim Ulasan</button>
            </div>
        </form>
    </div>
@endsection
