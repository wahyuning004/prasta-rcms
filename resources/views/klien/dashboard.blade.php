<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Klien - IzinYou</title>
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
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-sky-500 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    @include('klien.partials.sidebar')

    <!-- Main Content -->
    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        <!-- 1. Top Header + Informasi Pengguna -->
        <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-8 shrink-0 sticky top-0 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="toggleKlienSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h2 class="text-base sm:text-xl font-bold text-corporate truncate">Portal Klien Mitra</h2>
                        <span class="hidden sm:inline-block bg-sky-100 text-sky-800 text-[11px] font-bold px-2.5 py-0.5 rounded-full truncate max-w-[200px]">{{ $user->company_name ?? 'Klien Mitra IzinYou' }}</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 hidden sm:block">Ringkasan status izin edar, sertifikasi, dokumen kepatuhan, dan transaksi layanan Anda.</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @include('partials.notification-dropdown')
                <button type="button" onclick="document.getElementById('twoFactorModal').classList.remove('hidden')" class="hidden xl:flex items-center gap-1.5 px-3 py-1.5 bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-800 rounded-xl text-xs font-semibold transition-all">
                    <span class="w-2 h-2 rounded-full bg-sky-500 animate-pulse"></span>
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-sky-600"></i>
                    <span>2FA WhatsApp Aktif</span>
                </button>

                <a href="{{ route('klien.consultations.index') }}" class="px-3 sm:px-4 py-2 bg-corporate hover:bg-slate-800 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all">
                    <i data-lucide="message-square-plus" class="w-4 h-4 text-sky-400"></i>
                    <span class="hidden sm:inline">Ajukan Konsultasi</span>
                </a>
            </div>
        </header>

        @include('klien.partials.alerts')

        <!-- Content Area -->
        <div class="flex-1 p-4 sm:p-6 lg:p-8 pt-4">
            <div class="max-w-7xl mx-auto space-y-5" id="overview">

                <!-- 2. Welcome / Notifikasi Pengumuman Hasil Layanan Diterbitkan -->
                @if(isset($issuedResultOrders) && $issuedResultOrders->isNotEmpty())
                    <div class="space-y-3" id="notifikasi-hasil">
                        @foreach($issuedResultOrders as $issuedOrder)
                            @php $res = $issuedOrder->serviceResult; @endphp
                            <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-emerald-50 via-teal-50 to-sky-50 border border-emerald-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="flex items-start gap-3.5 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm mt-0.5">
                                        <i data-lucide="award" class="w-5 h-5"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase tracking-wider rounded-md border border-emerald-200">
                                                Hasil Layanan Diterbitkan
                                            </span>
                                            <span class="font-mono text-xs font-bold text-corporate">
                                                {{ $issuedOrder->order_number }}
                                            </span>
                                            @if($res && $res->issued_at)
                                                <span class="text-[11px] text-slate-500">
                                                    &bull; {{ $res->issued_at->format('d M Y, H:i') }} WIB
                                                </span>
                                            @endif
                                        </div>
                                        <h4 class="text-sm sm:text-base font-bold text-corporate">
                                            Hasil layanan untuk pesanan {{ $issuedOrder->order_number }} telah diterbitkan dan dapat diunduh.
                                        </h4>
                                        <p class="text-xs text-slate-600 mt-0.5">
                                            Layanan: <strong class="text-slate-800">{{ $issuedOrder->resolvedService()?->name ?? 'Layanan' }}</strong> &bull; Dokumen: <strong class="text-slate-800">{{ $res?->result_title ?? 'Dokumen Resmi' }}</strong>
                                            @if($res?->result_number)
                                                &bull; No. SK: <span class="font-mono font-bold text-sky-700">{{ $res->result_number }}</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0 md:self-center">
                                    @if($res)
                                        <a href="{{ route('klien.orders.results.download', ['order' => $issuedOrder->id, 'result' => $res->id, 'mode' => 'inline']) }}" target="_blank" class="px-3 py-1.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-xs transition">
                                            <i data-lucide="external-link" class="w-3.5 h-3.5 text-slate-500"></i>
                                            <span>Lihat</span>
                                        </a>
                                        <a href="{{ route('klien.orders.results.download', ['order' => $issuedOrder->id, 'result' => $res->id]) }}" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                            <span>Unduh Hasil</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('klien.projects.show', $issuedOrder->id) }}#hasil-layanan" class="px-3 py-1.5 bg-corporate hover:bg-slate-800 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-xs transition">
                                        <span>Detail Proyek</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- 3. Statistik Singkat Klien -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
                    <div class="bg-white rounded-2xl p-4 sm:p-4.5 border border-slate-100 shadow-sm hover:border-sky-200 transition-all">
                        <div class="flex justify-between items-start mb-1.5">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Total Pesanan / Proyek</p>
                                <h3 class="text-2xl font-extrabold text-corporate">{{ $stats['ordersCount'] ?? 0 }}</h3>
                            </div>
                            <div class="w-9 h-9 bg-sky-50 text-sky-600 rounded-xl flex items-center justify-center shrink-0">
                                <i data-lucide="folder-kanban" class="w-4.5 h-4.5"></i>
                            </div>
                        </div>
                        <a href="{{ route('klien.projects.index') }}" class="text-xs text-sky-600 font-semibold hover:underline">Kelola proyek &amp; dokumen &rarr;</a>
                    </div>

                    <div class="bg-white rounded-2xl p-4 sm:p-4.5 border border-slate-100 shadow-sm hover:border-emerald-200 transition-all">
                        <div class="flex justify-between items-start mb-1.5">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Dokumen Diterima</p>
                                <h3 class="text-2xl font-extrabold text-corporate">{{ $stats['approvedDocsCount'] ?? 0 }}</h3>
                            </div>
                            <div class="w-9 h-9 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center shrink-0">
                                <i data-lucide="shield-check" class="w-4.5 h-4.5"></i>
                            </div>
                        </div>
                        <p class="text-xs text-emerald-700 font-medium">Lolos verifikasi Legal &amp; Officer</p>
                    </div>

                    <div class="bg-white rounded-2xl p-4 sm:p-4.5 border border-slate-100 shadow-sm hover:border-amber-200 transition-all">
                        <div class="flex justify-between items-start mb-1.5">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Menunggu / Revisi</p>
                                <h3 class="text-2xl font-extrabold text-corporate">{{ ($stats['pendingDocsCount'] ?? 0) + ($stats['revisionDocsCount'] ?? 0) }}</h3>
                            </div>
                            <div class="w-9 h-9 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center shrink-0">
                                <i data-lucide="clock" class="w-4.5 h-4.5"></i>
                            </div>
                        </div>
                        <p class="text-xs text-amber-700 font-medium">{{ $stats['pendingDocsCount'] ?? 0 }} diperiksa &bull; {{ $stats['revisionDocsCount'] ?? 0 }} revisi</p>
                    </div>

                    <div class="bg-white rounded-2xl p-4 sm:p-4.5 border border-slate-100 shadow-sm hover:border-purple-200 transition-all">
                        <div class="flex justify-between items-start mb-1.5">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-0.5">Sesi Konsultasi</p>
                                <h3 class="text-2xl font-extrabold text-corporate">{{ $stats['consultationsCount'] ?? 0 }}</h3>
                            </div>
                            <div class="w-9 h-9 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center shrink-0">
                                <i data-lucide="messages-square" class="w-4.5 h-4.5"></i>
                            </div>
                        </div>
                        <a href="{{ route('klien.consultations.index') }}" class="text-xs text-purple-700 font-semibold hover:underline">{{ $stats['consultationsPendingCount'] ?? 0 }} menunggu &bull; {{ $stats['consultationsRespondedCount'] ?? 0 }} dijawab &rarr;</a>
                    </div>
                </div>

                <!-- 4. Tracking Proyek & Sertifikasi (Dipersingkat & Lebih Ringkas) -->
                <div class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200/80 shadow-sm" id="tracking">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                        <div>
                            <div class="flex items-center gap-2">
                                <i data-lucide="git-merge" class="w-5 h-5 text-sky-600"></i>
                                <h3 class="text-base sm:text-lg font-bold text-corporate">Pelacakan Progres Proyek &amp; Sertifikasi</h3>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">Tahapan pengerjaan perizinan yang diperbarui secara langsung dari sistem.</p>
                        </div>

                        @if($activeOrder)
                            <div class="flex flex-wrap items-center gap-2">
                                @php
                                    $projectDropdownList = ($trackableOrders ?? $myOrders)->reject(function ($o) {
                                        return $o->status === 'cancelled'
                                            || ($o->paymentStatusMeta()['code'] ?? '') === 'cancelled'
                                            || strtolower((string) ($o->paymentStatusMeta()['label'] ?? '')) === 'dibatalkan'
                                            || ($o->invoice && strtolower((string) $o->invoice->payment_status) === 'cancelled');
                                    });
                                @endphp
                                @if($projectDropdownList->count() > 1)
                                    <form method="GET" action="{{ route('klien.dashboard') }}">
                                        <select name="order_id" onchange="this.form.submit()" class="px-3 py-1.5 text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl text-corporate">
                                            @foreach($projectDropdownList as $ordOpt)
                                                <option value="{{ $ordOpt->id }}" {{ $ordOpt->id === $activeOrder->id ? 'selected' : '' }}>
                                                    {{ $ordOpt->order_number }} — {{ $ordOpt->resolvedService()?->name ?? 'Layanan' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                @endif
                                <span class="text-xs font-bold font-mono bg-slate-900 text-white px-2.5 py-1 rounded-lg">
                                    {{ $activeOrder->order_number }}
                                </span>
                                <a href="{{ route('klien.projects.show', $activeOrder->id) }}" class="px-3 py-1 bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold rounded-xl transition flex items-center gap-1">
                                    <span>Detail Proyek</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        @endif
                    </div>

                    @if($activeOrder)
                        @php $paymentMeta = $activeOrder->paymentStatusMeta(); @endphp
                        <!-- Bar Ringkasan Proyek & Progress Bar -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70">
                            <div>
                                <p class="text-xs text-slate-500">Layanan: <strong class="text-corporate">{{ $activeOrder->resolvedService()?->name ?? 'Perizinan & Sertifikasi' }}</strong></p>
                                <div class="flex flex-wrap items-center gap-2 mt-0.5 text-xs">
                                    <span>Tahap Saat Ini: <strong class="text-sky-700">{{ $activeOrder->current_stage ?? 'Pesanan Diterima' }}</strong></span>
                                    <span>&bull;</span>
                                    <span>Status Pembayaran: <strong class="text-corporate">{{ $paymentMeta['label'] }}</strong></span>
                                </div>
                            </div>
                            <div class="w-full sm:w-56">
                                <div class="flex justify-between text-xs font-bold mb-1">
                                    <span class="text-slate-500">Progres</span>
                                    <span class="text-sky-600">{{ (int) ($activeOrder->progress_percentage ?? 15) }}%</span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-200 rounded-full overflow-hidden">
                                    <div class="h-full bg-sky-600 rounded-full transition-all duration-300" style="width: {{ min(100, (int) ($activeOrder->progress_percentage ?? 15)) }}%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- 6-Stage Stepper Compact (Hanya Nomor Tahap, Judul Tahap, Status Tahap) -->
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                            @foreach($timeline as $step)
                                <div class="p-3 rounded-2xl border flex flex-col justify-between transition-all
                                    @if($step['status'] === 'completed') bg-emerald-50/70 border-emerald-200
                                    @elseif($step['status'] === 'in_progress') bg-sky-50/80 border-sky-300 ring-1 ring-sky-300
                                    @else bg-slate-50/70 border-slate-200/70 @endif">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold
                                            @if($step['status'] === 'completed') bg-emerald-600 text-white
                                            @elseif($step['status'] === 'in_progress') bg-sky-600 text-white
                                            @else bg-slate-200 text-slate-500 @endif">
                                            {{ $step['order'] }}
                                        </span>
                                        <span class="text-[10px] font-bold uppercase tracking-wider
                                            @if($step['status'] === 'completed') text-emerald-700
                                            @elseif($step['status'] === 'in_progress') text-sky-700
                                            @else text-slate-400 @endif">
                                            {{ $step['status'] === 'completed' ? 'Selesai' : ($step['status'] === 'in_progress' ? 'Berjalan' : 'Menunggu') }}
                                        </span>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-corporate leading-tight">{{ $step['name'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-8 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                            <i data-lucide="inbox" class="w-9 h-9 text-slate-400 mx-auto mb-2"></i>
                            <h4 class="text-sm font-bold text-corporate">Belum Ada Projek Berjalan</h4>
                            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Anda belum memiliki pesanan aktif. Silakan pilih layanan melalui <a href="{{ route('klien.services.index') }}" class="text-sky-600 font-semibold hover:underline">Katalog Layanan</a> untuk memulai pengajuan sertifikasi.</p>
                        </div>
                    @endif
                </div>

                <!-- 5 & 6. Ringkasan Riwayat Pembaruan & Ringkasan Dokumen (Grid Berdampingan, Lebih Ringkas) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    
                    <!-- 5. Ringkasan Riwayat Pembaruan -->
                    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-sm flex flex-col justify-between" id="riwayat-pembaruan">
                        <div>
                            <div class="flex items-center justify-between gap-3 pb-3 mb-3.5 border-b border-slate-100">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                                        <i data-lucide="history" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-sm sm:text-base font-bold text-corporate">Riwayat Pembaruan</h3>
                                        <p class="text-xs text-slate-500">Lihat seluruh perkembangan dan aktivitas proyek</p>
                                    </div>
                                </div>
                                @if($activeOrder && $myTrackings->isNotEmpty())
                                    <span class="px-2 py-0.5 bg-sky-50 text-sky-700 text-[11px] font-bold rounded-lg border border-sky-100">
                                        {{ $myTrackings->count() }} Aktivitas
                                    </span>
                                @endif
                            </div>

                            @if($activeOrder && $myTrackings->isNotEmpty())
                                @php $latestTrack = $myTrackings->sortByDesc('id')->first(); @endphp
                                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 mb-4 space-y-1.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                            <span class="text-xs font-bold text-corporate">{{ $latestTrack->stage_name }}</span>
                                        </div>
                                        <span class="text-[11px] text-slate-400 font-medium">
                                            {{ \Carbon\Carbon::parse($latestTrack->date_recorded)->format('d M Y, H:i') }} WIB
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                        {{ $latestTrack->description }}
                                    </p>
                                    @if($latestTrack->notes)
                                        <div class="text-[11px] text-slate-500 bg-white p-2 rounded-lg border border-slate-200/80 truncate">
                                            <span class="font-semibold text-slate-700">Catatan:</span> {{ $latestTrack->notes }}
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 text-center mb-4">
                                    <p class="text-xs text-slate-400 italic">Belum ada pembaruan aktivitas yang tercatat untuk proyek ini.</p>
                                </div>
                            @endif
                        </div>

                        <div class="pt-2">
                            @if($activeOrder)
                                <button type="button" onclick="openUpdatesModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-corporate hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition shadow-xs w-full sm:w-auto">
                                    <span>Lihat Detail Riwayat Pembaruan</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5 text-sky-400"></i>
                                </button>
                            @else
                                <button disabled class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-slate-100 text-slate-400 rounded-xl text-xs font-bold cursor-not-allowed w-full sm:w-auto">
                                    <span>Lihat Detail Riwayat Pembaruan</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </button>
                            @endif
                        </div>
                    </div>

                    <!-- 6. Ringkasan Dokumen & Berkas -->
                    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-sm flex flex-col justify-between" id="dokumen">
                        <div>
                            @php
                                $activeOrderDocs = $activeOrder ? $activeOrder->documents : collect();
                                $approvedCount = $activeOrder ? $activeOrderDocs->where('status', 'approved')->count() : ($stats['approvedDocsCount'] ?? 0);
                                $pendingCount = $activeOrder ? $activeOrderDocs->where('status', 'uploaded')->count() : ($stats['pendingDocsCount'] ?? 0);
                                $revisionCount = $activeOrder ? $activeOrderDocs->where('status', 'rejected')->count() : ($stats['revisionDocsCount'] ?? 0);
                                $totalProjectDocs = $activeOrder ? $activeOrderDocs->count() : $myDocuments->count();
                            @endphp

                            <div class="flex items-center justify-between gap-3 pb-3 mb-3.5 border-b border-slate-100">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                                        <i data-lucide="folder-check" class="w-4 h-4"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-sm sm:text-base font-bold text-corporate">Dokumen &amp; Berkas</h3>
                                        <p class="text-xs text-slate-500">{{ $totalProjectDocs }} berkas terkait proyek</p>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 bg-slate-100 text-slate-700 text-[11px] font-bold rounded-lg border border-slate-200">
                                    {{ $totalProjectDocs }} Berkas
                                </span>
                            </div>

                            <!-- Status Mini Chips -->
                            <div class="grid grid-cols-2 gap-2.5 mb-3.5">
                                <div class="p-3 rounded-2xl bg-amber-50/70 border border-amber-200/80">
                                    <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wider block mb-0.5">Menunggu Pemeriksaan</span>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xl font-extrabold text-amber-900">{{ $pendingCount }}</span>
                                        <i data-lucide="clock" class="w-4 h-4 text-amber-600"></i>
                                    </div>
                                    <span class="text-[10px] text-amber-600 font-medium">Dalam antrean verifikasi</span>
                                </div>

                                <div class="p-3 rounded-2xl bg-rose-50/70 border border-rose-200/80">
                                    <span class="text-[10px] font-bold text-rose-700 uppercase tracking-wider block mb-0.5">Perlu Revisi</span>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xl font-extrabold text-rose-900">{{ $revisionCount }}</span>
                                        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                                    </div>
                                    <span class="text-[10px] text-rose-600 font-medium">Perlu upload ulang</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs text-slate-600 mb-4">
                                <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                                <span><strong class="text-corporate">{{ $approvedCount }} berkas</strong> telah diverifikasi dan disetujui.</span>
                            </div>
                        </div>

                        <div class="pt-2">
                            @if($activeOrder)
                                <a href="{{ route('klien.projects.show', $activeOrder->id) }}#dokumen" class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold transition shadow-xs w-full sm:w-auto">
                                    <span>Kelola Dokumen</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                            @else
                                <a href="{{ route('klien.projects.index') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold transition shadow-xs w-full sm:w-auto">
                                    <span>Kelola Dokumen</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </a>
                            @endif
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </main>

    <!-- Modal Indikator Verifikasi 2 Langkah -->
    <div id="twoFactorModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl border border-slate-100 relative text-center">
            <button type="button" onclick="document.getElementById('twoFactorModal').classList.add('hidden')" class="absolute top-5 right-5 text-slate-400 hover:text-slate-600 p-1">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
            <div class="w-16 h-16 rounded-2xl bg-sky-100 text-sky-600 flex items-center justify-center mx-auto mb-4 border border-sky-200 shadow-sm">
                <i data-lucide="shield-check" class="w-8 h-8"></i>
            </div>
            <h3 class="text-lg font-bold text-corporate mb-1">Verifikasi 2-Langkah WhatsApp</h3>
            <p class="text-xs font-semibold text-sky-600 bg-sky-50 py-1 px-3 rounded-full inline-block mb-4 border border-sky-100">
                Status: Aktif &amp; Terlindungi
            </p>
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/60 text-left text-xs space-y-2 mb-5">
                <div class="flex justify-between text-slate-600">
                    <span>Nomor WhatsApp Terhubung:</span>
                    <strong class="text-corporate font-mono">{{ $user->phone ?? '-' }}</strong>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Metode Otentikasi:</span>
                    <strong class="text-corporate">One-Time Password (OTP) 6 Digit</strong>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('twoFactorModal').classList.add('hidden')" class="w-full py-2.5 bg-corporate hover:bg-slate-800 text-white font-bold text-xs rounded-xl shadow-md transition-all">
                Mengerti &amp; Tutup
            </button>
        </div>
    </div>

    <!-- Modal Riwayat Pembaruan & Aktivitas -->
    @include('klien.partials.updates-modal', ['trackings' => $myTrackings, 'order' => $activeOrder])

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
