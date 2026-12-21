<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumen &amp; Berkas Persyaratan - {{ $order->order_number }} - IzinYou</title>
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
                        <span class="text-sky-600 font-mono font-bold">{{ $order->order_number }}</span>
                    </div>
                    <h2 class="text-base sm:text-xl font-bold text-corporate">Proyek &amp; Dokumen</h2>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('klien.projects.index') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Kembali</span>
                </a>
                <button type="button" onclick="openUpdatesModal()" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-corporate rounded-xl text-xs font-bold flex items-center gap-1.5 transition shadow-2xs">
                    <i data-lucide="history" class="w-4 h-4 text-sky-600"></i>
                    <span>Riwayat Pembaruan</span>
                </button>
            </div>
        </header>

        @include('klien.partials.alerts')

        <!-- Content Area -->
        <div class="flex-1 p-4 sm:p-6 lg:p-8">
            <div class="max-w-6xl mx-auto space-y-4">

                <!-- Alert Hasil Layanan Resmi Jika Sudah Terbit (Compact) -->
                @if($order->hasIssuedServiceResult() && $serviceResult)
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs shadow-xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                <i data-lucide="award" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-emerald-900">Hasil Layanan Resmi Telah Diterbitkan</p>
                                <p class="text-emerald-700 text-[11px] truncate">
                                    {{ $serviceResult->result_title }}
                                    @if($serviceResult->result_number)
                                        &bull; No. SK: <strong class="font-mono">{{ $serviceResult->result_number }}</strong>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('klien.orders.results.download', ['order' => $order->id, 'result' => $serviceResult->id, 'mode' => 'inline']) }}" target="_blank" class="px-3 py-1.5 bg-white border border-emerald-300 text-emerald-800 rounded-lg text-xs font-bold hover:bg-emerald-50 transition">
                                Pratinjau
                            </a>
                            <a href="{{ route('klien.orders.results.download', ['order' => $order->id, 'result' => $serviceResult->id]) }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-bold transition flex items-center gap-1 shadow-xs">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span>Unduh SK</span>
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Section Utama: Dokumen & Berkas Persyaratan Perizinan -->
                <div class="space-y-4" id="dokumen">
                    @if(! $order->isCancelled() && ! $order->isPaymentVerified())
                        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs shadow-xs">
                            <div class="flex items-start gap-3">
                                <i data-lucide="lock" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="font-bold text-amber-900">Unggah Dokumen Terkunci — Menunggu Validasi Pembayaran</p>
                                    <p class="text-amber-800 mt-0.5">Anda belum dapat mengunggah dokumen persyaratan sebelum pembayaran selesai dan divalidasi oleh petugas kami.</p>
                                </div>
                            </div>
                            <a href="{{ route('klien.orders.show', $order->id) }}" class="px-3.5 py-2 bg-amber-600 hover:bg-amber-500 text-white rounded-xl text-xs font-bold shrink-0 text-center transition">
                                Lihat Pembayaran
                            </a>
                        </div>
                    @endif

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-200">
                        <div>
                            <h3 class="text-lg sm:text-xl font-bold text-corporate flex items-center gap-2">
                                <i data-lucide="folder-check" class="w-5 h-5 text-sky-600"></i>
                                Dokumen &amp; Berkas Persyaratan Perizinan
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">Kelola dokumen persyaratan dan upload versi terbaru jika diperlukan.</p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="px-3 py-1 bg-white border border-slate-200 rounded-full font-bold text-corporate">
                                {{ $requirements->count() }} Dokumen Persyaratan
                            </span>
                        </div>
                    </div>

                    <!-- Mini Status Chips -->
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-700 font-bold border border-emerald-100 flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            {{ $docStats['approved'] }} Lolos Pemeriksaan Dokumen
                        </span>
                        @if(($docStats['in_legal'] ?? 0) > 0)
                            <span class="px-2.5 py-1 rounded-xl bg-indigo-50 text-indigo-700 font-bold border border-indigo-100 flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                                {{ $docStats['in_legal'] }} Menunggu Persetujuan Legal
                            </span>
                        @endif
                        <span class="px-2.5 py-1 rounded-xl bg-amber-50 text-amber-700 font-bold border border-amber-100 flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            {{ $docStats['pending'] }} Menunggu Pemeriksaan
                        </span>
                        @if($docStats['rejected'] > 0)
                            <span class="px-2.5 py-1 rounded-xl bg-rose-50 text-rose-700 font-bold border border-rose-100 flex items-center gap-1">
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                {{ $docStats['rejected'] }} Perlu Revisi
                            </span>
                        @endif
                    </div>

                    <!-- Grid 3 Kolom Responsif: Desktop 3, Tablet 2, Mobile 1 -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        @forelse($requirements as $req)
                            @php
                                $doc = $docsByRequirement->get($req->id);
                            @endphp
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:border-sky-300 transition-all flex flex-col justify-between">
                                <div>
                                    <h4 class="text-xs sm:text-sm font-bold text-corporate leading-snug line-clamp-2" title="{{ $req->document_name }}">
                                        {{ $req->document_name }}
                                    </h4>
                                    <p class="text-[11px] text-slate-400 mt-1 flex items-center gap-1.5 flex-wrap">
                                        <span>{{ $req->document_type ?? 'Dokumen Legalitas' }}</span>
                                        <span>&bull;</span>
                                        <span class="{{ $req->is_mandatory ? 'text-slate-600 font-semibold' : 'text-slate-400' }}">
                                            {{ $req->is_mandatory ? 'Wajib' : 'Opsional' }}
                                        </span>
                                        @if($doc)
                                            <span>&bull;</span>
                                            <span class="font-mono text-sky-700 font-bold">v{{ $doc->version ?? 1 }}</span>
                                        @endif
                                    </p>

                                    <div class="mt-2.5">
                                        @if($doc)
                                            @php $cardMeta = $doc->customerStatusMeta(); @endphp
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $cardMeta['badge'] }}">
                                                @if(in_array($doc->status, ['approved', 'valid', 'disetujui_instansi']))
                                                    <i data-lucide="check" class="w-3 h-3"></i>
                                                @elseif(in_array($doc->status, ['rejected', 'perlu_revisi', 'tidak_valid']))
                                                    <i data-lucide="alert-circle" class="w-3 h-3"></i>
                                                @elseif($doc->isInLegalStage())
                                                    <i data-lucide="send" class="w-3 h-3"></i>
                                                @else
                                                    <i data-lucide="clock" class="w-3 h-3"></i>
                                                @endif
                                                {{ $cardMeta['label'] }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                                                Belum Diunggah
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 pt-2.5 border-t border-slate-100 mt-3">
                                    @php
                                        $canUploadDoc = ! $doc || in_array($doc->status, ['rejected', 'perlu_revisi', 'tidak_valid'], true);
                                    @endphp
                                    @if(! $order->isCancelled() && $order->status !== 'completed')
                                        @if($order->isPaymentVerified() && $canUploadDoc)
                                            <button type="button" onclick="openUploadModal('{{ $req->id }}')" class="flex-1 py-1.5 px-2.5 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center justify-center gap-1">
                                                <i data-lucide="upload" class="w-3.5 h-3.5"></i>
                                                <span>{{ $doc ? 'Upload Revisi' : 'Upload' }}</span>
                                            </button>
                                        @else
                                            <button type="button" disabled title="{{ ! $order->isPaymentVerified() ? 'Menunggu validasi pembayaran oleh petugas' : 'Dokumen sedang diperiksa atau sudah lolos pemeriksaan. Upload ulang hanya dibuka bila diminta revisi.' }}" class="flex-1 py-1.5 px-2.5 bg-slate-200 text-slate-400 rounded-xl text-xs font-bold cursor-not-allowed flex items-center justify-center gap-1">
                                                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                                <span>Upload</span>
                                            </button>
                                        @endif
                                    @endif
                                    <button type="button" onclick="openDocDetailModal('{{ $req->id }}')" class="flex-1 py-1.5 px-2.5 bg-slate-100 hover:bg-slate-200 text-corporate rounded-xl text-xs font-bold transition flex items-center justify-center gap-1">
                                        <i data-lucide="eye" class="w-3.5 h-3.5 text-slate-500"></i>
                                        <span>Detail</span>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full text-center py-10 bg-white rounded-2xl border border-dashed border-slate-200">
                                <i data-lucide="files" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
                                <h4 class="text-sm font-bold text-corporate">Tidak Ada Dokumen Persyaratan Khusus</h4>
                                <p class="text-xs text-slate-500 mt-1">Layanan ini tidak memerlukan dokumen persyaratan tambahan.</p>
                            </div>
                        @endforelse
                    </div>

                    <!-- Modals Detail Dokumen & Upload (Di luar grid agar layout rapi) -->
                    @foreach($requirements as $req)
                        @php
                            $doc = $docsByRequirement->get($req->id);
                        @endphp
                        <!-- Modal Detail Dokumen untuk Setiap Requirement -->
                        <div id="doc-detail-modal-{{ $req->id }}" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
                            <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto space-y-4">
                                <div class="flex items-start justify-between pb-3 border-b border-slate-100">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Detail Dokumen Persyaratan</span>
                                        <h3 class="text-base font-bold text-corporate mt-0.5">{{ $req->document_name }}</h3>
                                        <p class="text-xs text-slate-500">{{ $req->document_type ?? 'Dokumen Legalitas' }} &bull; {{ $req->is_mandatory ? 'Wajib' : 'Opsional' }}</p>
                                    </div>
                                    <button type="button" onclick="closeDocDetailModal('{{ $req->id }}')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
                                        <i data-lucide="x" class="w-5 h-5"></i>
                                    </button>
                                </div>

                                @if($doc)
                                    @php
                                        $custMeta = $doc->customerStatusMeta();
                                        $stages = $doc->verificationStages();
                                    @endphp
                                    <div class="flex items-start justify-between gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                                        <div class="space-y-1.5 flex-1">
                                            <span class="text-[11px] text-slate-400 block">Status Verifikasi</span>
                                            @foreach($stages as $stg)
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-[10px] font-semibold text-slate-500">{{ $stg['stage'] }}:</span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $stg['badge'] }}">
                                                        {{ $stg['label'] }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="text-right shrink-0">
                                            <span class="text-[11px] text-slate-400 block mb-0.5">Versi Aktif</span>
                                            <span class="font-mono text-xs font-bold text-sky-700 bg-sky-50 border border-sky-100 px-2.5 py-0.5 rounded-lg">v{{ $doc->version ?? 1 }}</span>
                                        </div>
                                    </div>

                                    <!-- Informasi Dokumen -->
                                    <div class="space-y-1.5 text-xs">
                                        <h4 class="font-bold text-corporate uppercase text-[11px] tracking-wider text-slate-400">Informasi Berkas</h4>
                                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 space-y-2">
                                            <div class="flex justify-between text-slate-600">
                                                <span>Nama File:</span>
                                                <strong class="text-corporate truncate max-w-[220px]" title="{{ $doc->original_filename ?: basename($doc->file_path) }}">{{ $doc->original_filename ?: basename($doc->file_path) }}</strong>
                                            </div>
                                            <div class="flex justify-between text-slate-600">
                                                <span>Ukuran File:</span>
                                                <strong class="text-corporate">{{ $doc->file_size ?: '-' }}</strong>
                                            </div>
                                            <div class="flex justify-between text-slate-600">
                                                <span>Tanggal Diunggah:</span>
                                                <strong class="text-corporate">{{ $doc->updated_at->format('d F Y, H:i') }} WIB</strong>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Catatan Petugas / Legal / Revisi -->
                                    @if($doc->notes || $doc->revision_note)
                                        <div class="p-3.5 rounded-2xl text-xs {{ in_array($doc->status, ['rejected', 'perlu_revisi']) ? 'bg-rose-50 border border-rose-200 text-rose-900' : 'bg-slate-50 border border-slate-200 text-slate-700' }} space-y-1">
                                            <div class="flex items-center gap-1.5 font-bold">
                                                <i data-lucide="message-square" class="w-4 h-4 {{ in_array($doc->status, ['rejected', 'perlu_revisi']) ? 'text-rose-600' : 'text-sky-600' }}"></i>
                                                <span>Catatan dari {{ $custMeta['note_from'] ?? 'Petugas' }}:</span>
                                            </div>
                                            <p class="whitespace-pre-line pl-5 text-[11px] leading-relaxed">{{ $custMeta['note'] ?? ($doc->notes ?: $doc->revision_note) }}</p>
                                        </div>
                                    @endif

                                    <!-- Riwayat Versi Dokumen -->
                                    @if($doc->versions && $doc->versions->isNotEmpty())
                                        <div class="space-y-1.5">
                                            <h4 class="font-bold text-corporate uppercase text-[11px] tracking-wider text-slate-400">Riwayat Versi Dokumen ({{ $doc->versions->count() }} Versi)</h4>
                                            <div class="space-y-2 max-h-40 overflow-y-auto pr-1 sidebar-scroll">
                                                @foreach($doc->versions as $ver)
                                                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                                        <div class="min-w-0 pr-2">
                                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                                <span class="font-mono font-bold text-[10px] px-1.5 py-0.5 rounded bg-slate-900 text-white">v{{ $ver->version_number }}</span>
                                                                <span class="font-semibold text-corporate truncate max-w-[150px]">{{ $ver->original_filename }}</span>
                                                            </div>
                                                            <span class="text-[10px] text-slate-400">{{ $ver->created_at->format('d M Y, H:i') }} &bull; {{ $ver->file_size ?: '-' }}</span>
                                                        </div>
                                                        <a href="{{ route('documents.version.download', ['version' => $ver->id, 'mode' => 'inline']) }}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 bg-sky-50 hover:bg-sky-100 text-sky-700 rounded-lg font-bold text-[11px] shrink-0 transition flex items-center gap-1">
                                                            <i data-lucide="eye" class="w-3 h-3"></i> Lihat
                                                        </a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Aksi Modal -->
                                    @php
                                        $canUploadRevisionInModal = in_array($doc->status, ['rejected', 'perlu_revisi', 'tidak_valid'], true);
                                    @endphp
                                    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-100">
                                        @if(! $order->isCancelled() && $order->status !== 'completed' && $order->isPaymentVerified() && $canUploadRevisionInModal)
                                            <button type="button" onclick="closeDocDetailModal('{{ $req->id }}'); openUploadModal('{{ $req->id }}');" class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 transition shadow-xs">
                                                <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                                                <span>Upload Versi Baru</span>
                                            </button>
                                        @elseif(! $order->isCancelled() && $order->status !== 'completed')
                                            <button type="button" disabled title="Upload ulang hanya dibuka jika petugas meminta revisi" class="px-4 py-2 bg-slate-200 text-slate-400 rounded-xl text-xs font-bold flex items-center gap-1.5 cursor-not-allowed">
                                                <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                                <span>Upload Versi Baru</span>
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <div class="py-6 text-center text-xs text-slate-500 space-y-3">
                                        <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center mx-auto">
                                            <i data-lucide="file-question" class="w-6 h-6"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-corporate text-sm">Dokumen Belum Pernah Diunggah</h4>
                                            <p class="text-slate-400 mt-1 max-w-xs mx-auto">Silakan unggah berkas persyaratan ini untuk diverifikasi oleh Document Officer.</p>
                                        </div>
                                        @if(! $order->isCancelled() && $order->status !== 'completed' && $order->isPaymentVerified())
                                            <button type="button" onclick="closeDocDetailModal('{{ $req->id }}'); openUploadModal('{{ $req->id }}');" class="px-4 py-2 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold inline-flex items-center gap-1.5 transition shadow-xs">
                                                <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                                                <span>Unggah Sekarang</span>
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Modal Upload Cepat untuk Setiap Requirement -->
                        <div id="upload-modal-{{ $req->id }}" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
                            <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4">
                                <div class="flex items-start justify-between pb-3 border-b border-slate-100">
                                    <div>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-sky-600">
                                            {{ $doc ? 'Unggah Versi Baru (v' . ($doc->version + 1) . ')' : 'Unggah Dokumen Persyaratan' }}
                                        </span>
                                        <h3 class="text-base font-bold text-corporate mt-0.5">{{ $req->document_name }}</h3>
                                    </div>
                                    <button type="button" onclick="closeUploadModal('{{ $req->id }}')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
                                        <i data-lucide="x" class="w-5 h-5"></i>
                                    </button>
                                </div>

                                <form action="{{ route('klien.projects.documents.upload', $order->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                                    @csrf
                                    <input type="hidden" name="service_requirement_id" value="{{ $req->id }}">
                                    <input type="hidden" name="redirect_to" value="{{ route('klien.projects.show', $order->id) }}#dokumen">

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Berkas Dokumen *</label>
                                        <input type="file" name="document_file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                               class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 border border-slate-200 rounded-xl bg-slate-50 p-1">
                                        <p class="text-[11px] text-slate-400 mt-1">Format: PDF, JPG, PNG, DOCX, XLSX (Maks. 5 MB)</p>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">
                                            Catatan / Keterangan {{ $doc && in_array($doc->status, ['rejected', 'perlu_revisi']) ? '(Wajib jika perbaikan revisi)' : '(Opsional)' }}
                                        </label>
                                        <input type="text" name="revision_note"
                                               {{ $doc && in_array($doc->status, ['rejected', 'perlu_revisi']) ? 'required' : '' }}
                                               placeholder="Misal: Nomor akta terlampir, lampiran legalitas terbaru..."
                                               class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-sky-500">
                                    </div>

                                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                                        <button type="button" onclick="closeUploadModal('{{ $req->id }}')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                            Batal
                                        </button>
                                        <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                                            <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                                            <span>{{ $doc ? 'Unggah Versi Baru' : 'Unggah Dokumen' }}</span>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();

        function openDocDetailModal(reqId) {
            const modal = document.getElementById('doc-detail-modal-' + reqId);
            if (modal) {
                modal.classList.remove('hidden');
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
        }

        function closeDocDetailModal(reqId) {
            const modal = document.getElementById('doc-detail-modal-' + reqId);
            if (modal) modal.classList.add('hidden');
        }

        function openUploadModal(reqId) {
            const modal = document.getElementById('upload-modal-' + reqId);
            if (modal) {
                modal.classList.remove('hidden');
                if (typeof lucide !== 'undefined') lucide.createIcons();
            }
        }

        function closeUploadModal(reqId) {
            const modal = document.getElementById('upload-modal-' + reqId);
            if (modal) modal.classList.add('hidden');
        }
    </script>

    <!-- Modal Riwayat Pembaruan & Aktivitas -->
    @include('klien.partials.updates-modal', ['trackings' => $order->trackings, 'order' => $order])
</body>
</html>
