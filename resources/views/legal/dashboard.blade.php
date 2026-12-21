<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Legal &amp; Regulatory Specialist - IzinYou</title>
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
        .text-gold { color: #d4af37; }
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
                    <div class="flex items-center gap-2">
                        <h2 class="text-base sm:text-xl font-bold text-corporate truncate">Dashboard Legal Specialist</h2>
                        <span class="hidden sm:inline-block bg-sky-100 text-sky-800 text-[11px] font-bold px-2.5 py-0.5 rounded-full">Sistem IZINYOU</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 hidden sm:block">Ringkasan kajian kepatuhan dokumen teknis &amp; koordinasi instansi resmi.</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                @include('partials.notification-dropdown')
                <span class="text-xs text-slate-500 font-medium bg-slate-100 px-3 py-1.5 rounded-xl flex items-center gap-1.5">
                    <i data-lucide="shield-check" class="w-4 h-4 text-sky-600"></i>
                    <span class="hidden sm:inline">Auditor Bersertifikat</span>
                </span>
            </div>
        </header>

        @include('klien.partials.alerts')

        <div class="flex-1 p-4 sm:p-6 lg:p-8 pt-4 space-y-6">
            <!-- 1. Statistics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
                <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Menunggu Proses Legal</p>
                            <h3 class="text-2xl sm:text-3xl font-extrabold text-amber-600">{{ $stats['pendingDocs'] }}</h3>
                        </div>
                        <div class="w-9 h-9 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center shrink-0">
                            <i data-lucide="clock" class="w-5 h-5"></i>
                        </div>
                    </div>
                    <p class="text-xs text-amber-700 font-medium pt-1 border-t border-slate-50">Diteruskan dari Dokumen &amp; Officer</p>
                </div>

                <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Diproses ke Instansi</p>
                            <h3 class="text-2xl sm:text-3xl font-extrabold text-sky-600">{{ $stats['inProgressDocs'] ?? 0 }}</h3>
                        </div>
                        <div class="w-9 h-9 bg-sky-50 text-sky-600 rounded-xl flex items-center justify-center shrink-0">
                            <i data-lucide="landmark" class="w-5 h-5"></i>
                        </div>
                    </div>
                    <p class="text-xs text-sky-700 font-medium pt-1 border-t border-slate-50">Sedang dalam penelaahan instansi</p>
                </div>

                <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Disetujui Instansi</p>
                            <h3 class="text-2xl sm:text-3xl font-extrabold text-emerald-600">{{ $stats['approvedDocs'] }}</h3>
                        </div>
                        <div class="w-9 h-9 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center shrink-0">
                            <i data-lucide="check-circle" class="w-5 h-5"></i>
                        </div>
                    </div>
                    <p class="text-xs text-emerald-700 font-medium pt-1 border-t border-slate-50">Diserahkan ke Dokumen &amp; Officer</p>
                </div>

                <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm">
                    <div class="flex justify-between items-start mb-2">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Ditolak Instansi</p>
                            <h3 class="text-2xl sm:text-3xl font-extrabold text-rose-600">{{ $stats['rejectedDocs'] }}</h3>
                        </div>
                        <div class="w-9 h-9 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center shrink-0">
                            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                        </div>
                    </div>
                    <p class="text-xs text-rose-700 font-medium pt-1 border-t border-slate-50">Catatan diteruskan ke Dokumen</p>
                </div>
            </div>

            <!-- 2. Ringkasan Modul Terpisah -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <a href="{{ route('legal.documents') }}" class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm hover:border-sky-300 transition flex items-start justify-between gap-4 group">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2">
                            <i data-lucide="file-check-2" class="w-5 h-5 text-sky-600"></i>
                            <h3 class="text-sm font-bold text-corporate group-hover:text-sky-700">Kajian Berkas Klien</h3>
                        </div>
                        <p class="text-xs text-slate-500">Periksa berkas yang lolos validasi Dokumen &amp; Officer, catat hasil instansi, atau tolak pengajuan.</p>
                        <span class="inline-block text-[11px] font-bold text-sky-600 pt-1">Buka Antrean Berkas &rarr;</span>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-xs font-bold shrink-0">{{ $stats['pendingDocs'] }} Menunggu</span>
                </a>

                <a href="{{ route('legal.tracking') }}" class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm hover:border-sky-300 transition flex items-start justify-between gap-4 group">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2">
                            <i data-lucide="git-merge" class="w-5 h-5 text-indigo-600"></i>
                            <h3 class="text-sm font-bold text-corporate group-hover:text-indigo-700">Progres &amp; Hasil Proyek</h3>
                        </div>
                        <p class="text-xs text-slate-500">Perbarui tahapan pengerjaan proyek dan unggah hasil resmi instansi untuk diserahkan ke Dokumen.</p>
                        <span class="inline-block text-[11px] font-bold text-indigo-600 pt-1">Kelola Progres &rarr;</span>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-bold shrink-0">{{ $activeOrdersCount }} Aktif</span>
                </a>

                <a href="{{ route('legal.checksheet') }}" class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm hover:border-sky-300 transition flex items-start justify-between gap-4 group">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2">
                            <i data-lucide="clipboard-check" class="w-5 h-5 text-teal-600"></i>
                            <h3 class="text-sm font-bold text-corporate group-hover:text-teal-700">Checksheet Regulasi</h3>
                        </div>
                        <p class="text-xs text-slate-500">Audit kesesuaian dokumen terhadap SOP Kemenkes, BPOM, Halal BPJPH, dan CDOB.</p>
                        <span class="inline-block text-[11px] font-bold text-teal-600 pt-1">Buka Checksheet &rarr;</span>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 border border-teal-200 text-xs font-bold shrink-0">SOP 2026</span>
                </a>

                <a href="{{ route('legal.bak') }}" class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm hover:border-sky-300 transition flex items-start justify-between gap-4 group">
                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2">
                            <i data-lucide="scroll-text" class="w-5 h-5 text-slate-700"></i>
                            <h3 class="text-sm font-bold text-corporate group-hover:text-sky-700">Berita Acara Kajian (BAK)</h3>
                        </div>
                        <p class="text-xs text-slate-500">Akses dan cetak dokumen Berita Acara Kajian (BAK) resmi untuk setiap berkas teknis.</p>
                        <span class="inline-block text-[11px] font-bold text-slate-700 pt-1">Lihat Daftar BAK &rarr;</span>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold shrink-0">{{ $stats['totalDocs'] }} Berkas</span>
                </a>
            </div>

            <!-- 3. Ringkasan 5 Berkas Terbaru -->
            <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-corporate flex items-center gap-2">
                        <i data-lucide="history" class="w-4 h-4 text-sky-600"></i>
                        <span>Berkas Terbaru Masuk ke Legal</span>
                    </h3>
                    <a href="{{ route('legal.documents') }}" class="text-xs font-bold text-sky-600 hover:underline">Lihat Semua &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-2 px-3">Berkas</th>
                                <th class="py-2 px-3">Perusahaan</th>
                                <th class="py-2 px-3">No. Order</th>
                                <th class="py-2 px-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($recentDocuments as $doc)
                                <tr>
                                    <td class="py-2.5 px-3 font-bold text-corporate">{{ $doc->document_name ?? $doc->req_document_name ?? basename($doc->file_path) }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ $doc->company_name ?? '-' }}</td>
                                    <td class="py-2.5 px-3 font-mono text-slate-600">{{ $doc->order_number ?? '-' }}</td>
                                    <td class="py-2.5 px-3">
                                        @php $m = $doc->statusMeta(); @endphp
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $m['badge'] }}">{{ $m['label'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-slate-400">Belum ada berkas yang diteruskan ke Legal.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>
