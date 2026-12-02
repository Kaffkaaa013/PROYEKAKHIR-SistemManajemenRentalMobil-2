{{--
    Dark Theme Remap Layer
    ======================
    Mengonversi utility class tema terang (warisan desain lama) menjadi
    padanan dark premium secara global. Hanya class exact-match yang
dipetakan; class opacity-varian (mis. bg-white/5) tidak terpengaruh.
--}}

/* ---------- Backgrounds: netral ---------- */
/* bg-white dikecualikan untuk elemen bernada text-ink-950 (tombol primer putih) */
.bg-white:not(.text-ink-950) { background-color: #101623 !important; }
.bg-slate-50 { background-color: #151C2E !important; }
.bg-slate-100 { background-color: #1E2740 !important; }
.bg-slate-200 { background-color: #2A3554 !important; }
.bg-gray-100 { background-color: rgba(255, 255, 255, 0.06) !important; }
.bg-gray-200 { background-color: #1E2740 !important; }

/* Varian opacity slate-50 (mis. bg-slate-50/50, /70) */
.bg-slate-50\/50, .bg-slate-50\/60, .bg-slate-50\/70, .bg-slate-50\/80 { background-color: rgba(21, 28, 46, 0.6) !important; }

/* ---------- Backgrounds: pastel berwarna -> tint gelap translusen ---------- */
.bg-blue-50, .bg-blue-100, .bg-blue-50\/60, .bg-blue-50\/70, .bg-blue-50\/80 { background-color: rgb(14 165 233 / 0.10) !important; }
.bg-sky-50, .bg-sky-100 { background-color: rgb(56 189 248 / 0.10) !important; }
.bg-cyan-50, .bg-cyan-100 { background-color: rgb(34 211 238 / 0.10) !important; }
.bg-indigo-50, .bg-indigo-100 { background-color: rgb(129 140 248 / 0.10) !important; }
.bg-violet-50, .bg-violet-100 { background-color: rgb(167 139 250 / 0.10) !important; }
.bg-purple-50, .bg-purple-100 { background-color: rgb(168 85 247 / 0.10) !important; }
.bg-fuchsia-50, .bg-fuchsia-100 { background-color: rgb(232 121 249 / 0.10) !important; }
.bg-pink-50, .bg-pink-100 { background-color: rgb(244 114 182 / 0.10) !important; }
.bg-rose-50, .bg-rose-100 { background-color: rgb(244 63 94 / 0.10) !important; }
.bg-red-50, .bg-red-100 { background-color: rgb(239 68 68 / 0.10) !important; }
.bg-orange-50, .bg-orange-100 { background-color: rgb(249 115 22 / 0.10) !important; }
.bg-amber-50, .bg-amber-100 { background-color: rgb(245 158 11 / 0.10) !important; }
.bg-yellow-50, .bg-yellow-100 { background-color: rgb(234 179 8 / 0.10) !important; }
.bg-lime-50, .bg-lime-100 { background-color: rgb(132 204 22 / 0.10) !important; }
.bg-green-50, .bg-green-100 { background-color: rgb(34 197 94 / 0.10) !important; }
.bg-emerald-50, .bg-emerald-100 { background-color: rgb(16 185 129 / 0.10) !important; }
.bg-teal-50, .bg-teal-100 { background-color: rgb(20 184 166 / 0.10) !important; }

/* ---------- Text: netral ---------- */
.text-slate-900, .text-slate-800 { color: #F1F5F9 !important; }
.text-slate-700 { color: #E2E8F0 !important; }
.text-slate-600 { color: #CBD5E1 !important; }
.text-slate-500 { color: #94A3B8 !important; }
.text-gray-900, .text-gray-800 { color: #F1F5F9 !important; }
.text-gray-700 { color: #E2E8F0 !important; }
.text-gray-600 { color: #CBD5E1 !important; }
.text-gray-500 { color: #94A3B8 !important; }
.text-\[\#0f2557\] { color: #FFFFFF !important; }

/* ---------- Text: berwarna gelap -> varian terang ---------- */
.text-blue-900, .text-blue-800, .text-blue-700, .text-blue-600 { color: #7DD3FC !important; }
.text-blue-500 { color: #38BDF8 !important; }
.text-sky-800, .text-sky-700, .text-sky-600 { color: #7DD3FC !important; }
.text-cyan-800, .text-cyan-700, .text-cyan-600 { color: #67E8F9 !important; }
.text-indigo-900, .text-indigo-800, .text-indigo-700, .text-indigo-600 { color: #A5B4FC !important; }
.text-violet-800, .text-violet-700, .text-violet-600 { color: #C4B5FD !important; }
.text-purple-800, .text-purple-700, .text-purple-600 { color: #D8B4FE !important; }
.text-fuchsia-700, .text-fuchsia-600 { color: #F0ABFC !important; }
.text-pink-700, .text-pink-600 { color: #F9A8D4 !important; }
.text-rose-900, .text-rose-800, .text-rose-700, .text-rose-600 { color: #FDA4AF !important; }
.text-red-800, .text-red-700, .text-red-600 { color: #FCA5A5 !important; }
.text-orange-800, .text-orange-700, .text-orange-600 { color: #FDBA74 !important; }
.text-amber-900, .text-amber-800, .text-amber-700, .text-amber-600 { color: #FCD34D !important; }
.text-yellow-800, .text-yellow-700, .text-yellow-600 { color: #FDE68A !important; }
.text-lime-800, .text-lime-700, .text-lime-600 { color: #BEF264 !important; }
.text-green-800, .text-green-700, .text-green-600 { color: #86EFAC !important; }
.text-emerald-900, .text-emerald-800, .text-emerald-700, .text-emerald-600 { color: #6EE7B7 !important; }
.text-teal-800, .text-teal-700, .text-teal-600 { color: #5EEAD4 !important; }

/* ---------- Borders ---------- */
.border-slate-100, .border-slate-200, .border-slate-300, .border-slate-400, .border-slate-500 { border-color: rgba(255, 255, 255, 0.08) !important; }
.border-gray-100, .border-gray-200, .border-gray-300, .border-gray-400, .border-gray-500 { border-color: rgba(255, 255, 255, 0.08) !important; }
.border-blue-100, .border-blue-200, .border-blue-300 { border-color: rgba(125, 211, 252, 0.25) !important; }
.border-sky-100, .border-sky-200, .border-sky-300 { border-color: rgba(125, 211, 252, 0.25) !important; }
.border-cyan-100, .border-cyan-200, .border-cyan-300 { border-color: rgba(103, 232, 249, 0.25) !important; }
.border-indigo-100, .border-indigo-200, .border-indigo-300 { border-color: rgba(165, 180, 252, 0.25) !important; }
.border-violet-100, .border-violet-200, .border-violet-300 { border-color: rgba(196, 181, 253, 0.25) !important; }
.border-purple-100, .border-purple-200, .border-purple-300 { border-color: rgba(216, 180, 254, 0.25) !important; }
.border-emerald-100, .border-emerald-200, .border-emerald-300 { border-color: rgba(110, 231, 183, 0.25) !important; }
.border-green-100, .border-green-200, .border-green-300 { border-color: rgba(134, 239, 172, 0.25) !important; }
.border-teal-100, .border-teal-200, .border-teal-300 { border-color: rgba(94, 234, 212, 0.25) !important; }
.border-rose-100, .border-rose-200, .border-rose-300 { border-color: rgba(253, 164, 175, 0.25) !important; }
.border-red-100, .border-red-200, .border-red-300 { border-color: rgba(252, 165, 165, 0.25) !important; }
.border-amber-100, .border-amber-200, .border-amber-300 { border-color: rgba(252, 211, 77, 0.25) !important; }
.border-yellow-100, .border-yellow-200, .border-yellow-300 { border-color: rgba(253, 224, 71, 0.25) !important; }
.border-orange-100, .border-orange-200, .border-orange-300 { border-color: rgba(253, 186, 116, 0.25) !important; }

/* ---------- Divide ---------- */
.divide-slate-100 > :not([hidden]) ~ :not([hidden]),
.divide-slate-200 > :not([hidden]) ~ :not([hidden]),
.divide-gray-100 > :not([hidden]) ~ :not([hidden]),
.divide-gray-200 > :not([hidden]) ~ :not([hidden]) { border-color: rgba(255, 255, 255, 0.06) !important; }

/* ---------- Form fields: dasar gelap konsisten ---------- */
/* Background & warna teks saja — border dibiarkan agar state error (rose) tetap terlihat. */
input:is([type="text"], [type="email"], [type="password"], [type="tel"], [type="number"], [type="date"], [type="datetime-local"], [type="url"], [type="search"]),
textarea,
select {
    background-color: #151C2E;
    color: #E2E8F0;
}

/* Input transparan (search bar terpadu, filter inline) tetap transparan */
input.bg-transparent:is([type="text"], [type="email"], [type="password"], [type="tel"], [type="number"], [type="date"], [type="datetime-local"], [type="url"], [type="search"]),
select.bg-transparent,
textarea.bg-transparent {
    background-color: transparent;
}

/* ---------- Tombol primer warisan -> palet brand sky ---------- */
.bg-blue-500 { background-color: #0EA5E9 !important; }
.bg-blue-600 { background-color: #0284C7 !important; }
.bg-blue-700 { background-color: #0369A1 !important; }
.hover\:bg-blue-600:hover { background-color: #38BDF8 !important; }
.hover\:bg-blue-700:hover { background-color: #0EA5E9 !important; }
.hover\:bg-blue-800:hover { background-color: #0284C7 !important; }

/* ---------- Hover states umum ---------- */
.hover\:bg-slate-50:hover { background-color: rgba(255, 255, 255, 0.04) !important; }
.hover\:bg-slate-100:hover { background-color: rgba(255, 255, 255, 0.08) !important; }
.hover\:bg-gray-50:hover, .hover\:bg-gray-100:hover { background-color: rgba(255, 255, 255, 0.05) !important; }
.hover\:text-gray-500:hover, .hover\:text-gray-700:hover { color: #E2E8F0 !important; }
.hover\:bg-blue-50:hover, .hover\:bg-blue-100:hover { background-color: rgb(14 165 233 / 0.15) !important; }
.hover\:text-blue-600:hover, .hover\:text-blue-700:hover { color: #7DD3FC !important; }
.hover\:text-slate-900:hover, .hover\:text-slate-800:hover { color: #FFFFFF !important; }
.hover\:text-slate-700:hover, .hover\:text-slate-600:hover { color: #E2E8F0 !important; }
.hover\:border-blue-300:hover, .hover\:border-blue-400:hover { border-color: rgba(125, 211, 252, 0.4) !important; }

/* Catatan: gradient terang warisan ditangani manual per halaman bila ditemukan. */
