@extends('layouts.dashboard')

@section('title', 'Notifikasi')
@section('page-title', 'Notifikasi')

@section('content')
<div class="space-y-6">
    <div class="flex items-end justify-between gap-4">
        <div>
            <h1 class=" font-display text-2xl font-semibold text-white tracking-tight">Notifikasi</h1>
            <p class="mt-1 text-sm text-slate-400">Pembaruan status booking, pembayaran, denda, dan ulasan.</p>
        </div>
        @if(auth()->user()->unreadNotifications->count() > 0)
            <form action="{{ route('notifications.read') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold transition-colors">
                    Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="space-y-2.5">
        @forelse($notifications as $notification)
            @php
                $rawUrl = $notification->data['url'] ?? '#';
                if ($rawUrl !== '#') {
                    $path = parse_url($rawUrl, PHP_URL_PATH) ?: '/';
                    $query = parse_url($rawUrl, PHP_URL_QUERY);
                    $targetUrl = $query ? "{$path}?{$query}" : $path;
                } else {
                    $targetUrl = '#';
                }
            @endphp
            <a href="{{ $targetUrl }}" class="block rounded-xl border p-4.5 px-5 py-4 transition-colors group
                {{ $notification->read_at ? 'border-white/[0.07] bg-ink-850 hover:bg-white/[0.02]' : 'border-brand-500/25 bg-brand-500/[0.07] hover:bg-brand-500/[0.11]' }}">
                <div class="flex items-center justify-between gap-3">
                    <p class="font-display font-semibold text-sm {{ $notification->read_at ? 'text-slate-300' : 'text-white' }} group-hover:text-brand-200 transition-colors">
                        {{ $notification->data['title'] ?? 'Notifikasi' }}
                    </p>
                    <span class="text-[11px] text-slate-500 shrink-0">{{ $notification->created_at->diffForHumans() }}</span>
                </div>
                <p class="mt-1 text-sm {{ $notification->read_at ? 'text-slate-400' : 'text-slate-300' }}">{{ $notification->data['message'] ?? '' }}</p>
            </a>
        @empty
            <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-10 text-center">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl border border-white/[0.08] bg-ink-800">
                    <i data-lucide="bell-off" class="w-6 h-6 text-slate-500"></i>
                </div>
                <p class="font-display font-semibold text-white">Belum ada notifikasi</p>
                <p class="mt-1 text-xs text-slate-500">Pembaruan akan muncul di sini.</p>
            </div>
        @endforelse
    </div>

    <div>{{ $notifications->links() }}</div>
</div>
@endsection