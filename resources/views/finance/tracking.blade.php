<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Linimasa Stepper Projek - Finance IzinYou</title>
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
        .bg-gold { background-color: #d4af37; }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-amber-600 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    <!-- Dark Sidebar -->
    @include('finance.partials.sidebar')

    <!-- Main Content Area -->
    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        
        <!-- Header -->
        <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0 sticky top-0 z-20">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-xl font-bold text-corporate">Monitoring Linimasa Pengerjaan Projek</h2>
                    <span class="bg-slate-100 text-slate-800 text-[11px] font-bold px-2.5 py-0.5 rounded-full">Sistem Otomatis</span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Pemantauan linimasa tahapan projek yang dikontrol secara otomatis oleh masing-masing divisi operasional.</p>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('finance.dashboard') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold flex items-center gap-1.5 transition-all">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    <span>Kembali ke Dasbor</span>
                </a>
            </div>
        </header>

        <!-- Flash Messages -->
        @include('finance.partials.alerts')

        <!-- Scrollable Content -->
        <div class="flex-1 p-8 pt-4 space-y-6">

            <div class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4 flex items-center gap-3 text-xs text-amber-900">
                <i data-lucide="info" class="w-5 h-5 text-amber-600 shrink-0"></i>
                <div>
                    <span class="font-bold">Informasi Kebijakan:</span>
                    <span class="text-amber-800">Tahapan dan perkembangan proyek dikontrol secara otomatis oleh sistem melalui divisi teknis terkait. Finance hanya memiliki akses pantau (read-only) untuk sinkronisasi penagihan dan administrasi.</span>
                </div>
            </div>

            <!-- Riwayat Update Linimasa Terkini (Read-Only) -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
                    <div class="flex items-center gap-2">
                        <i data-lucide="history" class="w-5 h-5 text-corporate"></i>
                        <h4 class="font-bold text-corporate text-sm">Riwayat Linimasa Pengerjaan Projek</h4>
                    </div>
                    <span class="text-xs text-slate-400 font-semibold">{{ count($projectTrackings) }} Log Tersimpan</span>
                </div>

                <div class="space-y-3">
                    @forelse($projectTrackings as $track)
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 flex items-start gap-3.5 hover:bg-slate-100/60 transition-colors">
                            <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold shrink-0 mt-0.5">
                                <i data-lucide="check" class="w-4 h-4"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <h5 class="font-bold text-corporate text-xs">{{ $track->stage_name }}</h5>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ date('d M Y, H:i', strtotime($track->date_recorded)) }}</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $track->description }}</p>
                                <p class="text-[10px] text-slate-400 mt-1.5 font-mono font-bold">
                                    {{ $track->order_number }} &bull; {{ $track->company_name ?? 'Klien Mitra' }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-10 text-center">Belum ada linimasa yang dicatat.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>

