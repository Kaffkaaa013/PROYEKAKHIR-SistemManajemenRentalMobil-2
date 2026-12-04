{{-- Peringatan darurat: penyewa sebelumnya telat (overdue) sementara penyewa berikutnya sudah menunggu --}}
@if (isset($scheduleConflicts) && $scheduleConflicts->isNotEmpty())
    <div class="mb-6 rounded-xl border border-rose-500/40 bg-rose-500/[0.07]" id="schedule-conflicts">
        <div class="flex items-center gap-2 px-5 py-3.5 border-b border-rose-500/20">
            <i data-lucide="siren" class="w-4 h-4 text-rose-300 shrink-0"></i>
            <span class="text-sm font-bold text-rose-200">
                Peringatan Darurat — Konflik Jadwal (Estafet Terlambat): {{ $scheduleConflicts->count() }} unit
            </span>
        </div>
        <div class="divide-y divide-rose-500/10">
            @foreach ($scheduleConflicts as $conflict)
                @php
                    /** @var \App\Models\Booking $late */
                    $late = $conflict['overdue'];
                    $lateHours = max(1, (int) ceil($late->end_date->diffInMinutes(now(), true) / 60));
                @endphp
                <div class="px-5 py-4 text-xs">
                    <p class="text-rose-100">
                        <strong>{{ $late->car->brand }} {{ $late->car->name }}</strong>
                        <span class="font-mono text-rose-200/80">({{ $late->car->plate_number }})</span>
                        masih dibawa
                        <a href="{{ route('admin.rentals.show', $late) }}" class="underline font-semibold">#{{ $late->id }} {{ $late->borrower_name ?? $late->user->name }}</a>
                        — batas kembali {{ $late->end_date->format('d M Y H:i') }}, terlambat ±{{ $lateHours }} jam. Unit tetap terkunci.
                    </p>
                    <ul class="mt-2.5 space-y-2">
                        @foreach ($conflict['next'] as $next)
                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-black/20 px-3.5 py-2.5">
                                <span class="text-slate-200">
                                    Terdampak: <strong>#{{ $next->id }} {{ $next->borrower_name ?? $next->user->name }}</strong>
                                    <span class="uppercase text-[10px] text-amber-300">({{ $next->booking_status }})</span>
                                    — mulai {{ $next->start_date->format('d M Y H:i') }}
                                </span>
                                <a href="{{ route('admin.rentals.show', $next) }}#reassign-car"
                                   class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 font-bold text-white hover:bg-rose-500 transition-colors">
                                    Ganti Unit Pengganti
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
@endif
