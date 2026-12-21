<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeriksaan Dokumen - IzinYou</title>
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
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-blue-600 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    @include('officer.partials.sidebar')

    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        <!-- Compact Header -->
        <header class="min-h-14 py-2 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between px-4 sm:px-6 shrink-0 sticky top-0 z-20 gap-2">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm sm:text-base font-bold text-corporate truncate">Pemeriksaan Dokumen</h2>
                    <span class="bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-bold px-2 py-0.5 rounded-full">Forensik Berkas</span>
                </div>
                <p class="text-[11px] text-slate-500 truncate">
                    Order: <strong class="text-corporate font-mono">{{ $document->order?->order_number ?? '-' }}</strong> &bull;
                    {{ $document->order?->resolvedService()?->name ?? 'Perizinan' }}
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @include('partials.notification-dropdown')
                @if($document->order?->user_id)
                    <a href="{{ route('officer.documents.client', $document->order->user_id) }}" class="px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-bold flex items-center gap-1 transition">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        <span>Kembali</span>
                    </a>
                @else
                    <a href="{{ route('officer.documents') }}" class="px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-bold flex items-center gap-1 transition">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        <span>Kembali</span>
                    </a>
                @endif
            </div>
        </header>

        @include('officer.partials.alerts')

        <!-- Compact 1-Frame Content -->
        <div class="flex-1 p-4 space-y-3">
            @php
                $auth = $document->authenticity;
                $fileInfo = $auth['file_info'] ?? [];
                $docMeta = $document->statusMeta();
                $stages = $document->verificationStages();
            @endphp

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 items-start">

                <!-- KOLOM KIRI (8/12): RINGKASAN + AUDIT + VERSI -->
                <div class="lg:col-span-8 space-y-3">

                    <!-- 1. Ringkasan Dokumen & Klien + Tombol Lihat Dokumen -->
                    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 pb-2.5 border-b border-slate-100">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 class="text-sm font-extrabold text-corporate">
                                        {{ $document->document_name ?: ($document->requirement?->document_name ?: 'Dokumen Persyaratan') }}
                                    </h3>
                                    @if($document->requirement?->is_mandatory ?? true)
                                        <span class="bg-rose-50 text-rose-700 border border-rose-200 text-[9px] font-bold px-1.5 py-0.5 rounded">Wajib</span>
                                    @else
                                        <span class="bg-slate-100 text-slate-600 text-[9px] font-medium px-1.5 py-0.5 rounded">Opsional</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Kategori: <strong class="text-slate-700">{{ $document->document_type ?: ($document->requirement?->document_type ?: 'Persyaratan Teknis') }}</strong>
                                </p>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 flex-wrap">
                                <span class="bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-mono font-bold px-2 py-0.5 rounded-lg">
                                    v{{ $document->version ?? 1 }}
                                </span>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-lg border {{ $docMeta['badge'] }}">
                                    {{ $docMeta['label'] }}
                                </span>
                            </div>
                        </div>

                        <!-- Metadata Compact + Lihat Berkas -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-[11px]">
                            <div>
                                <span class="text-slate-400 block text-[10px]">Mitra Klien</span>
                                <strong class="text-corporate">{{ $document->order?->user?->name ?? '-' }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">Perusahaan</span>
                                <strong class="text-corporate">{{ $document->order?->user?->company_name ?? '-' }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">File Asli</span>
                                <span class="font-mono text-corporate truncate block" title="{{ $fileInfo['original_name'] ?? '-' }}">{{ $fileInfo['original_name'] ?? '-' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">Ukuran &amp; Format</span>
                                <strong class="text-corporate">{{ $fileInfo['file_size'] ?? '0 B' }} ({{ ($fileInfo['is_pdf'] ?? false) ? 'PDF' : (($fileInfo['is_image'] ?? false) ? 'Image' : 'Dokumen') }})</strong>
                            </div>
                        </div>

                        <!-- Status Verifikasi Tahapan (Menampilkan 2 tahap bila sudah ke Legal) -->
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2 text-[10px]">
                                @foreach($stages as $stg)
                                    <span class="inline-flex items-center gap-1">
                                        <span class="text-slate-500 font-semibold">{{ $stg['stage'] }}:</span>
                                        <span class="px-2 py-0.5 rounded-full font-bold border {{ $stg['badge'] }}">{{ $stg['label'] }}</span>
                                    </span>
                                @endforeach
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <a href="{{ route('officer.documents.download', ['id' => $document->id, 'mode' => 'inline', 'v' => $document->version ?? 1]) }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-[11px] font-bold inline-flex items-center gap-1 transition" title="Lihat versi terbaru">
                                    <i data-lucide="eye" class="w-3 h-3"></i>
                                    <span>Lihat Berkas (v{{ $document->version ?? 1 }})</span>
                                </a>
                                <a href="{{ route('officer.documents.download', $document->id) }}" title="Unduh versi terbaru" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-bold inline-flex items-center gap-1 transition">
                                    <i data-lucide="download" class="w-3 h-3 text-blue-600"></i>
                                    <span>Unduh v{{ $document->version ?? 1 }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Audit Trail & Riwayat Versi (Side-by-side compact agar muat 1 frame) -->
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
                        <!-- Audit Trail -->
                        <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-xs">
                            <div class="flex items-center justify-between mb-2 pb-2 border-b border-slate-100">
                                <h4 class="font-bold text-corporate text-xs flex items-center gap-1.5">
                                    <i data-lucide="git-commit" class="w-3.5 h-3.5 text-indigo-600"></i>
                                    <span>Audit Trail Berkas</span>
                                </h4>
                                <span class="text-[10px] text-slate-400">{{ $document->workflowLogs->count() }} log</span>
                            </div>

                            <div class="space-y-1.5 max-h-56 overflow-y-auto pr-1 sidebar-scroll">
                                @forelse($document->workflowLogs as $log)
                                    @php $roleMeta = $log->roleBadge(); @endphp
                                    <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200/60 text-[11px] space-y-1">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-bold border shrink-0 {{ $roleMeta['badge'] }}">{{ $roleMeta['label'] }}</span>
                                                <strong class="text-corporate truncate">{{ $log->actionLabel() }}</strong>
                                            </div>
                                            <span class="text-[9px] text-slate-400 shrink-0">{{ \Carbon\Carbon::parse($log->created_at)->translatedFormat('d M, H:i') }}</span>
                                        </div>
                                        @if($log->notes)
                                            <p class="text-[10px] text-slate-600 italic leading-snug line-clamp-2" title="{{ $log->notes }}">"{{ $log->notes }}"</p>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-[11px] text-slate-400 py-3 text-center">Belum ada riwayat audit.</p>
                                @endforelse
                            </div>
                        </div>

                        <!-- Riwayat Versi -->
                        <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-xs">
                            <div class="flex items-center justify-between mb-2 pb-2 border-b border-slate-100">
                                <h4 class="font-bold text-corporate text-xs flex items-center gap-1.5">
                                    <i data-lucide="history" class="w-3.5 h-3.5 text-blue-600"></i>
                                    <span>Riwayat Versi</span>
                                </h4>
                                <span class="text-[10px] text-slate-400">{{ $document->versions->count() }} versi</span>
                            </div>

                            <div class="space-y-1.5 max-h-56 overflow-y-auto pr-1 sidebar-scroll">
                                @forelse($document->versions as $v)
                                    @php $isLatestVersion = (int) $v->version_number === (int) ($document->version ?? 1); @endphp
                                    <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200/60 flex items-center justify-between gap-2 text-[11px]">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-mono font-bold text-[10px] px-1.5 py-0.5 rounded {{ $isLatestVersion ? 'bg-blue-600 text-white' : 'bg-slate-700 text-white' }}">v{{ $v->version_number }}</span>
                                                <span class="font-mono text-slate-700 truncate max-w-[140px]" title="{{ $v->original_filename }}">{{ $v->original_filename }}</span>
                                            </div>
                                            <p class="text-[10px] text-slate-400 mt-0.5">
                                                {{ \Carbon\Carbon::parse($v->created_at)->translatedFormat('d M Y, H:i') }} &bull;
                                                @if(in_array($v->review_status, ['approved', 'valid']))
                                                    <span class="text-emerald-600 font-bold">Lolos Pemeriksaan</span>
                                                @elseif(in_array($v->review_status, ['rejected', 'perlu_revisi']))
                                                    <span class="text-rose-600 font-bold">Perlu Revisi</span>
                                                @elseif($v->review_status === 'diteruskan_ke_legal')
                                                    <span class="text-indigo-600 font-bold">Di Bagian Legal</span>
                                                @else
                                                    <span class="text-amber-600 font-bold">Menunggu</span>
                                                @endif
                                            </p>
                                        </div>
                                        @if($isLatestVersion)
                                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-blue-50 text-blue-700 border border-blue-200 shrink-0">Terbaru</span>
                                        @else
                                            <a href="{{ route('officer.documents.download-version', ['id' => $document->id, 'versionId' => $v->id, 'mode' => 'inline']) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-bold rounded-lg text-[10px] shrink-0 transition" title="Lihat versi lama untuk perbandingan (tidak dapat diunduh)">
                                                <i data-lucide="eye" class="w-3 h-3 text-slate-500"></i>
                                                <span>Lihat</span>
                                            </a>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-[11px] text-slate-400 py-3 text-center">Belum ada riwayat versi.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN (4/12): AKSI & KEPUTUSAN -->
                <div class="lg:col-span-4 space-y-3">

                    @if($document->canBeForwardedToLegal())
                        <div class="bg-gradient-to-br from-indigo-50 to-blue-50 rounded-2xl p-3.5 border border-indigo-200 shadow-xs space-y-2">
                            <h4 class="font-bold text-xs text-indigo-900 flex items-center gap-1.5">
                                <i data-lucide="send" class="w-3.5 h-3.5 text-indigo-600"></i>
                                <span>Teruskan ke Tim Legal</span>
                            </h4>
                            <p class="text-[11px] text-indigo-800 leading-snug">
                                Dokumen <strong>Lolos Pemeriksaan Dokumen</strong>. Teruskan ke Bagian Legal untuk persetujuan &amp; pengajuan ke instansi.
                            </p>
                            <form action="{{ route('officer.documents.forward-legal', $document->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="notes" value="Berkas telah lolos pemeriksaan dokumen oleh Dokumen &amp; Officer dan siap diproses ke instansi.">
                                <button type="submit" class="w-full py-2 px-3 bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs rounded-xl shadow-sm transition flex items-center justify-center gap-1.5">
                                    <i data-lucide="arrow-right-circle" class="w-3.5 h-3.5"></i>
                                    <span>Teruskan ke Bagian Legal</span>
                                </button>
                            </form>
                        </div>
                    @elseif($document->status === 'diteruskan_ke_legal')
                        <div class="bg-indigo-50 rounded-2xl p-3.5 border border-indigo-200 text-[11px] text-indigo-900 space-y-0.5">
                            <div class="flex items-center gap-1.5 font-bold text-indigo-800">
                                <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-indigo-600"></i>
                                <span>Menunggu Persetujuan Legal</span>
                            </div>
                            <p class="text-indigo-700">Diserahkan ke Legal pada {{ $document->forwarded_to_legal_at ? \Carbon\Carbon::parse($document->forwarded_to_legal_at)->translatedFormat('d M Y, H:i') : '-' }} WIB.</p>
                        </div>
                    @endif

                    @if($document->status === 'ditolak_instansi' || ($document->status === 'rejected' && $document->instansi_notes))
                        <div class="bg-rose-50 rounded-2xl p-3.5 border border-rose-200 shadow-xs space-y-2">
                            <h4 class="font-bold text-xs text-rose-900 flex items-center gap-1.5">
                                <i data-lucide="alert-octagon" class="w-3.5 h-3.5 text-rose-600"></i>
                                <span>Penolakan Instansi via Legal</span>
                            </h4>
                            <p class="p-2 bg-white rounded-lg border border-rose-100 text-[11px] text-rose-800 italic">{{ $document->instansi_notes ?: $document->notes }}</p>
                            <form action="{{ route('officer.documents.forward-rejection-client', $document->id) }}" method="POST" class="space-y-2">
                                @csrf
                                <textarea name="notes" rows="2" required placeholder="Arahan perbaikan untuk Pelanggan..." class="w-full text-[11px] p-2 bg-white border border-rose-200 rounded-lg focus:outline-none focus:border-rose-500">{{ $document->instansi_notes ?: '' }}</textarea>
                                <button type="submit" class="w-full py-2 bg-rose-600 hover:bg-rose-500 text-white font-bold text-[11px] rounded-xl transition flex items-center justify-center gap-1.5">
                                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                    <span>Kirim Instruksi ke Pelanggan</span>
                                </button>
                            </form>
                        </div>
                    @endif

                    <!-- Keputusan Verifikasi -->
                    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
                        <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
                            <div class="w-7 h-7 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                                <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i>
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-bold text-corporate text-xs truncate">Keputusan Verifikasi</h4>
                                <p class="text-[10px] text-slate-400">Dokumen &amp; Officer</p>
                            </div>
                        </div>

                        @if(in_array($document->status, ['approved', 'valid', 'diteruskan_ke_legal', 'menunggu_proses_legal', 'diproses_ke_instansi', 'menunggu_hasil_instansi', 'disetujui_instansi']))
                            <div class="space-y-2 text-[11px]">
                                <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 space-y-0.5">
                                    <div class="flex items-center gap-1.5 font-bold text-emerald-800">
                                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600"></i>
                                        <span>Lolos Pemeriksaan Dokumen</span>
                                    </div>
                                    <p class="text-[10px] text-emerald-700">Status saat ini: <strong>{{ $document->statusLabel() }}</strong></p>
                                </div>
                                @if($document->notes)
                                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                        <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Catatan</span>
                                        <p class="text-slate-700 text-[11px] leading-snug">{{ $document->notes }}</p>
                                    </div>
                                @endif
                            </div>
                        @elseif(in_array($document->status, ['rejected', 'perlu_revisi', 'tidak_valid']))
                            <div class="space-y-2 text-[11px]">
                                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 space-y-0.5">
                                    <div class="flex items-center gap-1.5 font-bold text-rose-800">
                                        <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-rose-600"></i>
                                        <span>Menunggu Revisi Pelanggan</span>
                                    </div>
                                    <p class="text-[10px] text-rose-700">Keputusan <strong>Perlu Revisi</strong> telah dikirim. Opsi <strong>Sesuai</strong> disembunyikan hingga pelanggan mengunggah versi baru.</p>
                                </div>
                                @if($document->revision_note || $document->notes)
                                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                        <span class="text-[9px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Catatan Revisi</span>
                                        <p class="text-slate-700 text-[11px] leading-snug">{{ $document->revision_note ?: $document->notes }}</p>
                                    </div>
                                @endif
                            </div>
                        @else
                            <form action="{{ route('officer.documents.verify', $document->id) }}" method="POST" class="space-y-3">
                                @csrf
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1.5">Keputusan Status:</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="flex items-center gap-1.5 p-2 border border-slate-200 rounded-xl cursor-pointer hover:bg-emerald-50/50 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/30">
                                            <input type="radio" name="status" value="approved" {{ in_array($document->status, ['approved', 'valid']) ? 'checked' : '' }} class="text-emerald-600 focus:ring-emerald-500">
                                            <span class="text-[11px] font-bold text-emerald-800">Sesuai</span>
                                        </label>
                                        <label class="flex items-center gap-1.5 p-2 border border-slate-200 rounded-xl cursor-pointer hover:bg-rose-50/50 has-[:checked]:border-rose-500 has-[:checked]:bg-rose-50/30">
                                            <input type="radio" name="status" value="rejected" {{ in_array($document->status, ['rejected', 'perlu_revisi']) ? 'checked' : '' }} class="text-rose-600 focus:ring-rose-500">
                                            <span class="text-[11px] font-bold text-rose-800">Perlu Revisi</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="flex flex-wrap gap-1 text-[10px]">
                                    <button type="button" onclick="insertNote('Stempel cap instansi buram. Mohon unggah scan asli berwarna.')" class="px-2 py-0.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded transition">Stempel Buram</button>
                                    <button type="button" onclick="insertNote('Dokumen tidak terbaca atau terpotong.')" class="px-2 py-0.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded transition">Tidak Terbaca</button>
                                    <button type="button" onclick="insertNote('Lampiran persyaratan belum lengkap.')" class="px-2 py-0.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded transition">Lampiran Kurang</button>
                                </div>

                                <div>
                                    <textarea id="officerNotes" name="notes" rows="2" placeholder="Catatan pemeriksaan / instruksi untuk pelanggan..." class="w-full text-[11px] p-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">{{ old('notes', '') }}</textarea>
                                </div>

                                <button type="submit" class="w-full py-2.5 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow-sm transition flex items-center justify-center gap-1.5">
                                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                                    <span>Simpan Keputusan</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        lucide.createIcons();

        function insertNote(text) {
            const textarea = document.getElementById('officerNotes');
            if (!textarea) return;
            textarea.value = textarea.value ? (textarea.value + '\n- ' + text) : ('- ' + text);
        }
    </script>
</body>
</html>
