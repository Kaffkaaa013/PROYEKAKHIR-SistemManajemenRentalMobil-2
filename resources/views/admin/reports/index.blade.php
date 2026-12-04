@extends('layouts.dashboard')

@section('title', 'Laporan Transaksi')
@section('page-title', 'Laporan')

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Laporan Transaksi</h1>
            <p class="mt-1 text-sm text-slate-400">Filter berdasarkan tanggal order, lalu ekspor CSV atau cetak.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                id="btn-export-csv"
                href="{{ route('admin.reports.export', array_filter(['from' => $from, 'to' => $to, 'status' => $status])) }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-white/15 bg-white/[0.03] hover:bg-white/[0.08] text-slate-200 text-xs font-bold transition-colors"
            >
                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                <span>Ekspor CSV</span>
            </a>

            <a
                id="btn-print-report"
                href="{{ route('admin.reports.print', array_filter(['from' => $from, 'to' => $to, 'status' => $status])) }}"
                target="_blank"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold transition-colors"
            >
                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                <span>Cetak</span>
            </a>
        </div>
    </div>

    <form id="report-filter-form" method="GET" action="{{ route('admin.reports.index') }}" class="mb-5 rounded-xl border border-white/[0.07] bg-ink-850 p-4 flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dari</label>
            <input type="date" name="from" value="{{ $from }}" class="px-3 py-2 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
        </div>
        <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sampai</label>
            <input type="date" name="to" value="{{ $to }}" class="px-3 py-2 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
        </div>
        <div>
            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1">Status Booking</label>
            <select name="status" class="px-3 py-2 rounded-xl bg-ink-800 border border-white/10 text-xs text-slate-200 focus:border-brand-400 focus:outline-none">
                <option value="">Semua</option>
                @foreach (['pending', 'confirmed', 'ongoing', 'completed', 'cancelled'] as $st)
                    <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <button class="px-4 py-2 bg-brand-600 text-white text-xs font-bold rounded-xl hover:bg-brand-500 transition-colors cursor-pointer">Terapkan</button>
    </form>

    @include('admin.reports._summary', ['summary' => $summary])

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-4">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Deposit Dipegang (Liabilitas)</span>
            <span class="font-display text-xl font-semibold text-amber-300 mt-1 block">Rp {{ number_format($summary['deposit_held'] ?? 0, 0, ',', '.') }}</span>
        </div>
        <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-4">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider block">Piutang Denda (Unpaid / Waiting)</span>
            <span class="font-display text-xl font-semibold text-rose-300 mt-1 block">Rp {{ number_format($summary['fine_receivable'] ?? 0, 0, ',', '.') }}</span>
        </div>
    </div>

    <div class="rounded-xl border border-white/[0.07] bg-ink-850 overflow-x-auto">
        @include('admin.reports._table', ['bookings' => $bookings])
    </div>
    <div class="mt-4">{{ $bookings->links() }}</div>

    <script>
        (function () {
            const form = document.getElementById('report-filter-form');
            const exportBtn = document.getElementById('btn-export-csv');
            const printBtn = document.getElementById('btn-print-report');
            const exportBase = @json(route('admin.reports.export'));
            const printBase = @json(route('admin.reports.print'));

            function syncReportLinks() {
                if (!form) return;
                const params = new URLSearchParams();
                const from = form.querySelector('[name="from"]')?.value || '';
                const to = form.querySelector('[name="to"]')?.value || '';
                const status = form.querySelector('[name="status"]')?.value || '';

                if (from) params.set('from', from);
                if (to) params.set('to', to);
                if (status) params.set('status', status);

                const query = params.toString() ? '?' + params.toString() : '';
                if (exportBtn) exportBtn.href = exportBase + query;
                if (printBtn) printBtn.href = printBase + query;
            }

            if (form) {
                form.addEventListener('input', syncReportLinks);
                form.addEventListener('change', syncReportLinks);
            }
            if (exportBtn) exportBtn.addEventListener('click', syncReportLinks);
            if (printBtn) printBtn.addEventListener('click', syncReportLinks);
        })();
    </script>
@endsection