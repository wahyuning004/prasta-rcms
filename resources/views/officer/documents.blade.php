<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeriksaan Kelengkapan Dokumen Klien - Document &amp; Licensing Officer</title>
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
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-blue-600 selection:text-white flex h-screen overflow-hidden">

    <!-- Dark Sidebar Officer -->
    @include('officer.partials.sidebar')

    <!-- Main Content Area -->
    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50/60">
        
        <!-- Header -->
        <header class="min-h-16 lg:h-20 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between px-4 sm:px-8 py-3 lg:py-0 shrink-0 relative z-10 gap-3">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleOfficerSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base sm:text-xl font-bold text-corporate truncate">Pemeriksaan Kelengkapan Dokumen</h2>
                        <span class="hidden sm:inline-flex bg-blue-100 text-blue-800 text-[11px] font-bold px-2.5 py-0.5 rounded-full items-center gap-1">
                            <i data-lucide="layers" class="w-3 h-3"></i>
                            <span>Pengelompokan Klien</span>
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 hidden sm:block">Pilih nama klien untuk memeriksa berkas persyaratan secara terpisah dan terstruktur tanpa tercampur.</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                @include('partials.notification-dropdown')
                <a href="{{ route('officer.dashboard') }}" class="px-3 py-1.5 sm:px-4 sm:py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Kembali ke Dasbor</span>
                </a>
            </div>
        </header>

        <!-- Flash Messages -->
        @include('officer.partials.alerts')

        <!-- Scrollable Content -->
        <div class="flex-1 overflow-y-auto p-8 space-y-6 sidebar-scroll">
            
            <!-- Quick Summary Metrics Bar -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
                <a href="{{ route('officer.documents', ['status' => 'all']) }}" class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:border-slate-300 transition flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Klien</p>
                        <h4 class="text-xl font-extrabold text-corporate mt-0.5">{{ $clientMetricStats['totalClients'] }}</h4>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold">
                        <i data-lucide="users" class="w-5 h-5"></i>
                    </div>
                </a>

                <a href="{{ route('officer.documents', ['status' => 'pending']) }}" class="p-4 bg-white rounded-2xl border border-amber-200/80 shadow-sm hover:border-amber-300 transition flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Menunggu Pemeriksaan</p>
                        <h4 class="text-xl font-extrabold text-amber-900 mt-0.5">{{ $clientMetricStats['pendingClients'] }}</h4>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center font-bold">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                    </div>
                </a>

                <a href="{{ route('officer.documents', ['status' => 'in_progress']) }}" class="p-4 bg-white rounded-2xl border border-sky-200/80 shadow-sm hover:border-sky-300 transition flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold text-sky-700 uppercase tracking-wider">Sedang Diperiksa</p>
                        <h4 class="text-xl font-extrabold text-sky-900 mt-0.5">{{ $clientMetricStats['inProgressClients'] }}</h4>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-700 flex items-center justify-center font-bold">
                        <i data-lucide="file-search" class="w-5 h-5"></i>
                    </div>
                </a>

                <a href="{{ route('officer.documents', ['status' => 'rejected']) }}" class="p-4 bg-white rounded-2xl border border-rose-200/80 shadow-sm hover:border-rose-300 transition flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold text-rose-700 uppercase tracking-wider">Perlu Revisi</p>
                        <h4 class="text-xl font-extrabold text-rose-900 mt-0.5">{{ $clientMetricStats['rejectedClients'] }}</h4>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-700 flex items-center justify-center font-bold">
                        <i data-lucide="alert-circle" class="w-5 h-5"></i>
                    </div>
                </a>

                <a href="{{ route('officer.documents', ['status' => 'completed']) }}" class="p-4 bg-white rounded-2xl border border-emerald-200/80 shadow-sm hover:border-emerald-300 transition flex items-center justify-between col-span-2 sm:col-span-1">
                    <div>
                        <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Pemeriksaan Selesai</p>
                        <h4 class="text-xl font-extrabold text-emerald-900 mt-0.5">{{ $clientMetricStats['completedClients'] }}</h4>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold">
                        <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                    </div>
                </a>
            </div>

            <!-- Filter & Tabs Control Bar -->
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                
                <!-- View Mode Switcher -->
                <div class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-xl w-fit">
                    <a href="{{ route('officer.documents', array_merge(request()->query(), ['view' => 'clients'])) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 {{ $viewMode !== 'all_documents' ? 'bg-white text-corporate shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <i data-lucide="users" class="w-3.5 h-3.5"></i>
                        <span>Daftar Klien (Pengelompokan)</span>
                    </a>
                    <a href="{{ route('officer.documents', array_merge(request()->query(), ['view' => 'all_documents'])) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 {{ $viewMode === 'all_documents' ? 'bg-white text-corporate shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <i data-lucide="files" class="w-3.5 h-3.5"></i>
                        <span>Semua Berkas (Tampilan Arsip)</span>
                    </a>
                </div>

                <!-- Search & Status Filter Form -->
                <form method="GET" action="{{ route('officer.documents') }}" class="flex flex-wrap items-center gap-3">
                    <input type="hidden" name="view" value="{{ $viewMode }}">

                    <div class="relative flex-1 sm:w-72">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        <input type="text" name="q" value="{{ $docSearch }}" placeholder="Cari nama klien, perusahaan, pesanan..." class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">
                    </div>

                    <select name="status" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:outline-none focus:border-blue-500 font-medium">
                        <option value="all" {{ $docFilterStatus === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="pending" {{ in_array($docFilterStatus, ['pending', 'uploaded']) ? 'selected' : '' }}>Menunggu Pemeriksaan</option>
                        <option value="in_progress" {{ $docFilterStatus === 'in_progress' ? 'selected' : '' }}>Sedang Diperiksa</option>
                        <option value="rejected" {{ $docFilterStatus === 'rejected' ? 'selected' : '' }}>Perlu Revisi</option>
                        <option value="completed" {{ in_array($docFilterStatus, ['completed', 'approved']) ? 'selected' : '' }}>Pemeriksaan Selesai</option>
                    </select>

                    <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition">
                        Filter
                    </button>

                    @if($docSearch || $docFilterStatus !== 'all')
                        <a href="{{ route('officer.documents', ['view' => $viewMode]) }}" class="text-xs text-slate-500 hover:text-rose-600 font-semibold">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            @if($viewMode !== 'all_documents')
                <!-- 1. TAMPILAN UTAMA: DAFTAR KLIEN UNTUK PEMERIKSAAN DOKUMEN -->
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-corporate flex items-center gap-2">
                                <i data-lucide="user-check" class="w-4 h-4 text-blue-600"></i>
                                <span>Daftar Klien yang Memiliki Berkas Persyaratan</span>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">Setiap nama klien memiliki ruang pemeriksaan berkas mandiri agar tidak bercampur dengan berkas klien lain.</p>
                        </div>
                        <span class="text-xs font-bold text-slate-500 bg-slate-100 px-3 py-1 rounded-full">
                            Total: {{ $clients->total() }} Klien
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/75 text-slate-400 text-xs font-semibold uppercase tracking-wider">
                                    <th class="py-4 px-6">Klien</th>
                                    <th class="py-4 px-6">Berkas</th>
                                    <th class="py-4 px-6">Pembaruan</th>
                                    <th class="py-4 px-6">Status</th>
                                    <th class="py-4 px-6 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                @forelse($clients as $c)
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <!-- Identitas Klien & Perusahaan -->
                                        <td class="py-4 px-6">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-xl bg-slate-900 text-blue-400 flex items-center justify-center font-bold text-xs shrink-0">
                                                    {{ strtoupper(substr($c['name'], 0, 1)) }}{{ strtoupper(substr($c['company_name'], 0, 1)) }}
                                                </div>
                                                <a href="{{ $c['review_url'] }}" class="font-bold text-corporate hover:text-blue-600 transition text-sm">
                                                    {{ $c['display_name'] }}
                                                </a>
                                            </div>
                                        </td>

                                        <!-- Progres Berkas -->
                                        <td class="py-4 px-6">
                                            <div class="space-y-1.5">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-xs font-extrabold text-corporate">
                                                        {{ $c['total_docs'] }} Dokumen
                                                    </span>
                                                </div>

                                                <!-- Breakdown Status Berkas -->
                                                <div class="flex flex-wrap gap-1 text-[10px]">
                                                    @if($c['pending_docs'] > 0)
                                                        <span class="px-2 py-0.5 bg-amber-50 text-amber-700 border border-amber-200 font-bold rounded-md">
                                                            {{ $c['pending_docs'] }} Menunggu
                                                        </span>
                                                    @endif
                                                    @if($c['approved_docs'] > 0)
                                                        <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold rounded-md">
                                                            {{ $c['approved_docs'] }} Disetujui
                                                        </span>
                                                    @endif
                                                    @if($c['rejected_docs'] > 0)
                                                        <span class="px-2 py-0.5 bg-rose-50 text-rose-700 border border-rose-200 font-bold rounded-md">
                                                            {{ $c['rejected_docs'] }} Revisi
                                                        </span>
                                                    @endif
                                                </div>

                                                <!-- Mini Progress Bar -->
                                                @php
                                                    $progressPercent = $c['total_docs'] > 0 ? round(($c['approved_docs'] / $c['total_docs']) * 100) : 0;
                                                @endphp
                                                <div class="w-36 bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                                    <div class="bg-blue-600 h-1.5 rounded-full transition-all duration-300" style="width: {{ $progressPercent }}%"></div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Waktu Pembaruan -->
                                        <td class="py-4 px-6 text-xs text-slate-600">
                                            @if($c['latest_activity'])
                                                <p class="font-semibold text-slate-700">
                                                    {{ \Carbon\Carbon::parse($c['latest_activity'])->translatedFormat('d M Y') }}
                                                </p>
                                                <p class="text-[11px] text-slate-400">
                                                    {{ \Carbon\Carbon::parse($c['latest_activity'])->format('H:i') }} WIB
                                                </p>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>

                                        <!-- Status Pemeriksaan Klien -->
                                        <td class="py-4 px-6">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $c['status_badge'] }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $c['status_dot'] }} inline-block"></span>
                                                <span>{{ $c['status_label'] }}</span>
                                            </span>
                                        </td>

                                        <!-- Tombol Aksi -->
                                        <td class="py-4 px-6 text-center">
                                            <div class="flex justify-center">
                                                <a href="{{ $c['review_url'] }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold shadow-sm hover:shadow transition">
                                                    <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                                                    <span>Periksa Berkas</span>
                                                    <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-14 text-center text-slate-400">
                                            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                                <i data-lucide="inbox" class="w-6 h-6"></i>
                                            </div>
                                            <p class="text-sm font-bold text-slate-700">Tidak ada klien yang ditemukan.</p>
                                            <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau ubah filter status pemeriksaan.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($clients->hasPages())
                        <div class="p-4 border-t border-slate-100">
                            {{ $clients->links() }}
                        </div>
                    @endif
                </div>

            @else
                <!-- 2. TAMPILAN ALTERNATIF: TABEL SELURUH DOKUMEN (ARSIP GLOBAL) -->
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-corporate flex items-center gap-2">
                                <i data-lucide="archive" class="w-4 h-4 text-slate-600"></i>
                                <span>Arsip Seluruh Dokumen Masuk</span>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">Tampilan linear seluruh dokumen persyaratan individual dari semua pesanan klien.</p>
                        </div>
                        <span class="text-xs font-bold text-slate-500 bg-slate-100 px-3 py-1 rounded-full">
                            Total: {{ $documents->total() }} Dokumen
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse table-auto">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/75 text-slate-400 text-xs font-semibold uppercase tracking-wider">
                                    <th class="py-3 px-4">No. Pesanan &amp; Klien</th>
                                    <th class="py-3 px-4">Nama Dokumen</th>
                                    <th class="py-3 px-3 text-center">Versi</th>
                                    <th class="py-3 px-3">Waktu</th>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                @forelse($documents as $doc)
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="py-3 px-4">
                                            <span class="font-mono text-[11px] font-bold bg-slate-900 text-white px-2 py-0.5 rounded-md inline-block">
                                                {{ $doc->order_number ?? '-' }}
                                            </span>
                                            <div class="mt-1">
                                                <p class="font-bold text-corporate text-xs">{{ $doc->client_name ?? 'Klien' }}</p>
                                                <p class="text-[11px] text-slate-500 truncate max-w-[150px]">{{ $doc->company_name ?? '-' }}</p>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="max-w-[260px]">
                                                <div class="flex items-start gap-1.5">
                                                    <span class="font-bold text-corporate text-xs leading-snug line-clamp-2" title="{{ $doc->document_name ?? $doc->req_document_name ?? 'Dokumen' }}">
                                                        {{ $doc->document_name ?? $doc->req_document_name ?? 'Dokumen' }}
                                                    </span>
                                                    @if($doc->is_mandatory)
                                                        <span class="bg-rose-50 text-rose-700 border border-rose-200 text-[9px] font-bold px-1 py-0.5 rounded shrink-0">Wajib</span>
                                                    @else
                                                        <span class="bg-slate-100 text-slate-600 text-[9px] font-medium px-1 py-0.5 rounded shrink-0">Opsional</span>
                                                    @endif
                                                </div>
                                                <p class="text-[10px] text-slate-400 mt-0.5 truncate">
                                                    {{ $doc->req_document_type ?? $doc->document_type ?? 'Berkas Teknis' }}
                                                </p>
                                            </div>
                                        </td>
                                        <!-- Versi (Hanya v1, v2, dst.) -->
                                        <td class="py-3 px-3 text-center whitespace-nowrap">
                                            <span class="inline-block bg-blue-50 text-blue-700 font-mono text-xs font-bold px-2 py-0.5 rounded-md border border-blue-200" title="{{ $doc->original_filename ? $doc->original_filename . ($doc->file_size ? ' (' . $doc->file_size . ')' : '') : 'Versi ' . ($doc->version ?? 1) }}">
                                                v{{ $doc->version ?? 1 }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-xs text-slate-600 whitespace-nowrap">
                                            <p class="font-medium text-slate-700">{{ \Carbon\Carbon::parse($doc->created_at)->translatedFormat('d M Y') }}</p>
                                            <p class="text-[10px] text-slate-400">{{ \Carbon\Carbon::parse($doc->created_at)->format('H:i') }} WIB</p>
                                        </td>
                                        <td class="py-3 px-3 whitespace-nowrap">
                                            @php $meta = $doc->statusMeta(); @endphp
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $meta['badge'] }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $meta['dot'] }}"></span>
                                                {{ $meta['label'] }}
                                            </span>
                                            @if($doc->notes)
                                                <p class="text-[10px] text-slate-500 mt-0.5 italic line-clamp-1 max-w-[130px]" title="{{ $doc->notes }}">
                                                    "{{ $doc->notes }}"
                                                </p>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                                @if($doc->order?->user_id)
                                                    <a href="{{ route('officer.documents.client', $doc->order->user_id) }}" class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition" title="Buka Halaman Pemeriksaan Klien Ini">
                                                        <i data-lucide="user" class="w-4 h-4"></i>
                                                    </a>
                                                @endif
                                                <a href="{{ route('officer.documents.show', $doc->id) }}" class="p-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg transition" title="Tinjau &amp; Audit Keaslian Lengkap">
                                                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                                                </a>
                                                <a href="{{ route('officer.documents.download', $doc->id) }}" class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition" title="Unduh Berkas">
                                                    <i data-lucide="download" class="w-4 h-4"></i>
                                                </a>
                                                @if($doc->canBeForwardedToLegal())
                                                    <form action="{{ route('officer.documents.forward-legal', $doc->id) }}" method="POST" class="inline">
                                                        @csrf
                                                        <button type="submit" class="px-2 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold flex items-center gap-1 transition" title="Teruskan Berkas Lolos ke Bagian Legal">
                                                            <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                                            <span>Ke Legal</span>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                                <a href="{{ route('officer.documents.download', $doc->id) }}" class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition" title="Unduh Berkas ({{ $doc->original_filename ?: 'Berkas' }})">
                                                    <i data-lucide="download" class="w-4 h-4"></i>
                                                </a>
                                                <button type="button" onclick="openVerifyModal('{{ $doc->id }}', '{{ addslashes($doc->document_name ?? $doc->req_document_name ?? 'Dokumen') }}', '{{ $doc->status }}', '{{ addslashes($doc->notes ?? '') }}')" class="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold flex items-center gap-1 shadow-sm transition">
                                                    <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i>
                                                    <span>Kaji</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-12 text-center text-slate-400">
                                            <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2 text-slate-300"></i>
                                            <p class="text-sm font-semibold">Tidak ada dokumen yang ditemukan.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($documents->hasPages())
                        <div class="p-4 border-t border-slate-100">
                            {{ $documents->links() }}
                        </div>
                    @endif
                </div>
            @endif

        </div>
    </main>

    <!-- MODAL VERIFIKASI DOKUMEN -->
    <div id="verifyModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto sidebar-scroll">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center">
                        <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h4 class="font-bold text-corporate text-sm">Verifikasi Pemeriksaan Berkas</h4>
                        <p id="modalDocName" class="text-xs text-slate-400 truncate max-w-[250px]">-</p>
                    </div>
                </div>
                <button type="button" onclick="closeVerifyModal()" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="verifyDocForm" method="POST" action="">
                @csrf
                <div class="space-y-4">
                    <!-- Live Audit Summary Box -->
                    <div id="modalAuditBox" class="p-3 bg-slate-50 border border-slate-200 rounded-2xl space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                                <i data-lucide="shield-check" class="w-4 h-4 text-blue-600"></i>
                                <span>Audit Integritas TTD &amp; Metadata</span>
                            </span>
                            <span id="modalAuditScoreBadge" class="px-2 py-0.5 rounded-md font-bold text-[11px] bg-blue-50 text-blue-700 border border-blue-200">
                                Memuat...
                            </span>
                        </div>
                        <div class="space-y-1 text-[11px] text-slate-600">
                            <p id="modalAuditSigStatus" class="flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>
                                <span class="font-semibold text-slate-700">TTD &amp; Cap:</span> Memindai stempel &amp; tanda tangan...
                            </p>
                            <p id="modalAuditMetaStatus" class="flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>
                                <span class="font-semibold text-slate-700">Metadata:</span> Memeriksa software pembuat &amp; SHA-256...
                            </p>
                        </div>
                        <div class="pt-1 flex items-center justify-between border-t border-slate-200/60">
                            <span id="modalShaShort" class="font-mono text-[10px] text-slate-400 truncate max-w-[200px]">SHA-256: -</span>
                            <a id="modalFullReviewLink" href="#" target="_blank" class="text-[11px] text-blue-600 font-bold hover:underline flex items-center gap-0.5">
                                <span>Buka Audit Lengkap</span>
                                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Pilihan Keputusan Status -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Keputusan Hasil Pemeriksaan:</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-blue-50/50 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50/30">
                                <input type="radio" name="status" value="approved" id="statusApproved" class="text-blue-600 focus:ring-blue-500">
                                <span class="text-xs font-bold text-blue-800">Lengkap &amp; Disetujui</span>
                            </label>

                            <label class="flex items-center gap-2 p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-rose-50/50 has-[:checked]:border-rose-500 has-[:checked]:bg-rose-50/30">
                                <input type="radio" name="status" value="rejected" id="statusRejected" class="text-rose-600 focus:ring-rose-500">
                                <span class="text-xs font-bold text-rose-800">Perlu Revisi</span>
                            </label>
                        </div>
                    </div>

                    <!-- Template Catatan Perbaikan Cepat -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Template Catatan Cepat:</label>
                        <div class="flex flex-wrap gap-1.5 text-[10px]">
                            <button type="button" onclick="insertDocNote('Stempel cap instansi buram/tidak terbaca. Mohon unggah hasil scan asli berwarna.')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition">
                                Stempel Buram
                            </button>
                            <button type="button" onclick="insertDocNote('QR Code verifikasi tidak valid / tidak mengarah ke portal resmi instansi pemerintah.')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition">
                                QR Anomali
                            </button>
                            <button type="button" onclick="insertDocNote('Terdeteksi modifikasi digital pada metadata file berkas. Mohon kirimkan berkas PDF asli.')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition">
                                Metadata Modifikasi
                            </button>
                            <button type="button" onclick="insertDocNote('Lampiran persyaratan belum lengkap sesuai ketentuan teknis.')" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition">
                                Lampiran Kurang
                            </button>
                        </div>
                    </div>

                    <!-- Textarea Catatan -->
                    <div>
                        <label for="modalNotes" class="block text-xs font-bold text-slate-700 mb-1">
                            Catatan Pemeriksaan / Instruksi Revisi:
                        </label>
                        <textarea id="modalNotes" name="notes" rows="3" placeholder="Tulis catatan kelengkapan atau poin perbaikan untuk klien..." class="w-full text-xs p-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500"></textarea>
                        <p class="text-[11px] text-slate-400 mt-1">* Wajib diisi jika status dipilih "Perlu Revisi".</p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 shrink-0">
                        <button type="button" onclick="closeVerifyModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold rounded-xl shadow-sm transition">
                            Simpan Hasil Verifikasi
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function insertDocNote(text) {
            const textarea = document.getElementById('modalNotes');
            if (textarea.value) {
                textarea.value = textarea.value + '\n- ' + text;
            } else {
                textarea.value = '- ' + text;
            }
        }

        function openVerifyModal(docId, docName, status, notes) {
            const form = document.getElementById('verifyDocForm');
            form.action = '{{ url("/officer/dokumen") }}/' + docId + '/verifikasi';
            document.getElementById('modalDocName').textContent = docName;
            document.getElementById('modalNotes').value = notes || '';
            document.getElementById('modalFullReviewLink').href = '{{ url("/officer/dokumen") }}/' + docId;

            if (status === 'approved') {
                document.getElementById('statusApproved').checked = true;
            } else if (status === 'rejected') {
                document.getElementById('statusRejected').checked = true;
            } else {
                document.getElementById('statusApproved').checked = true;
            }

            fetch('{{ url("/officer/dokumen") }}/' + docId + '/audit')
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.audit) {
                        const a = data.audit;
                        const badge = document.getElementById('modalAuditScoreBadge');
                        badge.className = 'px-2 py-0.5 rounded-md font-bold text-[11px] ' + (a.badge_class || '');
                        badge.textContent = a.overall_score + '% ' + a.verdict_label;

                        const sig = a.signature_audit || {};
                        document.getElementById('modalAuditSigStatus').innerHTML =
                            '<span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>' +
                            '<span class="font-semibold text-slate-700">TTD & Cap:</span> ' + (sig.signature_type || 'Manual') +
                            (sig.stamp_detected ? ' (Stempel Terdeteksi)' : '');

                        const meta = a.metadata_audit || {};
                        document.getElementById('modalAuditMetaStatus').innerHTML =
                            '<span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>' +
                            '<span class="font-semibold text-slate-700">Metadata:</span> ' +
                            (meta.tampering_detected ? '<strong class="text-rose-600">Terdeteksi ' + meta.detected_editor + '</strong>' : 'Bersih (' + (meta.producer || 'PDF') + ')');

                        if (data.audit.file_info && data.audit.file_info.sha256) {
                            document.getElementById('modalShaShort').textContent = 'SHA-256: ' + data.audit.file_info.sha256.substring(0, 16) + '...';
                        }
                    }
                })
                .catch(() => {});

            document.getElementById('verifyModal').classList.remove('hidden');
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function closeVerifyModal() {
            document.getElementById('verifyModal').classList.add('hidden');
        }
    </script>
</body>
</html>
