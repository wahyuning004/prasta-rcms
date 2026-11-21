<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard &bull; Direktur Eksekutif - IZINYOU</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon-192.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .text-corporate { color: #0f172a; }
        .bg-corporate { background-color: #0f172a; }
        .text-gold { color: #d4af37; }
        .bg-gold { background-color: #d4af37; }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        html { scroll-behavior: smooth; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-sky-500 selection:text-white flex h-screen overflow-hidden">

    <!-- Sidebar -->
    @include('admin.partials.sidebar')

    <!-- Main Content -->
    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50/50">
        <!-- Top Header -->
        <header class="min-h-16 lg:h-20 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between px-4 sm:px-8 py-3 lg:py-0 shrink-0 relative z-10 gap-3">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleAdminSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h2 class="text-base sm:text-xl font-bold text-corporate truncate">Dashboard Ringkasan Eksekutif</h2>
                    <p class="text-xs text-slate-500 hidden sm:block">Selamat datang kembali, <strong>{{ $user->name ?? 'Administrator' }}</strong> &bull; Pantau kinerja sistem IZINYOU secara real-time.</p>
                </div>
            </div>
            
            <div class="flex items-center gap-2 sm:gap-4">
                <!-- Tombol Ekspor Laporan PDF & Excel -->
                <div class="relative group">
                    <button type="button" class="flex items-center gap-2 px-3.5 py-2 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold shadow-sm transition-all">
                        <i data-lucide="download" class="w-4 h-4"></i>
                        <span>Ekspor Laporan</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                    </button>
                    <div class="absolute right-0 mt-1 w-64 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 hidden group-hover:block z-50">
                        <p class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Laporan Utama Proyek</p>
                        <a href="{{ route('admin.reports.projects.pdf') }}" target="_blank" class="flex items-center gap-2.5 px-3 py-2 text-xs text-slate-700 hover:bg-rose-50 hover:text-rose-600 font-medium">
                            <i data-lucide="file-text" class="w-4 h-4 text-rose-500"></i> Rekap Proyek &amp; Transaksi (PDF)
                        </a>
                        <a href="{{ route('admin.reports.projects.excel') }}" class="flex items-center gap-2.5 px-3 py-2 text-xs text-slate-700 hover:bg-sky-50 hover:text-sky-600 font-medium">
                            <i data-lucide="sheet" class="w-4 h-4 text-sky-500"></i> Rekap Proyek &amp; Transaksi (Excel)
                        </a>
                        <div class="border-t border-slate-100 my-1"></div>
                        <p class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Rekapitulasi Keuangan</p>
                        <a href="{{ route('admin.reports.finance.pdf') }}" target="_blank" class="flex items-center gap-2.5 px-3 py-2 text-xs text-slate-700 hover:bg-rose-50 hover:text-rose-600 font-medium">
                            <i data-lucide="file-text" class="w-4 h-4 text-rose-500"></i> Mutasi Keuangan (PDF)
                        </a>
                        <a href="{{ route('admin.reports.finance.excel') }}" class="flex items-center gap-2.5 px-3 py-2 text-xs text-slate-700 hover:bg-sky-50 hover:text-sky-600 font-medium">
                            <i data-lucide="sheet" class="w-4 h-4 text-sky-500"></i> Mutasi Keuangan (Excel)
                        </a>
                        <div class="border-t border-slate-100 my-1"></div>
                        <p class="px-3 py-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Laporan Pengendalian Mutu</p>
                        <a href="{{ route('admin.reports.quality.pdf') }}" target="_blank" class="flex items-center gap-2.5 px-3 py-2 text-xs text-slate-700 hover:bg-rose-50 hover:text-rose-600 font-medium">
                            <i data-lucide="file-text" class="w-4 h-4 text-rose-500"></i> Laporan Mutu &amp; KAK (PDF)
                        </a>
                        <a href="{{ route('admin.reports.quality.excel') }}" class="flex items-center gap-2.5 px-3 py-2 text-xs text-slate-700 hover:bg-sky-50 hover:text-sky-600 font-medium">
                            <i data-lucide="sheet" class="w-4 h-4 text-sky-500"></i> Laporan Mutu (Excel)
                        </a>
                        <div class="border-t border-slate-100 my-1"></div>
                        <a href="{{ route('admin.reports.index') }}" class="flex items-center justify-between px-3 py-2 text-xs text-sky-700 font-bold hover:bg-sky-50">
                            <span>Buka Pusat Laporan Lengkap</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                </div>

                <!-- Search Input Form -->
                <form method="GET" action="{{ route('admin.dashboard') }}" class="relative hidden md:block">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 transform -translate-y-1/2"></i>
                    <input type="text"
                           name="q"
                           value="{{ $searchQuery ?? '' }}"
                           placeholder="Cari klien, nomor pesanan, layanan..."
                           class="pl-10 pr-8 py-2 bg-slate-100 border-transparent rounded-full text-xs focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-200 outline-none w-64 transition-all font-medium">
                    @if(!empty($searchQuery))
                        <a href="{{ route('admin.dashboard') }}" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500" title="Hapus Pencarian">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                </form>
                
                <!-- Notifications Dropdown -->
                @php
                    $unreadDbCount = $currentUnreadNotificationsCount ?? 0;
                    $dbNotifs = $currentUserNotifications ?? collect();
                    $totalAdminBadge = count($notifications) + $unreadDbCount;
                @endphp
                <div class="relative group">
                    <button type="button" class="relative p-2 text-slate-400 hover:text-corporate transition-colors rounded-xl hover:bg-slate-100" title="Pemberitahuan Sistem ({{ $totalAdminBadge }} Membutuhkan Perhatian)">
                        <i data-lucide="bell" class="w-6 h-6"></i>
                        @if($totalAdminBadge > 0)
                            <span class="absolute top-1 right-1 w-4 h-4 bg-rose-500 rounded-full border-2 border-white flex items-center justify-center text-[9px] font-bold text-white animate-pulse">
                                {{ $totalAdminBadge > 99 ? '99+' : $totalAdminBadge }}
                            </span>
                        @endif
                    </button>
                    <div class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-2xl border border-slate-100 py-3 hidden group-hover:block z-50">
                        <div class="px-4 pb-2 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <h4 class="font-bold text-xs text-corporate">Pemberitahuan Sistem</h4>
                                <p class="text-[10px] text-slate-400">{{ $totalAdminBadge }} tindakan membutuhkan perhatian</p>
                            </div>
                            @if($unreadDbCount > 0)
                                <form action="{{ route('notifications.mark-all-read') }}" method="POST" class="inline m-0">
                                    @csrf
                                    <button type="submit" class="text-[10px] font-semibold text-sky-600 hover:text-sky-800 hover:underline">Tandai semua dibaca</button>
                                </form>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700">Real-Time</span>
                            @endif
                        </div>
                        <div class="max-h-80 overflow-y-auto divide-y divide-slate-50 py-1">
                            {{-- Notifikasi Database Masuk --}}
                            @foreach($dbNotifs as $dbNotif)
                                <a href="{{ route('notifications.go', $dbNotif->id) }}" class="p-3 hover:bg-slate-50 flex items-start gap-3 transition-colors block {{ !$dbNotif->is_read ? 'bg-sky-50/40' : '' }}">
                                    <div class="w-8 h-8 rounded-xl bg-{{ $dbNotif->color ?? 'sky' }}-100 text-{{ $dbNotif->color ?? 'sky' }}-600 flex items-center justify-center shrink-0 mt-0.5">
                                        <i data-lucide="{{ $dbNotif->icon ?: 'bell' }}" class="w-4 h-4"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between">
                                            <p class="text-xs font-bold text-slate-800 truncate">{{ $dbNotif->title }}</p>
                                            <span class="text-[9px] text-slate-400 uppercase font-semibold">{{ $dbNotif->time_ago }}</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $dbNotif->message }}</p>
                                    </div>
                                    @if(!$dbNotif->is_read)
                                        <span class="w-2 h-2 rounded-full bg-sky-600 shrink-0 mt-1.5" title="Belum dibaca"></span>
                                    @endif
                                </a>
                            @endforeach

                            {{-- Notifikasi Indikator Antrean Operasional --}}
                            @forelse($notifications as $notif)
                                <a href="{{ $notif['link'] }}" class="p-3 hover:bg-slate-50 flex items-start gap-3 transition-colors block">
                                    <div class="w-8 h-8 rounded-xl bg-{{ $notif['color'] }}-100 text-{{ $notif['color'] }}-600 flex items-center justify-center shrink-0 mt-0.5">
                                        <i data-lucide="{{ $notif['icon'] }}" class="w-4 h-4"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between">
                                            <p class="text-xs font-bold text-slate-800 truncate">{{ $notif['title'] }}</p>
                                            <span class="text-[9px] text-slate-400 uppercase font-semibold">{{ $notif['time'] }}</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $notif['description'] }}</p>
                                    </div>
                                </a>
                            @empty
                                @if($dbNotifs->isEmpty())
                                    <div class="p-6 text-center text-slate-400">
                                        <i data-lucide="check-circle" class="w-8 h-8 mx-auto text-emerald-400 mb-2"></i>
                                        <p class="text-xs font-medium">Semua operasional berjalan lancar.</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">Tidak ada antrean pekerjaan tertunda.</p>
                                    </div>
                                @endif
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Scrollable Content -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-8 sidebar-scroll">
            <div class="max-w-7xl mx-auto space-y-6 sm:space-y-8">

                <!-- Alert Hasil Pencarian (Jika Pencarian Aktif) -->
                @if(!empty($searchResults))
                    <div class="bg-white rounded-2xl p-6 border border-sky-100 shadow-sm space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div>
                                <h3 class="text-sm font-bold text-corporate flex items-center gap-2">
                                    <i data-lucide="search" class="w-4 h-4 text-sky-600"></i>
                                    Hasil Pencarian untuk: <span class="text-sky-600">"{{ $searchResults['query'] }}"</span>
                                </h3>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    Ditemukan {{ $searchResults['orders']->count() }} Pesanan &bull; {{ $searchResults['clients']->count() }} Klien &bull; {{ $searchResults['services']->count() }} Layanan
                                </p>
                            </div>
                            <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg transition">
                                Tutup Hasil Pencarian
                            </a>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                            <!-- Pesanan Ditemukan -->
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="font-bold text-slate-700 block mb-2">Pesanan Terkait ({{ $searchResults['orders']->count() }})</span>
                                <div class="space-y-2 max-h-48 overflow-y-auto">
                                    @forelse($searchResults['orders'] as $ord)
                                        <div class="p-2 bg-white rounded-lg border border-slate-200 flex justify-between items-center">
                                            <div>
                                                <p class="font-bold text-corporate">{{ $ord->order_number }}</p>
                                                <p class="text-[11px] text-slate-500">{{ $ord->user?->name }} &bull; {{ $ord->resolvedService()?->name }}</p>
                                            </div>
                                            <a href="{{ route('officer.projects.results.show', $ord->id) }}" class="text-sky-600 font-bold hover:underline">Buka</a>
                                        </div>
                                    @empty
                                        <p class="text-slate-400 italic">Tidak ada nomor pesanan yang cocok.</p>
                                    @endforelse
                                </div>
                            </div>

                            <!-- Klien Ditemukan -->
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="font-bold text-slate-700 block mb-2">Klien Terkait ({{ $searchResults['clients']->count() }})</span>
                                <div class="space-y-2 max-h-48 overflow-y-auto">
                                    @forelse($searchResults['clients'] as $cln)
                                        <div class="p-2 bg-white rounded-lg border border-slate-200">
                                            <p class="font-bold text-corporate">{{ $cln->name }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $cln->company_name ?: 'Pribadi' }} &bull; {{ $cln->email }}</p>
                                        </div>
                                    @empty
                                        <p class="text-slate-400 italic">Tidak ada nama/perusahaan klien yang cocok.</p>
                                    @endforelse
                                </div>
                            </div>

                            <!-- Layanan Ditemukan -->
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                <span class="font-bold text-slate-700 block mb-2">Master Layanan ({{ $searchResults['services']->count() }})</span>
                                <div class="space-y-2 max-h-48 overflow-y-auto">
                                    @forelse($searchResults['services'] as $srv)
                                        <div class="p-2 bg-white rounded-lg border border-slate-200 flex justify-between items-center">
                                            <div>
                                                <p class="font-bold text-corporate">{{ $srv->name }}</p>
                                                <p class="text-[11px] text-slate-500">{{ $srv->category?->name ?? 'Umum' }} &bull; Rp {{ number_format($srv->price, 0, ',', '.') }}</p>
                                            </div>
                                            <a href="{{ route('admin.services.edit', $srv->id) }}" class="text-sky-600 font-bold hover:underline">Kelola</a>
                                        </div>
                                    @empty
                                        <p class="text-slate-400 italic">Tidak ada layanan yang cocok.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
                
                <!-- 1. Statistik Ringkasan (Cards) -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <!-- Card 1: Pengajuan & Projek -->
                    <a href="#pesanan" class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm relative overflow-hidden group hover:border-sky-300 transition-all block">
                        <div class="absolute right-0 top-0 w-24 h-24 bg-sky-50 rounded-bl-full -mr-4 -mt-4 opacity-50 group-hover:scale-110 transition-transform"></div>
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-500 mb-1">Pengajuan &amp; Projek</p>
                                <h3 class="text-3xl font-extrabold text-corporate">{{ $stats['totalOrders'] }}</h3>
                            </div>
                            <div class="w-12 h-12 bg-sky-100 text-sky-600 rounded-xl flex items-center justify-center">
                                <i data-lucide="activity" class="w-6 h-6"></i>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 text-xs">
                            <span class="text-sky-600 font-medium flex items-center"><i data-lucide="trending-up" class="w-3 h-3 mr-1"></i> {{ $stats['activeOrders'] }} Aktif</span>
                            <span class="text-slate-400">&bull; {{ $stats['completedOrders'] }} Selesai</span>
                        </div>
                    </a>
                    
                    <!-- Card 2: Klien Terdaftar -->
                    <a href="#klien" class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm relative overflow-hidden group hover:border-blue-300 transition-all block">
                        <div class="absolute right-0 top-0 w-24 h-24 bg-blue-50 rounded-bl-full -mr-4 -mt-4 opacity-50 group-hover:scale-110 transition-transform"></div>
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-500 mb-1">Klien Terdaftar</p>
                                <h3 class="text-3xl font-extrabold text-corporate">{{ $stats['totalClients'] }}</h3>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-xl flex items-center justify-center">
                                <i data-lucide="users-2" class="w-6 h-6"></i>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 text-xs">
                            <span class="text-blue-600 font-medium flex items-center"><i data-lucide="building-2" class="w-3 h-3 mr-1"></i> {{ $stats['verifiedClients'] }} Terverifikasi</span>
                            <span class="text-slate-400">({{ $stats['companyClients'] }} Perusahaan)</span>
                        </div>
                    </a>
                    
                    <!-- Card 3: Menunggu Review -->
                    <a href="#dokumen" class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm relative overflow-hidden group hover:border-amber-300 transition-all block">
                        <div class="absolute right-0 top-0 w-24 h-24 bg-amber-50 rounded-bl-full -mr-4 -mt-4 opacity-50 group-hover:scale-110 transition-transform"></div>
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-500 mb-1">Menunggu Review</p>
                                <h3 class="text-3xl font-extrabold text-corporate">{{ $stats['totalPendingReview'] }}</h3>
                            </div>
                            <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-xl flex items-center justify-center">
                                <i data-lucide="clock" class="w-6 h-6"></i>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 text-xs">
                            <span class="text-amber-600 font-medium">{{ $stats['pendingDocs'] }} Dokumen</span>
                            <span class="text-slate-400">&bull; {{ $stats['pendingConsultations'] }} Konsultasi</span>
                        </div>
                    </a>
                    
                    <!-- Card 4: Estimasi Nilai Projek -->
                    <a href="#transaksi" class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm relative overflow-hidden group hover:border-purple-300 transition-all block">
                        <div class="absolute right-0 top-0 w-24 h-24 bg-purple-50 rounded-bl-full -mr-4 -mt-4 opacity-50 group-hover:scale-110 transition-transform"></div>
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-500 mb-1">Estimasi Nilai Projek</p>
                                <h3 class="text-xl font-extrabold text-corporate">Rp {{ number_format($stats['totalProjectValue'], 0, ',', '.') }}</h3>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 text-purple-600 rounded-xl flex items-center justify-center">
                                <i data-lucide="wallet" class="w-6 h-6"></i>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 text-xs">
                            <span class="text-emerald-600 font-medium flex items-center"><i data-lucide="check-circle" class="w-3 h-3 mr-1"></i> Rp {{ number_format($stats['completedProjectValue'], 0, ',', '.') }} Selesai</span>
                            <span class="text-slate-400">&bull; Rp {{ number_format($stats['activeProjectValue'], 0, ',', '.') }} Proses</span>
                        </div>
                    </a>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- 2. Grafik Statistik Layanan Populer -->
                    <div class="lg:col-span-1 bg-white rounded-2xl border border-slate-100 shadow-sm p-6 flex flex-col">
                        <div class="flex justify-between items-center mb-6">
                            <div>
                                <h3 class="font-bold text-corporate text-lg">Layanan Populer</h3>
                                <p class="text-xs text-slate-400">Distribusi pesanan aktual per kategori layanan</p>
                            </div>
                            <a href="{{ route('admin.categories.index') }}" title="Kelola Kategori" class="text-slate-400 hover:text-sky-600"><i data-lucide="more-horizontal" class="w-5 h-5"></i></a>
                        </div>
                        <div class="flex-1 relative min-h-[250px] w-full flex items-center justify-center">
                            <canvas id="popularServicesChart"></canvas>
                        </div>
                        <div class="mt-4 pt-4 border-t border-slate-100 grid grid-cols-2 gap-3 max-h-36 overflow-y-auto">
                            @forelse($popularCategories as $cat)
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded-full shrink-0" style="background-color: {{ $cat->color }};"></div>
                                    <span class="text-xs text-slate-600 font-medium truncate" title="{{ $cat->name }}">
                                        {{ $cat->name }} ({{ $cat->percentage }}%)
                                    </span>
                                </div>
                            @empty
                                <div class="col-span-2 text-center text-xs text-slate-400 py-2">
                                    Belum ada kategori layanan terdaftar.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- 3. Tabel Pengajuan / Pesanan Terbaru (Real-Time Database) -->
                    <div id="pesanan" class="lg:col-span-2 bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden flex flex-col">
                        <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-white">
                            <div>
                                <h3 class="font-bold text-corporate text-lg">Pesanan Terbaru</h3>
                                <p class="text-xs text-slate-400">Data pesanan &amp; perizinan masuk dari klien secara kronologis</p>
                            </div>
                            <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-sky-600 hover:text-sky-700 flex items-center gap-1">Lihat Rekap Lengkap <i data-lucide="chevron-right" class="w-4 h-4"></i></a>
                        </div>
                        
                        <div class="overflow-x-auto flex-1">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50/50 border-b border-slate-100">
                                        <th class="py-4 px-6 text-xs font-bold text-slate-500 uppercase tracking-wider">No. Pesanan</th>
                                        <th class="py-4 px-6 text-xs font-bold text-slate-500 uppercase tracking-wider">Klien / Perusahaan</th>
                                        <th class="py-4 px-6 text-xs font-bold text-slate-500 uppercase tracking-wider">Jenis Layanan</th>
                                        <th class="py-4 px-6 text-xs font-bold text-slate-500 uppercase tracking-wider">Status</th>
                                        <th class="py-4 px-6 text-xs font-bold text-slate-500 uppercase tracking-wider text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse($recentOrders as $order)
                                        @php
                                            $client = $order->user;
                                            $clientInitials = strtoupper(substr($client?->name ?? 'K', 0, 2));
                                            $service = $order->resolvedService();
                                        @endphp
                                        <tr class="hover:bg-slate-50 transition-colors">
                                            <td class="py-4 px-6">
                                                <span class="font-semibold text-corporate">{{ $order->order_number }}</span>
                                                <p class="text-xs text-slate-400 mt-0.5">{{ $order->created_at->format('d M Y, H:i') }}</p>
                                            </td>
                                            <td class="py-4 px-6">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-8 h-8 rounded-full bg-sky-100 text-sky-700 flex items-center justify-center font-bold text-xs shrink-0">
                                                        {{ $clientInitials }}
                                                    </div>
                                                    <div>
                                                        <p class="font-semibold text-corporate text-sm">{{ $client?->company_name ?: ($client?->name ?: 'Klien Umum') }}</p>
                                                        <p class="text-xs text-slate-500">{{ $client?->name ?? '-' }}</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-4 px-6">
                                                <span class="text-sm font-medium text-slate-700">{{ $service?->name ?? 'Layanan Perizinan' }}</span>
                                                <p class="text-[11px] text-slate-400">{{ $service?->category?->name ?? 'Umum' }}</p>
                                            </td>
                                            <td class="py-4 px-6">
                                                @if($order->status === 'completed')
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span> Selesai
                                                    </span>
                                                @elseif($order->status === 'processing')
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 mr-1.5"></span> Dalam Proses ({{ $order->progress_percentage }}%)
                                                    </span>
                                                @elseif($order->status === 'verified')
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 mr-1.5"></span> Terverifikasi
                                                    </span>
                                                @elseif($order->status === 'cancelled')
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 mr-1.5"></span> Dibatalkan
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span> Menunggu Pembayaran
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-4 px-6 text-right">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <button type="button"
                                                            onclick="openOrderDetail({{ json_encode([
                                                                'id' => $order->id,
                                                                'order_number' => $order->order_number,
                                                                'created_at' => $order->created_at->format('d M Y, H:i'),
                                                                'client_name' => $client?->name ?? 'Klien',
                                                                'company_name' => $client?->company_name ?: '-',
                                                                'client_email' => $client?->email ?? '-',
                                                                'client_phone' => $client?->phone ?? '-',
                                                                'service_name' => $service?->name ?? 'Layanan Perizinan',
                                                                'category_name' => $service?->category?->name ?? 'Umum',
                                                                'total_cost' => 'Rp ' . number_format($order->total_cost, 0, ',', '.'),
                                                                'status_label' => $order->statusLabel(),
                                                                'status' => $order->status,
                                                                'current_stage' => $order->current_stage ?? 'Tahap Awal',
                                                                'progress_percentage' => $order->progress_percentage ?? 15,
                                                                'workspace_url' => route('officer.projects.results.show', $order->id),
                                                                'docs_url' => route('officer.documents.client', $order->user_id),
                                                            ]) }})"
                                                            class="p-2 bg-slate-100 text-slate-600 hover:bg-slate-200 rounded-lg transition-colors"
                                                            title="Lihat Detail Pesanan">
                                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                                    </button>
                                                    <a href="{{ route('officer.projects.results.show', $order->id) }}"
                                                       class="p-2 bg-sky-50 text-sky-600 hover:bg-sky-100 rounded-lg transition-colors"
                                                       title="Buka Ruang Kerja Projek &amp; Hasil Layanan">
                                                        <i data-lucide="external-link" class="w-4 h-4"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-12 text-center text-slate-400">
                                                <i data-lucide="inbox" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                                                <p class="text-sm font-medium">Belum ada data pesanan di sistem.</p>
                                                <p class="text-xs text-slate-400">Semua pesanan baru yang dibuat oleh klien akan otomatis tampil di sini.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- 4. Bagian Terkait Anchor Sidebar (#klien, #dokumen, #tracking, #transaksi) -->

                <!-- A. Data Klien Terdaftar (#klien) -->
                <div id="klien" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center">
                                <i data-lucide="users" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-corporate text-base">Data Klien &amp; Perusahaan Terdaftar</h3>
                                <p class="text-xs text-slate-400">Total {{ $stats['totalClients'] }} klien terdaftar ({{ $stats['verifiedClients'] }} terverifikasi)</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.reports.projects.excel') }}" class="text-xs text-sky-600 font-bold hover:underline flex items-center gap-1">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh Data Klien
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider border-b border-slate-100">
                                    <th class="py-3 px-4">Nama Klien</th>
                                    <th class="py-3 px-4">Nama Perusahaan</th>
                                    <th class="py-3 px-4">Kontak / Email</th>
                                    <th class="py-3 px-4">Status Akun</th>
                                    <th class="py-3 px-4 text-center">Total Pesanan</th>
                                    <th class="py-3 px-4">Tanggal Daftar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($clientsList as $cl)
                                    <tr class="hover:bg-slate-50/50">
                                        <td class="py-3 px-4 font-bold text-corporate">{{ $cl->name }}</td>
                                        <td class="py-3 px-4 text-slate-600 font-medium">{{ $cl->company_name ?: '-' }}</td>
                                        <td class="py-3 px-4 text-slate-500 font-mono">{{ $cl->email }}<br><span class="text-slate-400 font-sans">{{ $cl->phone ?: '-' }}</span></td>
                                        <td class="py-3 px-4">
                                            @if($cl->email_verified_at)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Terverifikasi</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Belum Verifikasi</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-center font-bold text-corporate">{{ $cl->orders_count }}</td>
                                        <td class="py-3 px-4 text-slate-400">{{ $cl->created_at->format('d M Y') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center text-slate-400">Belum ada klien terdaftar.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- B. Dokumen Persyaratan Menunggu Review (#dokumen) -->
                <div id="dokumen" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center">
                                <i data-lucide="folder-check" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-corporate text-base">Dokumen Persyaratan Menunggu Review</h3>
                                <p class="text-xs text-slate-400">Total {{ $stats['pendingDocs'] }} berkas menunggu validasi petugas</p>
                            </div>
                        </div>
                        <a href="{{ route('officer.documents') }}" class="text-xs text-sky-600 font-bold hover:underline flex items-center gap-1">
                            Buka Antrean Dokumen <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider border-b border-slate-100">
                                    <th class="py-3 px-4">No. Pesanan</th>
                                    <th class="py-3 px-4">Klien / Perusahaan</th>
                                    <th class="py-3 px-4">Nama Dokumen Persyaratan</th>
                                    <th class="py-3 px-4">Waktu Unggah</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($pendingDocsList as $doc)
                                    <tr class="hover:bg-slate-50/50">
                                        <td class="py-3 px-4 font-bold text-corporate">{{ $doc->order?->order_number ?? '-' }}</td>
                                        <td class="py-3 px-4">
                                            <span class="font-semibold text-corporate">{{ $doc->order?->user?->name ?? 'Klien' }}</span>
                                            <span class="block text-[11px] text-slate-400">{{ $doc->order?->user?->company_name }}</span>
                                        </td>
                                        <td class="py-3 px-4 font-medium text-slate-700">{{ $doc->document_name }}</td>
                                        <td class="py-3 px-4 text-slate-400">{{ $doc->created_at->format('d M Y, H:i') }}</td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Menunggu Review</span>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            @if($doc->order)
                                                <a href="{{ route('officer.documents.client', $doc->order->user_id) }}" class="px-3 py-1 bg-sky-50 text-sky-600 rounded-lg font-bold hover:bg-sky-100 inline-flex items-center gap-1">
                                                    <i data-lucide="check-square" class="w-3.5 h-3.5"></i> Periksa
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center text-slate-400">Tidak ada dokumen persyaratan yang menunggu review saat ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- C. Pelacakan Projek Berjalan (#tracking) -->
                <div id="tracking" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                                <i data-lucide="git-merge" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-corporate text-base">Pelacakan Projek Perizinan Berjalan</h3>
                                <p class="text-xs text-slate-400">Total {{ $stats['activeOrders'] }} proyek sedang aktif dikerjakan</p>
                            </div>
                        </div>
                        <a href="{{ route('officer.projects') }}" class="text-xs text-sky-600 font-bold hover:underline flex items-center gap-1">
                            Kelola Proyek &bull; SLA <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider border-b border-slate-100">
                                    <th class="py-3 px-4">No. Pesanan</th>
                                    <th class="py-3 px-4">Mitra Klien</th>
                                    <th class="py-3 px-4">Layanan</th>
                                    <th class="py-3 px-4">Tahapan Pengerjaan</th>
                                    <th class="py-3 px-4" style="width: 25%;">Progres Linimasa</th>
                                    <th class="py-3 px-4 text-right">Ruang Kerja</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($trackingOrdersList as $trk)
                                    <tr class="hover:bg-slate-50/50">
                                        <td class="py-3 px-4 font-bold text-corporate">{{ $trk->order_number }}</td>
                                        <td class="py-3 px-4">
                                            <span class="font-semibold text-corporate">{{ $trk->user?->company_name ?: ($trk->user?->name ?? 'Klien') }}</span>
                                        </td>
                                        <td class="py-3 px-4 text-slate-600">{{ $trk->resolvedService()?->name }}</td>
                                        <td class="py-3 px-4 font-medium text-sky-700">{{ $trk->current_stage ?: 'Proses Pengerjaan' }}</td>
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2">
                                                <div class="flex-1 bg-slate-100 rounded-full h-2 overflow-hidden">
                                                    <div class="bg-sky-600 h-2 rounded-full transition-all" style="width: {{ $trk->progress_percentage ?: 15 }}%;"></div>
                                                </div>
                                                <span class="font-mono font-bold text-slate-700 text-[11px]">{{ $trk->progress_percentage ?: 15 }}%</span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <a href="{{ route('officer.projects.results.show', $trk->id) }}" class="px-3 py-1 bg-sky-600 hover:bg-sky-700 text-white rounded-lg font-bold inline-flex items-center gap-1 shadow-sm transition">
                                                <span>Buka Workspace</span>
                                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center text-slate-400">Tidak ada proyek yang sedang berjalan saat ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- D. Transaksi Pembayaran (#transaksi) -->
                <div id="transaksi" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center">
                                <i data-lucide="credit-card" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-corporate text-base">Riwayat Transaksi Pembayaran Terbaru</h3>
                                <p class="text-xs text-slate-400">Total akumulasi estimasi nilai proyek: Rp {{ number_format($stats['totalProjectValue'], 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <a href="{{ route('admin.reports.finance.pdf') }}" target="_blank" class="text-xs text-sky-600 font-bold hover:underline flex items-center gap-1">
                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i> Unduh Mutasi Keuangan
                        </a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider border-b border-slate-100">
                                    <th class="py-3 px-4">No. Pesanan</th>
                                    <th class="py-3 px-4">Klien / Perusahaan</th>
                                    <th class="py-3 px-4">Metode Pembayaran</th>
                                    <th class="py-3 px-4 text-right">Nominal (IDR)</th>
                                    <th class="py-3 px-4 text-center">Status Transaksi</th>
                                    <th class="py-3 px-4">Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($recentPaymentsList as $pay)
                                    <tr class="hover:bg-slate-50/50">
                                        <td class="py-3 px-4 font-bold text-corporate">{{ $pay->order_number ?? '-' }}</td>
                                        <td class="py-3 px-4 text-slate-700 font-medium">{{ $pay->company_name ?: ($pay->client_name ?: 'Klien') }}</td>
                                        <td class="py-3 px-4 text-slate-500">{{ $pay->payment_method ?: 'Transfer Bank' }}</td>
                                        <td class="py-3 px-4 text-right font-bold text-corporate">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                                        <td class="py-3 px-4 text-center">
                                            @if($pay->status === 'success')
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Lunas / Berhasil</span>
                                            @elseif($pay->status === 'failed')
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Ditolak</span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Menunggu Verifikasi</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-slate-400">{{ date('d M Y, H:i', strtotime($pay->created_at)) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center text-slate-400">Belum ada transaksi pembayaran tercatat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
            
            <!-- Footer Content -->
            <footer class="mt-12 text-center text-xs text-slate-400 pb-4">
                <p>&copy; {{ date('Y') }} IZINYOU.COM &bull; Platform Perizinan &amp; Sertifikasi Terpadu &bull; CV Prasta Solusi Indonesia.</p>
            </footer>
        </div>
    </main>

    <!-- Modal Detail Pesanan Terpadu -->
    <div id="orderDetailModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-xl w-full shadow-2xl border border-slate-100 overflow-hidden transform transition-all">
            <div class="p-6 bg-slate-900 text-white flex justify-between items-center">
                <div>
                    <span class="text-[10px] uppercase font-bold text-sky-400 tracking-wider">Detail Pesanan &amp; Proyek</span>
                    <h3 id="modalOrderNumber" class="text-lg font-bold">ORD-XXXX</h3>
                    <p id="modalCreatedAt" class="text-xs text-slate-400 mt-0.5">-</p>
                </div>
                <button type="button" onclick="closeOrderDetail()" class="p-2 text-slate-400 hover:text-white rounded-full hover:bg-slate-800 transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="p-6 space-y-4 text-xs">
                <div class="grid grid-cols-2 gap-4">
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block mb-1">Informasi Klien</span>
                        <p id="modalClientName" class="font-bold text-corporate text-sm">-</p>
                        <p id="modalCompanyName" class="text-slate-600 font-medium">-</p>
                        <p id="modalClientContact" class="text-slate-400 mt-1">-</p>
                    </div>
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <span class="text-[10px] text-slate-400 uppercase font-bold block mb-1">Layanan Perizinan</span>
                        <p id="modalServiceName" class="font-bold text-corporate text-sm">-</p>
                        <p id="modalCategoryName" class="text-slate-600 font-medium">-</p>
                        <p id="modalTotalCost" class="text-sky-700 font-bold text-sm mt-1">-</p>
                    </div>
                </div>

                <div class="p-4 bg-sky-50/60 border border-sky-100 rounded-xl space-y-2">
                    <div class="flex justify-between items-center">
                        <span class="text-[10px] text-sky-800 uppercase font-bold">Tahap Pengerjaan</span>
                        <span id="modalProgressText" class="font-mono font-bold text-sky-800 text-xs">15%</span>
                    </div>
                    <p id="modalCurrentStage" class="font-bold text-corporate text-xs">-</p>
                    <div class="w-full bg-slate-200 rounded-full h-2 overflow-hidden">
                        <div id="modalProgressBar" class="bg-sky-600 h-2 rounded-full" style="width: 15%;"></div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-slate-100">
                    <button type="button" onclick="closeOrderDetail()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition">
                        Tutup
                    </button>
                    <div class="flex items-center gap-2">
                        <a id="modalDocsBtn" href="#" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl transition flex items-center gap-1.5">
                            <i data-lucide="file-check" class="w-3.5 h-3.5"></i>
                            <span>Berkas Klien</span>
                        </a>
                        <a id="modalWorkspaceBtn" href="#" class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white font-bold rounded-xl transition flex items-center gap-1.5 shadow-sm">
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            <span>Buka Workspace</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Init Scripts -->
    <script>
        // Init Lucide Icons
        lucide.createIcons();

        // Chart.js Setup dengan Data Aktual dari Database
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('popularServicesChart');
            if (!ctx) return;

            const chartCtx = ctx.getContext('2d');
            const totalAjuan = {{ $stats['totalOrders'] }};
            
            // Register Plugin for text in center
            const centerTextPlugin = {
                id: 'centerText',
                beforeDraw: function(chart) {
                    if (chart.config.type !== 'doughnut') return;
                    var width = chart.width,
                        height = chart.height,
                        c = chart.ctx;
            
                    c.restore();
                    var fontSize = (height / 114).toFixed(2);
                    c.font = "bold " + fontSize + "em Inter";
                    c.textBaseline = "middle";
                    c.fillStyle = "#0f172a";
            
                    var text = totalAjuan.toString(),
                        textX = Math.round((width - c.measureText(text).width) / 2),
                        textY = height / 2 - 5;
            
                    c.fillText(text, textX, textY);
                    
                    c.font = "500 " + (fontSize * 0.4).toFixed(2) + "em Inter";
                    c.fillStyle = "#64748b";
                    var text2 = "Total Ajuan";
                    var text2X = Math.round((width - c.measureText(text2).width) / 2);
                    c.fillText(text2, text2X, textY + 20);
                    
                    c.save();
                }
            };
            
            Chart.register(centerTextPlugin);

            const chartLabels = {!! json_encode($chartLabels) !!};
            const chartData = {!! json_encode($chartValues) !!};
            const chartColors = {!! json_encode(array_column($popularCategories, 'color')) !!};

            new Chart(chartCtx, {
                type: 'doughnut',
                data: {
                    labels: chartLabels.length > 0 ? chartLabels : ['Belum Ada Data'],
                    datasets: [{
                        data: chartData.length > 0 && chartData.reduce((a, b) => a + b, 0) > 0 ? chartData : [1],
                        backgroundColor: chartColors.length > 0 ? chartColors : ['#cbd5e1'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '75%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    var val = context.raw || 0;
                                    var pct = totalAjuan > 0 ? Math.round((val / totalAjuan) * 100) : 0;
                                    return ' ' + context.label + ': ' + val + ' Pengajuan (' + pct + '%)';
                                }
                            },
                            backgroundColor: '#0f172a',
                            titleFont: { family: 'Inter' },
                            bodyFont: { family: 'Inter' },
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: true
                        }
                    }
                }
            });
        });

        // Modal Detail Pesanan Handler
        function openOrderDetail(order) {
            document.getElementById('modalOrderNumber').textContent = order.order_number;
            document.getElementById('modalCreatedAt').textContent = 'Diajukan pada: ' + order.created_at;
            document.getElementById('modalClientName').textContent = order.client_name;
            document.getElementById('modalCompanyName').textContent = order.company_name;
            document.getElementById('modalClientContact').textContent = order.client_phone + ' \u2022 ' + order.client_email;
            document.getElementById('modalServiceName').textContent = order.service_name;
            document.getElementById('modalCategoryName').textContent = 'Kategori: ' + order.category_name;
            document.getElementById('modalTotalCost').textContent = order.total_cost;
            document.getElementById('modalCurrentStage').textContent = order.current_stage;
            document.getElementById('modalProgressText').textContent = order.progress_percentage + '%';
            document.getElementById('modalProgressBar').style.width = order.progress_percentage + '%';
            document.getElementById('modalDocsBtn').href = order.docs_url;
            document.getElementById('modalWorkspaceBtn').href = order.workspace_url;

            document.getElementById('orderDetailModal').classList.remove('hidden');
        }

        function closeOrderDetail() {
            document.getElementById('orderDetailModal').classList.add('hidden');
        }
    </script>
</body>
</html>
