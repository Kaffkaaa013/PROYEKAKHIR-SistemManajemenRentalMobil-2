@extends('layouts.dashboard')

@section('title', 'Notifikasi')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Notifikasi</h1>
            <p class="text-sm text-slate-500">Pembaruan status booking, pembayaran, denda, dan ulasan.</p>
        </div>
        @if(auth()->user()->unreadNotifications->count() > 0)
            <form action="{{ route('notifications.read') }}" method="POST">
                @csrf
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                    Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="space-y-3">
        @forelse($notifications as $notification)
            <a href="{{ $notification->data['url'] ?? '#' }}" class="block rounded-xl border p-4 transition {{ $notification->read_at ? 'border-slate-200 bg-white' : 'border-blue-200 bg-blue-50/60' }}">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-bold text-slate-900 text-sm">{{ $notification->data['title'] ?? 'Notifikasi' }}</p>
                    <span class="text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                </div>
                <p class="mt-1 text-sm text-slate-600">{{ $notification->data['message'] ?? '' }}</p>
            </a>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Belum ada notifikasi.
            </div>
        @endforelse
    </div>

    <div>{{ $notifications->links() }}</div>
</div>
@endsection