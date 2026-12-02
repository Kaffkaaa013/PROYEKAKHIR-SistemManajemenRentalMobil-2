{{-- Modal Syarat & Ketentuan / Kebijakan Privasi: dibuka di halaman yang sama agar isian form tidak hilang. --}}
<div id="legalModal" class="fixed inset-0 z-[100] hidden" role="dialog" aria-modal="true" aria-labelledby="legalModalTitle">
    <div data-legal-close class="absolute inset-0 bg-ink-950/70 backdrop-blur-sm"></div>
    <div class="relative mx-auto my-6 sm:my-12 w-[calc(100%-2rem)] max-w-3xl max-h-[calc(100vh-3rem)] sm:max-h-[calc(100vh-6rem)] bg-ink-850 rounded-2xl border border-white/[0.08] shadow-2xl flex flex-col">
        <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-white/[0.07] shrink-0">
            <div class="flex gap-1 bg-ink-800 p-1 rounded-xl text-xs font-bold">
                <button type="button" data-legal-tab="terms" class="px-3.5 py-1.5 rounded-lg text-slate-400 hover:text-slate-200 transition-colors cursor-pointer">Syarat &amp; Ketentuan</button>
                <button type="button" data-legal-tab="privacy" class="px-3.5 py-1.5 rounded-lg text-slate-400 hover:text-slate-200 transition-colors cursor-pointer">Kebijakan Privasi</button>
            </div>
            <h2 id="legalModalTitle" class="sr-only">Syarat &amp; Ketentuan dan Kebijakan Privasi</h2>
            <button type="button" data-legal-close aria-label="Tutup" class="w-8 h-8 rounded-lg text-slate-500 hover:text-slate-200 hover:bg-white/5 text-lg leading-none cursor-pointer transition-colors">&times;</button>
        </div>
        <div class="overflow-y-auto px-6 py-5">
            <div data-legal-panel="terms">
                <h3 class="font-display text-xl font-semibold text-white mb-4">Syarat &amp; Ketentuan</h3>
                @include('legal._terms')
            </div>
            <div data-legal-panel="privacy" class="hidden">
                <h3 class="font-display text-xl font-semibold text-white mb-4">Kebijakan Privasi</h3>
                @include('legal._privacy')
            </div>
        </div>
        <div class="px-5 py-3 border-t border-white/[0.07] flex justify-end shrink-0">
            <button type="button" data-legal-close class="px-5 py-2 bg-white hover:bg-brand-300 text-ink-950 text-xs font-bold rounded-xl transition-colors cursor-pointer">Saya Mengerti</button>
        </div>
    </div>
</div>
<script>
    (function () {
        const modal = document.getElementById('legalModal');
        if (!modal) return;
        let lastFocus = null;

        function showTab(name) {
            modal.querySelectorAll('[data-legal-panel]').forEach(p => p.classList.toggle('hidden', p.dataset.legalPanel !== name));
            modal.querySelectorAll('[data-legal-tab]').forEach(t => {
                const on = t.dataset.legalTab === name;
                t.classList.toggle('bg-brand-500/15', on);
                t.classList.toggle('shadow-sm', on);
                t.classList.toggle('text-brand-300', on);
                t.classList.toggle('text-slate-400', !on);
            });
            modal.querySelector('.overflow-y-auto').scrollTop = 0;
        }
        function openModal(tab) {
            lastFocus = document.activeElement;
            showTab(tab || 'terms');
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            modal.querySelector('button[data-legal-close].px-5')?.focus();
        }
        function closeModal() {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            lastFocus?.focus?.();
        }

        // Tautan tetap punya href asli (fallback tanpa JS) tetapi tidak membuka halaman baru.
        document.querySelectorAll('[data-legal-open]').forEach(link => {
            link.addEventListener('click', e => { e.preventDefault(); openModal(link.dataset.legalOpen); });
        });
        modal.querySelectorAll('[data-legal-close]').forEach(el => el.addEventListener('click', closeModal));
        modal.querySelectorAll('[data-legal-tab]').forEach(t => t.addEventListener('click', () => showTab(t.dataset.legalTab)));
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal(); });
    })();
</script>
