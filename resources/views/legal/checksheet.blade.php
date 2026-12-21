<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checksheet Regulasi - Legal Specialist IzinYou</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon-192.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .text-corporate { color: #0f172a; }
        .bg-corporate { background-color: #0f172a; }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-sky-600 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    @include('legal.partials.sidebar')

    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        <header class="min-h-16 lg:h-20 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between px-4 sm:px-8 py-3 lg:py-0 shrink-0 sticky top-0 z-20 gap-3">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleLegalSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h2 class="text-base sm:text-xl font-bold text-corporate">Checksheet Kepatuhan Regulasi</h2>
                    <p class="text-xs text-slate-500 mt-0.5 hidden sm:block">Audit kesesuaian dokumen terhadap standar SOP Kemenkes, BPOM, Halal BPJPH, dan CDOB.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @include('partials.notification-dropdown')
                <a href="{{ route('legal.dashboard') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Dashboard</span>
                </a>
            </div>
        </header>

        @include('klien.partials.alerts')

        <div class="flex-1 p-4 sm:p-6 lg:p-8 pt-4">
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Standard 1: Kemenkes -->
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center font-bold text-xs">KM</span>
                                <h4 class="font-bold text-corporate text-sm">SOP Kemenkes (Permenkes 62/2017)</h4>
                            </div>
                            <span class="text-xs font-bold text-sky-600 bg-sky-50 px-2 py-0.5 rounded-full border border-sky-100">Alkes &amp; PKRT</span>
                        </div>
                        <div class="space-y-2 text-xs text-slate-700 pt-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-sky-600 rounded">
                                <span>Izin Distribusi / Sertifikat CPAKB / CPPKRT masih berlaku</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-sky-600 rounded">
                                <span>Uji Laboratorium &amp; Certificate of Analysis (CoA) terakreditasi</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-sky-600 rounded">
                                <span>Penandaan &amp; Brosur Informasi Penggunaan Bahasa Indonesia</span>
                            </label>
                        </div>
                    </div>

                    <!-- Standard 2: BPOM -->
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs">BP</span>
                                <h4 class="font-bold text-corporate text-sm">Standar BPOM (Notifikasi &amp; CPKB)</h4>
                            </div>
                            <span class="text-xs font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-100">BPOM RI</span>
                        </div>
                        <div class="space-y-2 text-xs text-slate-700 pt-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-blue-600 rounded">
                                <span>Surat Perjanjian Kerjasama Maklon (Toll Manufacturing) legalisir</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-blue-600 rounded">
                                <span>Formula Komposisi INCI &amp; Batas Bahan Berbahaya Sesuai Perka</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-blue-600 rounded">
                                <span>Uji Stabilitas &amp; Uji Mikrobiologi Lolos Ambang Batas</span>
                            </label>
                        </div>
                    </div>

                    <!-- Standard 3: BPJPH -->
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-teal-100 text-teal-700 flex items-center justify-center font-bold text-xs">HL</span>
                                <h4 class="font-bold text-corporate text-sm">Sertifikasi Halal BPJPH (SJPH)</h4>
                            </div>
                            <span class="text-xs font-bold text-teal-600 bg-teal-50 px-2 py-0.5 rounded-full border border-teal-100">Kemenag</span>
                        </div>
                        <div class="space-y-2 text-xs text-slate-700 pt-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-teal-600 rounded">
                                <span>Dokumen Sistem Jaminan Produk Halal (Manual SJPH) lengkap</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-teal-600 rounded">
                                <span>Penetapan &amp; Pelatihan Tim Penyelia Halal Internal Ber-SK</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-teal-600 rounded">
                                <span>Pohon Bahan &amp; Bebas Dari Unsur Najis / Fasilitas Terpisah</span>
                            </label>
                        </div>
                    </div>

                    <!-- Standard 4: CDOB -->
                    <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/60 space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs">CD</span>
                                <h4 class="font-bold text-corporate text-sm">Sertifikat CDOB Distribusi Farmasi</h4>
                            </div>
                            <span class="text-xs font-bold text-purple-600 bg-purple-50 px-2 py-0.5 rounded-full border border-purple-100">PBF / Farmasi</span>
                        </div>
                        <div class="space-y-2 text-xs text-slate-700 pt-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-purple-600 rounded">
                                <span>Manajemen Mutu Gudang &amp; Monitoring Suhu (Cold Chain)</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-purple-600 rounded">
                                <span>Kualifikasi Penanggung Jawab Apoteker (STRA &amp; SIPA Aktif)</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" checked class="w-4 h-4 text-purple-600 rounded">
                                <span>SOP Penanganan Recall Produk &amp; Keluhan Distribusi</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>
