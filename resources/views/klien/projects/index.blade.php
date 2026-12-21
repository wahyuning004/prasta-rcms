<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proyek &amp; Dokumen Saya - IzinYou</title>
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
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-sky-500 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    @include('klien.partials.sidebar')

    <!-- Main Content -->
    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        <!-- Top Header -->
        <header class="h-16 lg:h-18 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shrink-0 sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleKlienSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-corporate">Proyek &amp; Dokumen Saya</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola seluruh proyek perizinan yang sedang berjalan, linimasa tahapan 1–6, dan kelengkapan dokumen persyaratan.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @include('partials.notification-dropdown')
                <a href="{{ route('klien.services.index') }}" class="px-3.5 py-1.5 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                    <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Pengajuan Baru</span>
                </a>
            </div>
        </header>

        @include('klien.partials.alerts')

        <!-- Scrollable Content -->
        <div class="flex-1 p-4 sm:p-6 pt-3">
            <div class="max-w-6xl mx-auto space-y-4">

                <!-- Statistik Ringkas Proyek -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <div class="bg-white rounded-xl p-3.5 sm:p-4 border border-slate-200/80 shadow-xs">
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-xs font-bold text-slate-500">Total Proyek</span>
                            <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center">
                                <i data-lucide="folder-kanban" class="w-4 h-4"></i>
                            </div>
                        </div>
                        <h3 class="text-2xl font-black text-corporate">{{ $stats['total'] ?? 0 }}</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">Semua layanan yang diajukan</p>
                    </div>

                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs">
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-xs font-bold text-sky-700">Sedang Berjalan</span>
                            <div class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center">
                                <i data-lucide="clock" class="w-4 h-4"></i>
                            </div>
                        </div>
                        <h3 class="text-2xl font-black text-sky-700">{{ $stats['active'] ?? 0 }}</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">Dalam proses pengerjaan</p>
                    </div>

                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs">
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-xs font-bold text-emerald-700">Selesai / Terbit</span>
                            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <i data-lucide="award" class="w-4 h-4"></i>
                            </div>
                        </div>
                        <h3 class="text-2xl font-black text-emerald-700">{{ $stats['completed'] ?? 0 }}</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">Hasil layanan diterbitkan</p>
                    </div>

                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-xs">
                        <div class="flex justify-between items-center mb-1">
                            <span class="text-xs font-bold text-amber-700">Perlu Tindakan</span>
                            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                                <i data-lucide="alert-circle" class="w-4 h-4"></i>
                            </div>
                        </div>
                        <h3 class="text-2xl font-black text-amber-700">{{ ($stats['docsNeedingRevision'] ?? 0) + ($stats['docsPendingReview'] ?? 0) }}</h3>
                        <p class="text-[11px] text-slate-400 mt-0.5">{{ $stats['docsNeedingRevision'] ?? 0 }} revisi &bull; {{ $stats['docsPendingReview'] ?? 0 }} periksa</p>
                    </div>
                </div>

                <!-- Tab Navigasi Filter -->
                <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
                    <a href="{{ route('klien.projects.index', ['tab' => 'all']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ ($tab ?? 'all') === 'all' ? 'bg-corporate text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                        Semua Proyek ({{ $stats['total'] ?? 0 }})
                    </a>
                    <a href="{{ route('klien.projects.index', ['tab' => 'active']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ ($tab ?? 'all') === 'active' ? 'bg-sky-600 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                        Sedang Berjalan ({{ $stats['active'] ?? 0 }})
                    </a>
                    <a href="{{ route('klien.projects.index', ['tab' => 'completed']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ ($tab ?? 'all') === 'completed' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                        Selesai ({{ $stats['completed'] ?? 0 }})
                    </a>
                    @if(($stats['cancelled'] ?? 0) > 0)
                        <a href="{{ route('klien.projects.index', ['tab' => 'cancelled']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ ($tab ?? 'all') === 'cancelled' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                            Dibatalkan ({{ $stats['cancelled'] ?? 0 }})
                        </a>
                    @endif
                </div>

                <!-- Daftar Kartu Proyek -->
                <div class="space-y-4">
                    @forelse($orders as $order)
                        @php
                            $paymentMeta = $order->paymentStatusMeta();
                            $service = $order->resolvedService();
                            $docsCount = $order->documents->count();
                            $docsApproved = $order->documents->where('status', 'approved')->count();
                            $docsPending = $order->documents->where('status', 'uploaded')->count();
                            $docsRejected = $order->documents->where('status', 'rejected')->count();
                        @endphp
                        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-sm hover:border-sky-300 transition-all">
                            <!-- Header Kartu Proyek -->
                            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                        <span class="font-mono text-xs font-bold bg-slate-900 text-white px-3 py-1 rounded-lg">
                                            {{ $order->order_number }}
                                        </span>
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold
                                            @if($order->status === 'completed') bg-emerald-100 text-emerald-800 border border-emerald-200
                                            @elseif($order->isCancelled()) bg-rose-100 text-rose-800 border border-rose-200
                                            @else bg-sky-100 text-sky-800 border border-sky-200 @endif">
                                            Status: {{ $order->statusLabel() }}
                                        </span>
                                    </div>
                                    <h3 class="text-base sm:text-lg font-extrabold text-corporate">
                                        {{ $service?->name ?? 'Layanan Perizinan & Sertifikasi' }}
                                    </h3>
                                    <p class="text-xs text-slate-400 mt-0.5">
                                        Kategori: <strong class="text-slate-600">{{ $service?->category?->name ?? 'Regulasi & Sertifikasi' }}</strong> &bull; Dipesan pada {{ $order->created_at->format('d M Y, H:i') }} WIB
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a href="{{ route('klien.projects.timeline', $order->id) }}" class="px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-corporate text-xs font-bold transition flex items-center gap-1.5" title="Lihat Riwayat Linimasa Pembaruan">
                                        <i data-lucide="history" class="w-3.5 h-3.5 text-sky-600"></i>
                                        <span>Riwayat Pembaruan</span>
                                    </a>
                                </div>
                            </div>

                            <!-- Progres & Dokumen -->
                            <div class="pt-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="flex-1 max-w-lg">
                                    <div class="flex items-center justify-between text-xs mb-1.5">
                                        <span class="font-bold text-slate-700">
                                            Tahap Saat Ini: <span class="text-sky-700">{{ $order->current_stage ?? 'Pesanan Diterima' }}</span>
                                        </span>
                                        <span class="font-extrabold text-corporate">{{ (int) ($order->progress_percentage ?? 15) }}%</span>
                                    </div>
                                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                                        <div class="h-full bg-sky-600 rounded-full transition-all" style="width: {{ min(100, (int) ($order->progress_percentage ?? 15)) }}%"></div>
                                    </div>

                                    <!-- Status Dokumen Mini Chips -->
                                    <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                        <span class="text-slate-500 font-medium">{{ $docsCount }} Berkas Terkait:</span>
                                        <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold border border-emerald-100">{{ $docsApproved }} Diterima</span>
                                        <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-bold border border-amber-100">{{ $docsPending }} Menunggu</span>
                                        @if($docsRejected > 0)
                                            <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 font-bold border border-rose-100">{{ $docsRejected }} Perlu Revisi</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    @if($order->hasIssuedServiceResult() && $order->serviceResult)
                                        <a href="{{ route('klien.orders.results.download', ['order' => $order->id, 'result' => $order->serviceResult->id]) }}" class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                                            <i data-lucide="award" class="w-3.5 h-3.5"></i>
                                            <span>Unduh SK</span>
                                        </a>
                                    @endif
                                    @if($order->isCancelled())
                                        <div class="text-right text-[11px] bg-rose-50 border border-rose-200 text-rose-800 px-3 py-2 rounded-xl max-w-xs">
                                            <p class="font-bold">Dibatalkan: {{ $order->cancelled_at?->format('d M Y, H:i') ?? $order->updated_at->format('d M Y, H:i') }} WIB</p>
                                            <p class="text-rose-700 truncate" title="{{ $order->cancellationReason() ?: 'Pesanan dibatalkan' }}">{{ $order->cancellationReason() ?: 'Pesanan dibatalkan.' }}</p>
                                        </div>
                                    @elseif($order->status === 'completed')
                                        <a href="{{ route('klien.projects.show', $order->id) }}" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                                            <i data-lucide="history" class="w-3.5 h-3.5"></i>
                                            <span>Lihat Histori</span>
                                        </a>
                                    @elseif(! $order->isPaymentVerified())
                                        <button type="button" disabled title="Selesaikan pembayaran dan tunggu validasi petugas terlebih dahulu" class="px-4 py-2 bg-slate-200 text-slate-400 rounded-xl text-xs font-bold flex items-center gap-1.5 cursor-not-allowed">
                                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                            <span>Kelola Proyek &amp; Dokumen</span>
                                        </button>
                                    @else
                                        <a href="{{ route('klien.projects.show', $order->id) }}" class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                                            <span>Kelola Proyek &amp; Dokumen</span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white rounded-3xl p-12 border border-dashed border-slate-200 text-center">
                            <i data-lucide="folder-x" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
                            <h3 class="text-base font-bold text-corporate">Belum Ada Proyek Perizinan</h3>
                            <p class="text-xs text-slate-500 mt-1 mb-5">Anda belum memiliki proyek perizinan yang sesuai dengan filter ini. Mulai ajukan perizinan sekarang.</p>
                            <a href="{{ route('klien.services.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs rounded-xl shadow-md transition">
                                <i data-lucide="layers" class="w-4 h-4"></i>
                                <span>Jelajahi Katalog Layanan</span>
                            </a>
                        </div>
                    @endforelse

                    @if($orders->hasPages())
                        <div class="pt-2">{{ $orders->links() }}</div>
                    @endif
                </div>

            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
