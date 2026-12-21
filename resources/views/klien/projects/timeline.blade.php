<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pembaruan Proyek - {{ $order->order_number }} - IzinYou</title>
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
        <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-8 shrink-0 sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleKlienSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <!-- Breadcrumb -->
                    <div class="flex items-center gap-1.5 text-xs text-slate-400 mb-0.5">
                        <a href="{{ route('klien.dashboard') }}" class="hover:text-corporate">Dashboard</a>
                        <span>&bull;</span>
                        <a href="{{ route('klien.projects.index') }}" class="hover:text-corporate">Proyek &amp; Dokumen</a>
                        <span>&bull;</span>
                        <a href="{{ route('klien.projects.show', $order->id) }}" class="hover:text-corporate font-mono font-bold">{{ $order->order_number }}</a>
                        <span>&bull;</span>
                        <span class="text-sky-600 font-semibold">Riwayat Pembaruan</span>
                    </div>
                    <h2 class="text-base sm:text-xl font-bold text-corporate">Riwayat Pembaruan &amp; Linimasa Proyek</h2>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('klien.projects.show', $order->id) }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-corporate rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Kembali ke Detail Proyek</span>
                </a>
            </div>
        </header>

        @include('klien.partials.alerts')

        <!-- Scrollable Content -->
        <div class="flex-1 p-4 sm:p-8">
            <div class="max-w-4xl mx-auto space-y-6">

                <!-- Ringkasan Proyek Card -->
                <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                <span class="font-mono text-xs font-bold bg-slate-900 text-white px-3 py-1 rounded-lg">
                                    {{ $order->order_number }}
                                </span>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if($order->status === 'completed') bg-emerald-100 text-emerald-800
                                    @elseif($order->isCancelled()) bg-rose-100 text-rose-800
                                    @else bg-sky-100 text-sky-800 @endif">
                                    {{ $order->statusLabel() }}
                                </span>
                                <span class="text-xs text-slate-400">
                                    Dipesan: {{ $order->created_at->format('d M Y, H:i') }} WIB
                                </span>
                            </div>
                            <h3 class="text-lg sm:text-xl font-extrabold text-corporate">
                                {{ $service?->name ?? 'Layanan Perizinan & Sertifikasi' }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Kategori: <strong class="text-slate-700">{{ $service?->category?->name ?? 'Regulasi & Sertifikasi' }}</strong>
                            </p>
                        </div>

                        <div class="flex flex-col sm:items-end gap-1.5 shrink-0">
                            <span class="text-xs text-slate-400">Progres Keseluruhan</span>
                            <div class="flex items-center gap-2">
                                <div class="w-32 h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-sky-600 rounded-full" style="width: {{ min(100, (int) ($order->progress_percentage ?? 15)) }}%"></div>
                                </div>
                                <span class="text-xs font-black text-sky-600">{{ (int) ($order->progress_percentage ?? 15) }}%</span>
                            </div>
                            <span class="text-[11px] text-slate-500">Tahap: <strong class="text-corporate">{{ $order->current_stage ?? 'Pesanan Diterima' }}</strong></span>
                        </div>
                    </div>

                    <div class="pt-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-4 text-slate-600">
                            <span><strong class="text-corporate">{{ $trackings->count() }}</strong> Pembaruan Tercatat</span>
                            <span>&bull;</span>
                            <span><strong class="text-corporate">{{ $order->documents->count() }}</strong> Berkas Persyaratan</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('klien.projects.show', $order->id) }}#dokumen" class="text-sky-600 font-bold hover:underline flex items-center gap-1">
                                <i data-lucide="folder-check" class="w-3.5 h-3.5"></i>
                                <span>Kelola Dokumen Proyek</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Linimasa Riwayat Pembaruan Lengkap (Floating Cards Timeline) -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm">
                    <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-100">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                                <i data-lucide="history" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-corporate">Linimasa Aktivitas Pengerjaan</h3>
                                <p class="text-xs text-slate-500">Seluruh catatan status, verifikasi petugas, dan keputusan instansi berwenang.</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 bg-slate-100 text-slate-700 text-xs font-bold rounded-full">
                            Terbaru di Atas
                        </span>
                    </div>

                    @if($trackings->isNotEmpty())
                        <div class="relative pl-6 sm:pl-8 space-y-6 before:absolute before:left-3 sm:before:left-4 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                            @foreach($trackings as $track)
                                @php
                                    $roleBadge = $track->roleBadge();
                                    $isCompleted = $track->status === 'completed';
                                    $isInProgress = $track->status === 'in_progress';
                                @endphp
                                <div class="relative group">
                                    <!-- Bullet Node -->
                                    <div class="absolute -left-6 sm:-left-8 top-1.5 w-6 h-6 rounded-full bg-white border-2 {{ $isCompleted ? 'border-emerald-500 text-emerald-600' : ($isInProgress ? 'border-sky-500 text-sky-600' : 'border-slate-300 text-slate-400') }} flex items-center justify-center shadow-xs">
                                        @if($isCompleted)
                                            <i data-lucide="check" class="w-3 h-3"></i>
                                        @elseif($isInProgress)
                                            <span class="w-2 h-2 rounded-full bg-sky-500 animate-pulse"></span>
                                        @else
                                            <i data-lucide="circle" class="w-2.5 h-2.5"></i>
                                        @endif
                                    </div>

                                    <!-- Floating Card Linimasa -->
                                    <div class="p-4 sm:p-5 rounded-2xl bg-slate-50/90 hover:bg-white border border-slate-200/80 shadow-xs hover:shadow-md transition-all space-y-3">
                                        <!-- Header Event -->
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-slate-200/60">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm sm:text-base font-extrabold text-corporate">
                                                    {{ $track->stage_name }}
                                                </h4>
                                                @if($track->stage_order)
                                                    <span class="px-2 py-0.5 rounded-md bg-slate-200/80 text-slate-700 font-mono text-[10px] font-bold">
                                                        Tahap {{ $track->stage_order }}
                                                    </span>
                                                @endif
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $roleBadge['class'] }} flex items-center gap-1">
                                                    <i data-lucide="{{ $roleBadge['icon'] }}" class="w-3 h-3"></i>
                                                    <span>{{ $roleBadge['label'] }}</span>
                                                </span>
                                            </div>

                                            <div class="flex items-center gap-2 text-xs text-slate-500">
                                                <i data-lucide="calendar" class="w-3.5 h-3.5 text-slate-400"></i>
                                                <span>{{ \Carbon\Carbon::parse($track->date_recorded)->format('d F Y, H:i') }} WIB</span>
                                            </div>
                                        </div>

                                        <!-- Deskripsi Aktivitas -->
                                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                                            {{ $track->description }}
                                        </p>

                                        <!-- Informasi Tambahan / Catatan Petugas / Catatan Instansi -->
                                        @if($track->notes)
                                            <div class="p-3 bg-white rounded-xl border border-slate-200 text-xs text-slate-700 space-y-1">
                                                <div class="flex items-center gap-1.5 font-bold text-slate-800">
                                                    <i data-lucide="message-square" class="w-3.5 h-3.5 text-sky-600"></i>
                                                    <span>Catatan Petugas / Instansi:</span>
                                                </div>
                                                <p class="text-slate-600 whitespace-pre-line pl-5">{{ $track->notes }}</p>
                                            </div>
                                        @endif

                                        <!-- Terkait Dokumen -->
                                        @if($track->document)
                                            <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-sky-50/70 border border-sky-100 text-xs text-sky-900">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <i data-lucide="file-check" class="w-4 h-4 text-sky-600 shrink-0"></i>
                                                    <span class="truncate">Dokumen Terkait: <strong class="font-semibold">{{ $track->document->document_name ?: basename($track->document->file_path) }}</strong></span>
                                                    <span class="text-[10px] bg-sky-200 text-sky-800 px-2 py-0.5 rounded-md font-mono font-bold">v{{ $track->document->version ?? 1 }}</span>
                                                </div>
                                                <a href="{{ route('documents.current.download', $track->document->id) }}" class="text-sky-700 font-bold hover:underline shrink-0 text-xs flex items-center gap-1">
                                                    <i data-lucide="download" class="w-3 h-3"></i> Unduh
                                                </a>
                                            </div>
                                        @endif

                                        <!-- Footer Event Status -->
                                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] text-slate-400">
                                            <div class="flex items-center gap-1.5">
                                                <span>Status Tahap:</span>
                                                <span class="font-bold {{ $isCompleted ? 'text-emerald-700' : ($isInProgress ? 'text-sky-700' : 'text-slate-500') }}">
                                                    {{ $isCompleted ? 'Selesai' : ($isInProgress ? 'Sedang Berjalan' : 'Menunggu') }}
                                                </span>
                                            </div>
                                            @if($track->progress_percentage)
                                                <span class="font-bold text-slate-600">Progres: {{ $track->progress_percentage }}%</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-12 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                            <i data-lucide="history" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
                            <h4 class="text-sm font-bold text-corporate">Belum Ada Riwayat Pembaruan</h4>
                            <p class="text-xs text-slate-500 mt-1">Aktivitas pengerjaan proyek akan otomatis tercatat di sini seiring berjalannya tahapan perizinan.</p>
                        </div>
                    @endif
                </div>

                <!-- Alur Kerja Dokumen (Audit Trail) jika tersedia -->
                @if(isset($docLogs) && $docLogs->isNotEmpty())
                    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm">
                        <div class="flex items-center gap-2.5 pb-4 mb-5 border-b border-slate-100">
                            <div class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                                <i data-lucide="git-commit" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-corporate">Riwayat Verifikasi &amp; Alur Berkas</h3>
                                <p class="text-xs text-slate-500">Pencatatan audit log pergerakan berkas antara Klien, Officer, Legal, dan Instansi.</p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            @foreach($docLogs as $log)
                                @php $badge = $log->roleBadge(); @endphp
                                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-lg bg-slate-200/70 text-slate-700 flex items-center justify-center shrink-0 mt-0.5">
                                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2 mb-0.5">
                                                <span class="font-bold text-corporate">{{ $log->actionLabel() }}</span>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $badge['badge'] }}">
                                                    {{ $badge['label'] }}
                                                </span>
                                            </div>
                                            <p class="text-slate-600">
                                                Dokumen: <strong>{{ $log->document?->document_name ?? 'Berkas' }}</strong>
                                                @if($log->notes)
                                                    &bull; <span class="italic text-slate-500">"{{ $log->notes }}"</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-[11px] text-slate-400 font-medium shrink-0">
                                        {{ $log->created_at->format('d M Y, H:i') }} WIB
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
