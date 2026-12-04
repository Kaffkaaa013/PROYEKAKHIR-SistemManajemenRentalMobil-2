@extends('layouts.dashboard')

@section('title', 'Beri Ulasan')
@section('page-title', 'Beri Ulasan')

@section('content')
    <div class="mb-8">
        <a href="{{ route('customer.rentals.show', $booking) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-brand-300 transition-colors mb-3">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Detail Booking
        </a>
        <h1 class=" font-display text-2xl font-semibold text-white tracking-tight">{{ $booking->car->brand }} {{ $booking->car->name }}</h1>
        <p class="mt-1 text-sm text-slate-400">Booking #{{ $booking->id }} · {{ $booking->start_date->format('d M Y') }} – {{ $booking->end_date->format('d M Y') }}</p>
    </div>

    <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-6 max-w-xl">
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
                <input type="hidden" name="rating" id="ratingValue" value="{{ old('rating') }}" required>
                <div class="flex gap-1.5" id="starRating">
                    @for ($i = 1; $i <= 5; $i++)
                        <button type="button" data-value="{{ $i }}" aria-label="{{ $i }} bintang"
                            class="star-btn text-3xl cursor-pointer transition-colors select-none {{ (int) old('rating') >= $i ? 'text-amber-400' : 'text-slate-700 hover:text-amber-300' }}">&#9733;</button>
                    @endfor
                </div>
                <p id="ratingError" class="hidden mt-1.5 text-[11px] text-rose-300">Pilih rating bintang 1 sampai 5.</p>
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

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const stars = document.querySelectorAll('#starRating .star-btn');
            const ratingInput = document.getElementById('ratingValue');
            const ratingError = document.getElementById('ratingError');
            let selected = parseInt(ratingInput.value) || 0;

            function paint(value) {
                stars.forEach(btn => {
                    const v = parseInt(btn.dataset.value);
                    btn.classList.toggle('text-amber-400', v <= value);
                    btn.classList.toggle('text-slate-700', v > value);
                    btn.classList.toggle('hover:text-amber-300', v > value);
                });
            }

            stars.forEach(btn => {
                btn.addEventListener('click', () => {
                    selected = parseInt(btn.dataset.value);
                    ratingInput.value = selected;
                    ratingError.classList.add('hidden');
                    paint(selected);
                });
                btn.addEventListener('mouseenter', () => paint(selected || parseInt(btn.dataset.value)));
            });

            document.getElementById('starRating').addEventListener('mouseleave', () => paint(selected));

            ratingInput.closest('form').addEventListener('submit', (e) => {
                if (!selected) {
                    e.preventDefault();
                    ratingError.classList.remove('hidden');
                }
            });

            paint(selected);
        });
    </script>
@endsection
