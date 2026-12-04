<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan RentCar {{ $from }} s/d {{ $to }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; font-family: "Helvetica Neue", Arial, sans-serif; font-size: 12px; color: #0f172a; background: #fff; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .meta { color: #475569; margin: 0 0 16px; }
        .toolbar { display: flex; gap: 8px; margin-bottom: 16px; }
        .btn { display: inline-block; padding: 8px 14px; border-radius: 8px; border: 0; background: #2563eb; color: #fff; font-weight: 700; font-size: 12px; text-decoration: none; cursor: pointer; }
        .btn.secondary { background: #e2e8f0; color: #0f172a; }
        .hint { color: #64748b; font-size: 11px; margin: -8px 0 16px; }
        .summary { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 12px; }
        .card { border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px 12px; }
        .card .label { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: .06em; color: #64748b; font-weight: 700; }
        .card .value { display: block; margin-top: 4px; font-size: 15px; font-weight: 700; }
        .total { display: flex; justify-content: space-between; align-items: center; border: 2px solid #2563eb; background: #eff6ff; border-radius: 8px; padding: 10px 14px; margin-bottom: 8px; }
        .total .value { font-size: 18px; font-weight: 800; color: #1d4ed8; }
        .note { color: #64748b; font-size: 11px; margin: 0 0 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; letter-spacing: .05em; }
        td.num, th.num { text-align: right; white-space: nowrap; }
        .muted { color: #64748b; }
        .upper { text-transform: uppercase; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        @page { size: A4 landscape; margin: 12mm; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="no-print toolbar">
        <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
        <a class="btn secondary" href="{{ route('admin.reports.index', request()->query()) }}">Kembali</a>
    </div>
    <p class="no-print hint">Pada jendela cetak pilih printer <strong>"Save as PDF" / "Simpan sebagai PDF"</strong> untuk mengunduh laporan.</p>

    <h1>Laporan Transaksi &amp; Pendapatan RentCar</h1>
    <p class="meta">
        Periode order: {{ \Carbon\Carbon::parse($from)->format('d M Y') }} - {{ \Carbon\Carbon::parse($to)->format('d M Y') }}
        {{ $status ? '| Status: ' . $status : '' }} | Dicetak {{ now()->format('d M Y H:i') }}
    </p>

    <div class="summary">
        <div class="card"><span class="label">Total Transaksi</span><span class="value">{{ number_format($summary['transactions']) }}</span></div>
        <div class="card"><span class="label">Selesai / Batal</span><span class="value">{{ $summary['completed'] }} / {{ $summary['cancelled'] }}</span></div>
        <div class="card"><span class="label">Pendapatan Sewa (verified)</span><span class="value">Rp {{ number_format($summary['rental_revenue'], 0, ',', '.') }}</span></div>
        <div class="card"><span class="label">Pendapatan Denda (lunas)</span><span class="value">Rp {{ number_format($summary['fine_revenue'], 0, ',', '.') }}</span></div>
    </div>
    <div class="total">
        <span class="label" style="font-weight:700;text-transform:uppercase;font-size:11px;">Total Pendapatan (sewa + denda)</span>
        <span class="value">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</span>
    </div>
    <p class="note">
        Termasuk jasa sopir Rp {{ number_format($summary['driver_revenue'], 0, ',', '.') }} (sudah ada di dalam pendapatan sewa).
        Piutang denda belum lunas: Rp {{ number_format($summary['fine_receivable'], 0, ',', '.') }}.
    </p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Invoice</th>
                <th>Tgl Order</th>
                <th>Customer / Peminjam</th>
                <th>Mobil</th>
                <th>Periode Sewa</th>
                <th class="num">Total Sewa</th>
                <th>Status</th>
                <th>Bayar</th>
                <th class="num">Denda</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $b)
                <tr>
                    <td>#{{ $b->id }}</td>
                    <td>{{ $b->display_invoice_number }}</td>
                    <td>{{ $b->created_at->format('d M Y H:i') }}</td>
                    <td>
                        {{ $b->user->name ?? '-' }}
                        @if ($b->borrower_name && $b->borrower_name !== ($b->user->name ?? null))
                            <div class="muted">Peminjam: {{ $b->borrower_name }}</div>
                        @endif
                    </td>
                    <td>{{ $b->car->brand ?? '' }} {{ $b->car->name ?? '' }}</td>
                    <td>{{ $b->start_date->format('d M Y H:i') }}<br>{{ $b->end_date->format('d M Y H:i') }}
                        <span class="muted">({{ $b->total_days }} hr{{ $b->with_driver ? ', sopir' : '' }})</span></td>
                    <td class="num">Rp {{ number_format($b->total_price, 0, ',', '.') }}</td>
                    <td class="upper">{{ $b->booking_status }}</td>
                    <td class="upper">{{ $b->payment->payment_status ?? '-' }}</td>
                    <td class="num">
                        @if ($b->carReturn && $b->carReturn->total_fine > 0)
                            Rp {{ number_format($b->carReturn->total_fine, 0, ',', '.') }}
                            <div class="upper muted">{{ $b->carReturn->fine_status }}</div>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="muted" style="text-align:center;padding:24px;">Tidak ada transaksi pada rentang ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });</script>
</body>
</html>
