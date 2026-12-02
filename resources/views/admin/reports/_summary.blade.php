<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    @foreach ([
        ['Total Transaksi', number_format($summary['transactions'])],
        ['Selesai / Batal', $summary['completed'] . ' / ' . $summary['cancelled']],
        ['Pendapatan Sewa (verified)', 'Rp ' . number_format($summary['rental_revenue'], 0, ',', '.')],
        ['Pendapatan Denda (lunas)', 'Rp ' . number_format($summary['fine_revenue'], 0, ',', '.')],
    ] as [$label, $value])
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-4">
            <span class="block text-[10px] text-slate-500 uppercase font-bold tracking-wider">{{ $label }}</span>
            <span class="block mt-1.5 font-display text-lg font-semibold text-white">{{ $value }}</span>
        </div>
    @endforeach
    <div class="col-span-2 lg:col-span-4 rounded-2xl border border-brand-500/25 bg-brand-500/10 p-4 flex items-center justify-between">
        <span class="text-[10px] uppercase font-bold tracking-[0.15em] text-brand-200">Total Pendapatan (sewa + denda)</span>
        <span class="font-display text-2xl font-semibold text-white">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</span>
    </div>
</div>
<p class="mb-3 text-[11px] text-slate-500">Termasuk jasa sopir Rp {{ number_format($summary['driver_revenue'], 0, ',', '.') }} (sudah ada di dalam pendapatan sewa).</p>
