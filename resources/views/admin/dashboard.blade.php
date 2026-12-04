@extends('layouts.dashboard')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-semibold text-white tracking-tight">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-400">Ringkasan operasional · {{ now()->translatedFormat('d F Y') }}</p>
        </div>
        <a href="{{ route('homepage') }}" class="inline-flex w-fit items-center gap-1.5 text-sm font-medium text-slate-400 hover:text-white transition-colors">
            Lihat website <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
        </a>
    </div>

    @include('partials.schedule-conflicts')

    {{-- Laporan mobil bermasalah --}}
    @if ($openReportsCount > 0)
        <div class="mb-6 rounded-xl border border-amber-400/20 bg-amber-400/[0.04]">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-amber-400/10">
                <span class="flex items-center gap-2 text-sm font-semibold text-amber-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                    {{ $openReportsCount }} laporan mobil menunggu tindak lanjut
                </span>
                <a href="{{ route('admin.car-reports.index') }}" class="text-xs font-medium text-amber-300/80 hover:text-amber-200 transition-colors">Kelola</a>
            </div>
            <div class="divide-y divide-amber-400/[0.07]">
                @foreach ($openReports as $r)
                    <a href="{{ route('admin.car-reports.index') }}" class="block px-5 py-3 text-sm hover:bg-white/[0.02] transition-colors">
                        <span class="flex items-center gap-2">
                            <span class="font-medium text-white">{{ $r->car->brand }} {{ $r->car->name }}</span>
                            <span class="font-mono text-xs text-slate-500">{{ $r->car->plate_number }}</span>
                            <span class="hidden sm:inline text-xs text-slate-500 truncate flex-1">{{ \App\Models\CarReport::ISSUE_TYPES[$r->issue_type] ?? $r->issue_type }} · {{ $r->reporter->name ?? '-' }} · {{ $r->created_at->diffForHumans() }}</span>
                            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-600 shrink-0"></i>
                        </span>
                        <span class="block mt-0.5 text-xs text-slate-400 truncate">{{ \Illuminate\Support\Str::limit($r->description, 140) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Statistik --}}
    <div class="mb-8 grid grid-cols-2 lg:grid-cols-4 rounded-xl border border-white/[0.06] bg-ink-850 divide-x divide-white/[0.06]">
        <div class="px-5 py-4">
            <p class="text-xs text-slate-500">Total unit</p>
            <p class="mt-1 font-display text-2xl font-semibold text-white tabular-nums">{{ $totalCars }}</p>
            <p class="mt-0.5 text-[11px] text-slate-600">{{ $availableCars }} tersedia</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-xs text-slate-500">Customer</p>
            <p class="mt-1 font-display text-2xl font-semibold text-white tabular-nums">{{ $totalCustomers }}</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-xs text-slate-500">Total booking</p>
            <p class="mt-1 font-display text-2xl font-semibold text-white tabular-nums">{{ $totalBookings }}</p>
            @if ($pendingPayments > 0)
                <p class="mt-0.5 text-[11px] text-amber-300/90">{{ $pendingPayments }} pembayaran menunggu</p>
            @endif
        </div>
        <div class="px-5 py-4">
            <p class="text-xs text-slate-500">Pendapatan terverifikasi</p>
            <p class="mt-1 font-display text-xl font-semibold text-white tabular-nums truncate">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Booking terbaru + armada aktif --}}
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 mb-6">
        <div class="lg:col-span-3 rounded-xl border border-white/[0.06] bg-ink-850 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-white/[0.06]">
                <h2 class="text-sm font-semibold text-white">Booking terbaru</h2>
                <a href="{{ route('admin.rentals.index') }}" class="text-xs font-medium text-slate-500 hover:text-slate-300 transition-colors">Semua booking</a>
            </div>
            <div class="divide-y divide-white/[0.04]">
                @forelse ($recentBookings as $booking)
                    @php
                        $statusDot = [
                            'pending' => 'bg-amber-400',
                            'confirmed' => 'bg-brand-400',
                            'ongoing' => 'bg-indigo-400',
                            'completed' => 'bg-emerald-400',
                            'cancelled' => 'bg-rose-400',
                        ][$booking->booking_status] ?? 'bg-slate-500';

                        $defaultTemplates = [
                            'Mobil diserahkan kepada penyewa dalam kondisi baik.',
                            'Mobil masih dalam masa sewa (ongoing).',
                        ];
                        $rawCondition = $booking->carReturn ? trim((string) $booking->carReturn->condition_description) : '';
                        $hasReturnRequest = $booking->booking_status === 'ongoing'
                            && $rawCondition !== ''
                            && !in_array($rawCondition, $defaultTemplates, true);
                    @endphp
                    <div class="flex items-center gap-4 px-5 py-3.5 hover:bg-white/[0.02] transition-colors">
                        <span class="h-2 w-2 rounded-full {{ $statusDot }} shrink-0"></span>
                        <div class="w-11 h-11 rounded-lg bg-ink-800 border border-white/[0.06] overflow-hidden shrink-0">
                            <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-white truncate">{{ $booking->car->name }} <span class="text-slate-600 font-normal">· {{ $booking->user->name }}</span></p>
                            <p class="text-xs text-slate-500">{{ $booking->start_date->format('d M') }} – {{ $booking->end_date->format('d M Y') }} · Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                        </div>
                        @if ($hasReturnRequest)
                            <span class="hidden sm:inline-flex text-[11px] font-medium text-rose-300">permintaan kembali</span>
                        @endif
                        @if (($booking->booking_status === 'pending' && $booking->payment) || $booking->booking_status === 'confirmed')
                            <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="shrink-0">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="booking_status" value="{{ $booking->booking_status === 'pending' ? 'confirmed' : 'ongoing' }}">
                                <button type="submit" class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-ink-950 hover:bg-brand-300 transition-colors cursor-pointer">
                                    {{ $booking->booking_status === 'pending' ? 'Konfirmasi' : 'Mulai' }}
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-10 text-center text-sm text-slate-500">Belum ada booking.</div>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-2 rounded-xl border border-white/[0.06] bg-ink-850 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-white/[0.06]">
                <h2 class="text-sm font-semibold text-white">Sedang disewa</h2>
                <span class="text-xs text-slate-500 tabular-nums">{{ $ongoingRentals->count() }} unit</span>
            </div>
            <div class="divide-y divide-white/[0.04]">
                @forelse ($ongoingRentals as $rental)
                    <a href="{{ route('admin.rentals.show', $rental) }}" class="flex items-center gap-3.5 px-5 py-3 hover:bg-white/[0.02] transition-colors">
                        <div class="w-10 h-10 rounded-lg bg-ink-800 border border-white/[0.06] overflow-hidden shrink-0">
                            <img src="{{ $rental->car->image_url }}" alt="{{ $rental->car->name }}" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-white truncate">{{ $rental->car->name }}</p>
                            <p class="text-xs text-slate-500 font-mono">{{ $rental->car->plate_number }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-xs text-slate-300">{{ $rental->user->name }}</p>
                            <p class="text-[11px] {{ $rental->end_date->isPast() ? 'text-rose-300 font-medium' : 'text-slate-500' }}">s/d {{ $rental->end_date->format('d M') }}</p>
                        </div>
                    </a>
                @empty
                    <div class="px-5 py-10 text-center text-sm text-slate-500">Semua unit tersedia.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Grafik --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 rounded-xl border border-white/[0.06] bg-ink-850 p-5">
            <h2 class="text-sm font-semibold text-white mb-4">Pendapatan 6 bulan terakhir</h2>
            <canvas id="revenueChart" height="110"></canvas>
        </div>
        <div class="rounded-xl border border-white/[0.06] bg-ink-850 p-5">
            <h2 class="text-sm font-semibold text-white mb-4">Okupansi armada</h2>
            <canvas id="fleetChart" height="180"></canvas>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: @json($chartLabels ?? []),
                datasets: [{
                    label: 'Pendapatan (Rp)',
                    data: @json($chartRevenue ?? []),
                    backgroundColor: '#0EA5E9',
                    borderRadius: 4,
                    maxBarThickness: 36,
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: '#64748B', font: { size: 11 } }, grid: { display: false } },
                    y: { ticks: { color: '#64748B', font: { size: 11 } }, grid: { color: 'rgba(255,255,255,0.05)' } }
                }
            }
        });

        new Chart(document.getElementById('fleetChart'), {
            type: 'doughnut',
            data: {
                labels: ['Tersedia', 'Disewa', 'Perawatan'],
                datasets: [{
                    data: [
                        {{ $fleetOccupancy['available'] ?? 0 }},
                        {{ $fleetOccupancy['rented'] ?? 0 }},
                        {{ $fleetOccupancy['maintenance'] ?? 0 }}
                    ],
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                cutout: '68%',
                plugins: { legend: { position: 'bottom', labels: { color: '#94A3B8', boxWidth: 8, font: { size: 11 } } } }
            }
        });
    </script>
@endsection
