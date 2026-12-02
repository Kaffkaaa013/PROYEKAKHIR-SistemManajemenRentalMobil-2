@extends('layouts.dashboard')

@section('title', 'Log Aktivitas Admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Log Aktivitas Admin</h1>
            <p class="text-sm text-slate-500">Riwayat aksi penting oleh admin dan petugas.</p>
        </div>
        <form action="{{ route('admin.activity-logs.index') }}" method="GET" class="flex items-center gap-2">
            <input type="date" name="date" value="{{ $date ?? '' }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
            <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">Filter</button>
            @if($date)
                <a href="{{ route('admin.activity-logs.index') }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">User</th>
                        <th class="px-5 py-3">Aksi</th>
                        <th class="px-5 py-3">Deskripsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-800">{{ $log->user?->name ?? '-' }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $log->action }}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $log->description ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-500">Belum ada aktivitas tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
