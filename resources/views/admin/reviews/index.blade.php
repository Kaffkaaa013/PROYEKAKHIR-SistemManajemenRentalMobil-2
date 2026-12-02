@extends('layouts.dashboard')

@section('title', 'Moderasi Ulasan')
@section('page-title', 'Moderasi Ulasan')

@section('content')
    <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="mt-1.5 font-display text-2xl font-semibold text-white tracking-tight">Moderasi Ulasan</h1>
            <p class="mt-1 text-sm text-slate-400">Ulasan tampil di beranda &amp; halaman mobil selama status <span class="text-slate-200">Tampil</span>. Komentar customer tidak dapat diubah.</p>
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="mb-6 grid grid-cols-2 lg:grid-cols-4 gap-px rounded-xl border border-white/[0.07] bg-white/[0.05] overflow-hidden">
        <div class="bg-ink-850 px-5 py-4">
            <p class="font-display text-2xl font-semibold text-white">{{ $stats['total'] }}</p>
            <p class="mt-0.5 text-[11px] font-medium uppercase tracking-wider text-slate-500">Total Ulasan</p>
        </div>
        <div class="bg-ink-850 px-5 py-4">
            <p class="font-display text-2xl font-semibold text-emerald-300">{{ $stats['visible'] }}</p>
            <p class="mt-0.5 text-[11px] font-medium uppercase tracking-wider text-slate-500">Tampil</p>
        </div>
        <div class="bg-ink-850 px-5 py-4">
            <p class="font-display text-2xl font-semibold text-amber-300">{{ $stats['hidden'] }}</p>
            <p class="mt-0.5 text-[11px] font-medium uppercase tracking-wider text-slate-500">Disembunyikan</p>
        </div>
        <div class="bg-ink-850 px-5 py-4">
            <p class="font-display text-2xl font-semibold text-white">{{ $stats['avg'] ? number_format($stats['avg'], 1) : '—' }}</p>
            <p class="mt-0.5 text-[11px] font-medium uppercase tracking-wider text-slate-500">Rating Rata-rata</p>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.reviews.index') }}" class="mb-5 flex flex-wrap items-center gap-2">
        <div class="flex gap-1 rounded-xl border border-white/[0.08] bg-ink-850 p-1">
            @foreach (['all' => 'Semua', 'visible' => 'Tampil', 'hidden' => 'Disembunyikan'] as $key => $label)
                <a href="{{ route('admin.reviews.index', ['visibility' => $key, 'rating' => $rating]) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors {{ $visibility === $key ? 'bg-white text-ink-950' : 'text-slate-400 hover:text-slate-200' }}">{{ $label }}</a>
            @endforeach
        </div>
        <select name="rating" onchange="this.form.submit()" class="rounded-xl bg-ink-800 border border-white/10 px-3 py-2 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
            <option value="">Semua Rating</option>
            @for ($i = 5; $i >= 1; $i--)
                <option value="{{ $i }}" @selected((string) $rating === (string) $i)>{{ $i }} bintang</option>
            @endfor
        </select>
        @if ($rating)
            <a href="{{ route('admin.reviews.index', ['visibility' => $visibility]) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-300 transition-colors">Reset</a>
        @endif
    </form>

    {{-- Daftar ulasan --}}
    <div class="overflow-hidden rounded-xl border border-white/[0.07] bg-ink-850">
        <div class="divide-y divide-white/[0.05]">
            @forelse ($reviews as $review)
                <div class="px-5 py-5 sm:px-6 {{ $review->is_visible ? '' : 'opacity-60' }}">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                        {{-- Avatar --}}
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-sm font-bold text-white">
                            {{ strtoupper(mb_substr($review->user->name ?? 'P', 0, 1)) }}
                        </div>

                        {{-- Konten --}}
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <span class="text-sm font-semibold text-white">{{ $review->user->name ?? 'Pelanggan' }}</span>
                                <span class="text-xs text-slate-500">{{ $review->car ? $review->car->brand . ' ' . $review->car->name : '—' }}</span>
                                <span class="text-xs text-slate-600">·</span>
                                <span class="text-xs text-slate-500">{{ $review->created_at->format('d M Y H:i') }}</span>
                                @unless ($review->is_visible)
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-400/10 text-amber-300 border border-amber-400/20">Disembunyikan</span>
                                @endunless
                            </div>

                            <div class="mt-1.5 flex items-center gap-2">
                                <span class="text-amber-400 text-sm tracking-wider">{{ str_repeat('★', (int) $review->rating) }}<span class="text-slate-700">{{ str_repeat('★', 5 - (int) $review->rating) }}</span></span>
                                <span class="text-xs font-semibold text-slate-400">{{ $review->rating }}/5</span>
                            </div>

                            @if ($review->comment)
                                <p class="mt-2 text-sm text-slate-300 leading-relaxed">"{{ $review->comment }}"</p>
                            @else
                                <p class="mt-2 text-xs text-slate-500 italic">Rating tanpa komentar.</p>
                            @endif

                            <p class="mt-2 text-[11px] text-slate-600">
                                Booking #{{ $review->booking_id }} · Invoice {{ $review->booking->invoice_number ?? '-' }}
                            </p>
                        </div>

                        {{-- Aksi --}}
                        <div class="shrink-0 flex sm:flex-col items-center sm:items-end gap-2">
                            <form action="{{ route('admin.reviews.toggle-visibility', $review) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="px-3.5 py-1.5 text-xs font-bold rounded-lg border transition-colors cursor-pointer {{ $review->is_visible ? 'border-white/15 text-slate-300 hover:bg-white/5' : 'border-emerald-400/30 text-emerald-300 hover:bg-emerald-400/10' }}">
                                    {{ $review->is_visible ? 'Sembunyikan' : 'Tampilkan' }}
                                </button>
                            </form>
                            <a href="{{ route('admin.rentals.show', $review->booking_id) }}" class="text-xs font-semibold text-slate-500 hover:text-brand-300 transition-colors">Detail Booking</a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-6 py-14 text-center">
                    <i data-lucide="message-square-off" class="w-8 h-8 mx-auto text-slate-600 mb-2"></i>
                    <p class="text-sm text-slate-400">Belum ada ulasan yang cocok dengan filter.</p>
                </div>
            @endforelse
        </div>
        @if ($reviews->hasPages())
            <div class="border-t border-white/[0.06] px-5 py-4">{{ $reviews->links() }}</div>
        @endif
    </div>
@endsection
