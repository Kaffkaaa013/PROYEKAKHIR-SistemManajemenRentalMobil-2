@extends('layouts.dashboard')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard Admin')

@section('content')
    {{-- Header --}}
    <div class="mb-10 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-5">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Administrasi</p>
            <h1 class="mt-2 font-display text-3xl sm:text-4xl font-semibold text-white tracking-tight">Dashboard Admin</h1>
            <p class="mt-2 text-sm text-slate-400">Selamat datang kembali, <strong class="text-slate-200">{{ Auth::user()->name }}</strong>. Ringkasan operasional hari ini.</p>
        </div>
        <a href="{{ route('homepage') }}" class="inline-flex items-center gap-2 px-5 py-2.5 border border-white/15 text-slate-200 text-xs font-bold rounded-xl hover:border-white/30 hover:bg-white/5 transition-colors">
            <i data-lucide="globe" class="w-3.5 h-3.5"></i>
            <span>Lihat Website Utama</span>
        </a>
    </div>

    {{-- Laporan Mobil Bermasalah dari Petugas --}}
    @if ($openReportsCount > 0)
        <div class="mb-8 rounded-2xl border border-amber-400/20 bg-amber-400/5 p-5">
            <div class="flex items-center justify-between gap-3 mb-3">
                <h2 class="text-xs font-bold text-amber-200 uppercase tracking-[0.18em] flex items-center gap-2">
                    <i data-lucide="wrench" class="w-4 h-4"></i> {{ $openReportsCount }} Laporan Menunggu Tindak Lanjut
                </h2>
                <a href="{{ route('admin.car-reports.index') }}" class="text-xs font-bold text-amber-200 hover:text-amber-100">Lihat semua</a>
            </div>
            <div class="space-y-2">
                @foreach ($openReports as $r)
                    <a href="{{ route('admin.car-reports.index') }}" class="block rounded-xl border border-amber-400/15 bg-ink-850 px-4 py-2.5 text-xs text-slate-300 hover:border-amber-400/30 transition-colors">
                        <strong class="text-white">{{ $r->car->brand }} {{ $r->car->name }}</strong> <span class="font-mono text-slate-500">{{ $r->car->plate_number }}</span>
                        <span class="text-slate-500">· {{ \App\Models\CarReport::ISSUE_TYPES[$r->issue_type] ?? $r->issue_type }} · {{ $r->reporter->name ?? '-' }} · {{ $r->created_at->diffForHumans() }}</span>
                        <span class="block text-slate-400 mt-0.5">{{ \Illuminate\Support\Str::limit($r->description, 140) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Statistik Utama — strip dengan pembatas --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 border-y border-white/[0.07] divide-x divide-white/[0.07] mb-10">
        <div class="py-6 pr-5">
            <div class="flex items-center justify-between mb-2">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-slate-500">Total Unit</p>
                <span class="text-[9px] font-bold uppercase tracking-wider text-brand-300">{{ $availableCars }} tersedia</span>
            </div>
            <p class="font-display text-3xl font-semibold text-white">{{ $totalCars }}</p>
        </div>
        <div class="py-6 px-5">
            <div class="flex items-center justify-between mb-2">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-slate-500">Customer</p>
                <span class="text-[9px] font-bold uppercase tracking-wider text-emerald-300">Aktif</span>
            </div>
            <p class="font-display text-3xl font-semibold text-white">{{ $totalCustomers }}</p>
        </div>
        <div class="py-6 px-5">
            <div class="flex items-center justify-between mb-2">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-slate-500">Booking</p>
                @if ($pendingPayments > 0)
                    <span class="text-[9px] font-bold uppercase tracking-wider text-amber-300">{{ $pendingPayments }} menunggu</span>
                @endif
            </div>
            <p class="font-display text-3xl font-semibold text-white">{{ $totalBookings }}</p>
        </div>
        <div class="py-6 pl-5">
            <div class="flex items-center justify-between mb-2">
                <p class="text-[10px] font-bold uppercase tracking-[0.15em] text-slate-500">Pendapatan</p>
                <span class="text-[9px] font-bold uppercase tracking-wider text-emerald-300">Verified</span>
            </div>
            <p class="font-display text-2xl font-semibold text-white leading-8">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Status Booking Grid --}}
    <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 mb-8">
        <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Status Booking</h2>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            @foreach ([
                ['pending', 'Pending', 'text-amber-300 border-amber-400/20 bg-amber-400/5'],
                ['confirmed', 'Confirmed', 'text-brand-300 border-brand-400/20 bg-brand-400/5'],
                ['ongoing', 'Ongoing', 'text-indigo-300 border-indigo-400/20 bg-indigo-400/5'],
                ['completed', 'Completed', 'text-emerald-300 border-emerald-400/20 bg-emerald-400/5'],
                ['cancelled', 'Cancelled', 'text-rose-300 border-rose-400/20 bg-rose-400/5'],
            ] as [$key, $label, $cls])
                <div class="text-center p-3.5 rounded-xl border {{ $cls }}">
                    <p class="font-display text-2xl font-semibold">{{ $bookingsByStatus[$key] }}</p>
                    <p class="text-[10px] font-bold uppercase tracking-wider mt-1 opacity-80">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Booking Terbaru --}}
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 overflow-hidden">
            <div class="px-6 py-4 border-b border-white/[0.07] flex items-center justify-between">
                <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Booking Terbaru</h2>
                <span class="text-[10px] font-semibold text-slate-500 uppercase">5 Terakhir</span>
            </div>
            <div class="divide-y divide-white/[0.05]">
                @forelse ($recentBookings as $booking)
                    <div class="px-6 py-4 flex items-center gap-4 hover:bg-white/[0.02] transition-colors">
                        <div class="w-12 h-12 rounded-xl bg-ink-800 border border-white/[0.06] overflow-hidden shrink-0">
                            <img src="{{ $booking->car->image_url }}" alt="{{ $booking->car->name }}" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-display font-semibold text-white truncate">{{ $booking->car->name }}</p>
                            <p class="text-xs text-slate-500">{{ $booking->user->name }} · {{ $booking->start_date->format('d M Y') }}</p>
                        </div>
                        @php
                            $statusColors = [
                                'pending' => 'bg-amber-400/10 text-amber-300 border-amber-400/20',
                                'confirmed' => 'bg-brand-400/10 text-brand-300 border-brand-400/20',
                                'ongoing' => 'bg-indigo-400/10 text-indigo-300 border-indigo-400/20',
                                'completed' => 'bg-emerald-400/10 text-emerald-300 border-emerald-400/20',
                                'cancelled' => 'bg-rose-400/10 text-rose-300 border-rose-400/20',
                            ];
                            $isUnpaid = $booking->booking_status === 'pending' && !$booking->payment;
                            $badgeColor = $isUnpaid ? 'bg-white/5 text-slate-400 border-white/10' : ($statusColors[$booking->booking_status] ?? 'bg-white/5 text-slate-400 border-white/10');
                            $badgeLabel = $isUnpaid ? 'Belum Bayar' : $booking->booking_status;

                            $defaultTemplates = [
                                'Mobil diserahkan kepada penyewa dalam kondisi baik.',
                                'Mobil masih dalam masa sewa (ongoing).',
                            ];
                            $rawCondition = $booking->carReturn ? trim((string) $booking->carReturn->condition_description) : '';
                            $hasReturnRequest = $booking->booking_status === 'ongoing'
                                && $rawCondition !== ''
                                && !in_array($rawCondition, $defaultTemplates, true);
                        @endphp
                        <div class="flex items-center gap-1.5 shrink-0">
                            @if ($hasReturnRequest)
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-full bg-rose-400/10 text-rose-300 border border-rose-400/20">
                                    Permintaan
                                </span>
                            @endif
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded-full border {{ $badgeColor }}">
                                {{ $badgeLabel }}
                            </span>
                        </div>
                        @if (($booking->booking_status === 'pending' && $booking->payment) || $booking->booking_status === 'confirmed')
                            <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="shrink-0">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="booking_status" value="{{ $booking->booking_status === 'pending' ? 'confirmed' : 'ongoing' }}">
                                <button type="submit" class="rounded-lg bg-brand-600 hover:bg-brand-500 px-3 py-1.5 text-[10px] font-bold text-white transition-colors cursor-pointer">
                                    {{ $booking->booking_status === 'pending' ? 'Konfirmasi' : 'Mulai Rental' }}
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="px-6 py-10 text-center">
                        <i data-lucide="inbox" class="w-8 h-8 mx-auto text-slate-600 mb-2"></i>
                        <p class="text-sm text-slate-500">Belum ada booking</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Mobil Sedang Disewa --}}
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 overflow-hidden">
            <div class="px-6 py-4 border-b border-white/[0.07] flex items-center justify-between">
                <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Mobil Sedang Disewa</h2>
                <span class="text-[10px] font-bold uppercase tracking-wider text-brand-300 bg-brand-500/10 border border-brand-500/20 px-2 py-1 rounded-full">
                    {{ $ongoingRentals->count() }} aktif
                </span>
            </div>
            <div class="divide-y divide-white/[0.05]">
                @forelse ($ongoingRentals as $rental)
                    <div class="px-6 py-4 flex items-center gap-4 hover:bg-white/[0.02] transition-colors">
                        <div class="w-12 h-12 rounded-xl bg-ink-800 border border-white/[0.06] overflow-hidden shrink-0">
                            <img src="{{ $rental->car->image_url }}" alt="{{ $rental->car->name }}" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-display font-semibold text-white truncate">{{ $rental->car->name }}</p>
                            <p class="text-xs text-slate-500 font-mono">{{ $rental->car->plate_number }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-xs font-semibold text-slate-200">{{ $rental->user->name }}</p>
                            <p class="text-[10px] text-slate-500">s/d {{ $rental->end_date->format('d M Y') }}</p>
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-10 text-center">
                        <i data-lucide="car" class="w-8 h-8 mx-auto text-slate-600 mb-2"></i>
                        <p class="text-sm text-slate-500">Semua mobil tersedia di garasi</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
            <h2 class="text-xs font-bold uppercase tracking-[0.18em] text-white mb-4">Pendapatan (6 Bulan)</h2>
            <canvas id="revenueChart" height="110"></canvas>
        </div>
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6">
            <h2 class="text-xs font-bold uppercase tracking-[0.18em] text-white mb-4">Okupansi Armada</h2>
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
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: '#64748B' }, grid: { display: false } },
                    y: { ticks: { color: '#64748B' }, grid: { color: 'rgba(255,255,255,0.05)' } }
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
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { labels: { color: '#94A3B8' } } }
            }
        });
    </script>
@endsection
