<table class="w-full text-xs">
    <thead class="border-b border-white/[0.07] text-slate-500 uppercase tracking-[0.15em] text-[10px] font-bold">
        <tr>
            <th class="text-left px-3.5 py-3">ID</th>
            <th class="text-left px-3.5 py-3">Tgl Order</th>
            <th class="text-left px-3.5 py-3">Customer / Peminjam</th>
            <th class="text-left px-3.5 py-3">Mobil</th>
            <th class="text-left px-3.5 py-3">Periode Sewa</th>
            <th class="text-right px-3.5 py-3">Total Sewa</th>
            <th class="text-left px-3.5 py-3">Status</th>
            <th class="text-left px-3.5 py-3">Bayar</th>
            <th class="text-right px-3.5 py-3">Denda</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-white/[0.05]">
        @forelse ($bookings as $b)
            <tr class="transition-colors hover:bg-white/[0.02]">
                <td class="px-3.5 py-3 font-display font-semibold text-white">#{{ $b->id }}</td>
                <td class="px-3.5 py-3 text-slate-400">{{ $b->created_at->format('d M Y H:i') }}</td>
                <td class="px-3.5 py-3 text-slate-300">{{ $b->user->name ?? '-' }}@if ($b->borrower_name && $b->borrower_name !== ($b->user->name ?? null))<div class="text-slate-500">Peminjam: {{ $b->borrower_name }}</div>@endif</td>
                <td class="px-3.5 py-3 text-slate-300">{{ $b->car->brand ?? '' }} {{ $b->car->name ?? '' }}</td>
                <td class="px-3.5 py-3 text-slate-400">{{ $b->start_date->format('d M Y H:i') }}<br>{{ $b->end_date->format('d M Y H:i') }} <span class="text-slate-500">({{ $b->total_days }} hr{{ $b->with_driver ? ', sopir' : '' }})</span></td>
                <td class="px-3.5 py-3 text-right font-display font-semibold text-slate-200">Rp {{ number_format($b->total_price, 0, ',', '.') }}</td>
                <td class="px-3.5 py-3 uppercase text-slate-400">{{ $b->booking_status }}</td>
                <td class="px-3.5 py-3 uppercase text-slate-400">{{ $b->payment->payment_status ?? '-' }}</td>
                <td class="px-3.5 py-3 text-right">
                    @if ($b->carReturn && $b->carReturn->total_fine > 0)
                        <span class="text-rose-300">Rp {{ number_format($b->carReturn->total_fine, 0, ',', '.') }}</span>
                        <div class="text-[10px] uppercase {{ $b->carReturn->fine_status === 'paid' ? 'text-emerald-300' : 'text-rose-300' }}">{{ $b->carReturn->fine_status }}</div>
                    @else
                        <span class="text-slate-600">-</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="px-4 py-10 text-center text-slate-500">Tidak ada transaksi pada rentang ini.</td></tr>
        @endforelse
    </tbody>
</table>
