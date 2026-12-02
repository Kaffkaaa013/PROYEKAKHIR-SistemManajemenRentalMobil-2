@extends('layouts.dashboard')

@section('title', 'Kategori Mobil')
@section('page-title', 'Kategori Mobil')

@section('content')
    <div class="mb-8">
        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-300">Armada</p>
        <h1 class="mt-2 font-display text-3xl font-semibold text-white tracking-tight">Kategori Mobil</h1>
        <p class="mt-2 text-sm text-slate-400">Tambah, edit, atau hapus kategori armada rental mobil.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form Tambah Kategori --}}
        <div class="rounded-2xl border border-white/[0.07] bg-ink-850 p-6 h-fit">
            <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em] mb-4">Tambah Kategori</h2>
            <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Nama Kategori *</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required placeholder="Contoh: Sedan"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border @error('name') border-rose-400/60 @else border-white/10 @enderror text-sm text-slate-200 focus:border-brand-400 focus:ring-2 focus:ring-brand-500/20 outline-none">
                    @error('name') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="description" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-1.5">Deskripsi</label>
                    <textarea name="description" id="description" rows="3" placeholder="Deskripsi singkat kategori..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-ink-800 border border-white/10 text-sm text-slate-200 placeholder-slate-600 resize-none focus:border-brand-400 focus:outline-none">{{ old('description') }}</textarea>
                </div>
                <button type="submit" class="w-full py-2.5 bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold rounded-xl transition-colors cursor-pointer">
                    Simpan Kategori
                </button>
            </form>
        </div>

        {{-- Daftar Kategori --}}
        <div class="lg:col-span-2 rounded-2xl border border-white/[0.07] bg-ink-850 overflow-hidden">
            <div class="px-6 py-4 border-b border-white/[0.07]">
                <h2 class="text-xs font-bold text-white uppercase tracking-[0.18em]">Daftar Kategori ({{ $categories->count() }})</h2>
            </div>
            <div class="divide-y divide-white/[0.05]">
                @forelse ($categories as $category)
                    <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-colors hover:bg-white/[0.02]">
                        <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                            @csrf
                            @method('PUT')
                            <div>
                                <input type="text" name="name" value="{{ $category->name }}" required
                                    class="w-full px-3 py-1.5 rounded-lg bg-ink-800 border border-white/10 text-sm font-display font-semibold text-white">
                                <span class="text-[11px] text-slate-500 mt-1 block">{{ $category->cars_count }} unit mobil</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" name="description" value="{{ $category->description }}" placeholder="Deskripsi..."
                                    class="w-full px-3 py-1.5 rounded-lg bg-ink-800 border border-white/10 text-xs text-slate-300 placeholder-slate-600">
                                <button type="submit" class="px-3 py-1.5 bg-brand-600/15 hover:bg-brand-600/25 text-brand-200 text-xs font-bold rounded-lg shrink-0 transition-colors cursor-pointer">
                                    Update
                                </button>
                            </div>
                        </form>

                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" onsubmit="return confirm('Hapus kategori {{ $category->name }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 border border-rose-400/30 text-rose-300 hover:bg-rose-500/10 text-xs font-bold rounded-lg transition-colors cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">Belum ada kategori mobil.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
