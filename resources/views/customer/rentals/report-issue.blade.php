@extends('layouts.dashboard')

@section('title', 'Lapor Masalah Mobil')
@section('page-title', 'Lapor Masalah Mobil')

@section('content')
    <div class="mb-8">
        <a href="{{ route('customer.rentals.show', $booking) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-brand-300 transition-colors mb-3">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Detail Booking
        </a>
        <h1 class="font-display text-2xl font-semibold text-white tracking-tight">{{ $booking->car->brand }} {{ $booking->car->name }}</h1>
        <p class="mt-1 text-sm text-slate-400">Booking #{{ $booking->id }} · {{ $booking->start_date->format('d M Y') }} – {{ $booking->end_date->format('d M Y') }}</p>
    </div>

    @if ($existingReport)
        <div class="mb-6 rounded-xl border border-amber-400/20 bg-amber-400/[0.06] px-5 py-4 text-sm text-amber-200/90">
            Anda sudah memiliki laporan yang sedang diproses untuk mobil ini
            ({{ \App\Models\CarReport::ISSUE_TYPES[$existingReport->issue_type] ?? $existingReport->issue_type }},
            {{ $existingReport->created_at->format('d M Y H:i') }}).
            Admin akan menindaklanjuti dan mobil sementara tidak tampil untuk disewa.
        </div>
    @endif

    <div class="rounded-xl border border-white/[0.07] bg-ink-850 p-6 max-w-xl">
        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-rose-400/10 border border-rose-400/20 text-rose-200 text-xs">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul>
            </div>
        @endif

        <div class="mb-5 rounded-xl border border-white/[0.07] bg-ink-800/60 px-4 py-3 text-xs text-slate-400 leading-relaxed">
            Laporkan kerusakan atau kebutuhan servis pada unit yang Anda sewa. Setelah laporan dikirim,
            mobil otomatis <strong class="text-amber-300">berstatus Maintenance</strong> dan tidak tampil untuk customer lain
            sampai Admin menyelesaikan penanganannya.
        </div>

        <form action="{{ route('customer.rentals.report-issue.store', $booking) }}" method="POST" class="space-y-5">
            @csrf
            <div>
                <label for="issue_type" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Jenis Masalah *</label>
                <select name="issue_type" id="issue_type" required class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    <option value="">— Pilih jenis masalah —</option>
                    @foreach ($issueTypes as $key => $label)
                        <option value="{{ $key }}" {{ old('issue_type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="description" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Keterangan *</label>
                <textarea name="description" id="description" rows="5" maxlength="1000" required placeholder="Jelaskan masalahnya, kapan mulai terjadi, dan bagian mobil yang terdampak..."
                    class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 placeholder-slate-600 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none resize-none">{{ old('description') }}</textarea>
                <p class="mt-1 text-[11px] text-slate-500">Minimal 5 karakter, maksimal 1000 karakter.</p>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('customer.rentals.show', $booking) }}" class="px-5 py-2.5 border border-white/15 text-slate-300 hover:bg-white/5 text-xs font-bold rounded-xl transition-colors">Batal</a>
                <button type="submit" onclick="return confirm('Kirim laporan? Mobil akan langsung berstatus Maintenance.')"
                    class="px-6 py-2.5 bg-amber-500 hover:bg-amber-400 text-ink-950 text-xs font-bold rounded-xl transition-colors cursor-pointer">Kirim Laporan</button>
            </div>
        </form>
    </div>
@endsection
