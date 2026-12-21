<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Dokumen - {{ $document->document_name }} - IzinYou</title>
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
                    <div class="flex items-center gap-1.5 text-xs text-slate-400 mb-0.5">
                        <a href="{{ route('klien.dashboard') }}" class="hover:text-corporate">Dashboard</a>
                        <span>&bull;</span>
                        <a href="{{ route('klien.projects.index') }}" class="hover:text-corporate">Proyek &amp; Dokumen</a>
                        <span>&bull;</span>
                        <a href="{{ route('klien.projects.show', $order->id) }}" class="hover:text-corporate font-mono font-bold">{{ $order->order_number }}</a>
                        <span>&bull;</span>
                        <span class="text-sky-600 font-semibold truncate max-w-[150px]">{{ $document->document_name }}</span>
                    </div>
                    <h2 class="text-base sm:text-xl font-bold text-corporate">Detail Dokumen Persyaratan</h2>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('klien.projects.show', $order->id) }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-corporate rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Kembali ke Daftar Dokumen</span>
                </a>
            </div>
        </header>

        @include('klien.partials.alerts')

        <div class="flex-1 p-4 sm:p-8">
            <div class="max-w-3xl mx-auto space-y-6">

                @php $custMeta = $document->customerStatusMeta(); @endphp

                <!-- Card Utama Detail Dokumen -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 pb-4 border-b border-slate-100">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Dokumen Persyaratan</span>
                            <h3 class="text-lg sm:text-xl font-extrabold text-corporate mt-0.5">{{ $document->document_name }}</h3>
                            <p class="text-xs text-slate-500 mt-1">
                                Tipe: <strong class="text-slate-700">{{ $document->document_type ?? 'Persyaratan Teknis' }}</strong> &bull;
                                Layanan: <strong class="text-corporate">{{ $service?->name ?? 'Layanan' }}</strong>
                            </p>
                        </div>

                        <div class="flex flex-col sm:items-end gap-1.5 shrink-0">
                            @foreach($document->verificationStages() as $stg)
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[10px] text-slate-400 font-semibold">{{ $stg['stage'] }}:</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $stg['badge'] }}">
                                        {{ $stg['label'] }}
                                    </span>
                                </div>
                            @endforeach
                            <span class="text-xs font-mono font-bold text-sky-700">Versi Aktif: v{{ $document->version }}</span>
                        </div>
                    </div>

                    <!-- Informasi File Dokumen -->
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Informasi Berkas</h4>
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2.5 text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span>Nama File Asli:</span>
                                <strong class="text-corporate font-mono">{{ $document->original_filename ?: basename($document->file_path) }}</strong>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Ukuran File:</span>
                                <strong class="text-corporate">{{ $document->file_size ?: '-' }}</strong>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Tanggal Terakhir Diunggah:</span>
                                <strong class="text-corporate">{{ $document->updated_at->format('d F Y, H:i') }} WIB</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Petugas & Catatan Revisi -->
                    @if($document->notes || $document->revision_note)
                        <div class="p-4 rounded-2xl text-xs {{ in_array($document->status, ['rejected', 'perlu_revisi']) ? 'bg-rose-50 border border-rose-200 text-rose-900' : 'bg-slate-50 border border-slate-200 text-slate-700' }} space-y-1">
                            <div class="flex items-center gap-2 font-bold">
                                <i data-lucide="message-square" class="w-4 h-4 {{ in_array($document->status, ['rejected', 'perlu_revisi']) ? 'text-rose-600' : 'text-sky-600' }}"></i>
                                <span>Catatan dari {{ $custMeta['note_from'] ?? 'Petugas' }}:</span>
                            </div>
                            <p class="whitespace-pre-line pl-6 leading-relaxed">{{ $custMeta['note'] ?? ($document->notes ?: $document->revision_note) }}</p>
                        </div>
                    @endif

                    <!-- Riwayat Versi Dokumen -->
                    @if($document->versions && $document->versions->isNotEmpty())
                        <div class="space-y-2 pt-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Riwayat Versi Dokumen ({{ $document->versions->count() }} Versi)</h4>
                            <div class="space-y-2">
                                @foreach($document->versions as $ver)
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                        <div class="space-y-0.5">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-mono font-bold text-[10px] px-2 py-0.5 rounded bg-slate-900 text-white">v{{ $ver->version_number }}</span>
                                                <span class="font-bold text-corporate">{{ $ver->original_filename }}</span>
                                                <span class="text-slate-400">({{ $ver->file_size ?: '-' }})</span>
                                                @if($ver->version_number === $document->version)
                                                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-100">Versi Terbaru</span>
                                                @endif
                                            </div>
                                            <p class="text-[11px] text-slate-500">
                                                Diunggah: {{ $ver->created_at->format('d M Y, H:i') }} WIB
                                                @if($ver->revision_notes) &bull; Keterangan: "{{ $ver->revision_notes }}" @endif
                                            </p>
                                        </div>
                                        <a href="{{ route('documents.version.download', ['version' => $ver->id, 'mode' => 'inline']) }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold rounded-lg text-xs flex items-center gap-1.5 shrink-0 transition">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i> Lihat v{{ $ver->version_number }}
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Aksi Lihat Dokumen & Upload Versi Baru -->
                    <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <a href="{{ route('documents.current.download', ['document' => $document->id, 'mode' => 'inline']) }}" target="_blank" rel="noopener noreferrer" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-corporate rounded-xl text-xs font-bold flex items-center gap-2 transition">
                            <i data-lucide="eye" class="w-4 h-4 text-sky-600"></i>
                            <span>Lihat Dokumen (v{{ $document->version }})</span>
                        </a>

                        @if(! $order->isCancelled() && $order->status !== 'completed' && $order->isPaymentVerified())
                            <button type="button" onclick="document.getElementById('uploadNewVersionModal').classList.remove('hidden')" class="px-5 py-2.5 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold flex items-center gap-2 transition shadow-sm">
                                <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                                <span>Upload Versi Baru (v{{ $document->version + 1 }})</span>
                            </button>
                        @elseif(! $order->isCancelled() && $order->status !== 'completed')
                            <button type="button" disabled title="Menunggu validasi pembayaran oleh petugas" class="px-5 py-2.5 bg-slate-200 text-slate-400 rounded-xl text-xs font-bold flex items-center gap-2 cursor-not-allowed">
                                <i data-lucide="lock" class="w-4 h-4"></i>
                                <span>Upload Versi Baru (Terkunci)</span>
                            </button>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- Modal Upload Versi Baru -->
    <div id="uploadNewVersionModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 space-y-4">
            <div class="flex items-start justify-between pb-3 border-b border-slate-100">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-sky-600">Upload Versi Baru (v{{ $document->version + 1 }})</span>
                    <h3 class="text-base font-bold text-corporate mt-0.5">{{ $document->document_name }}</h3>
                </div>
                <button type="button" onclick="document.getElementById('uploadNewVersionModal').classList.add('hidden')" class="p-1 text-slate-400 hover:text-slate-600 rounded-lg">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form action="{{ route('klien.projects.documents.upload', $order->id) }}" method="POST" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <input type="hidden" name="service_requirement_id" value="{{ $document->service_requirement_id }}">
                <input type="hidden" name="redirect_to" value="{{ route('klien.projects.documents.show', ['order' => $order->id, 'document' => $document->id]) }}">

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Pilih File Baru *</label>
                    <input type="file" name="document_file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 border border-slate-200 rounded-xl bg-slate-50 p-1">
                    <p class="text-[11px] text-slate-400 mt-1">Format: PDF, JPG, PNG, DOCX, XLSX (Maks. 5 MB)</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">
                        Catatan Revisi {{ in_array($document->status, ['rejected', 'perlu_revisi']) ? '(Wajib jika perbaikan)' : '(Opsional)' }}
                    </label>
                    <input type="text" name="revision_note"
                           {{ in_array($document->status, ['rejected', 'perlu_revisi']) ? 'required' : '' }}
                           placeholder="Keterangan perbaikan atau perubahan..."
                           class="w-full px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-sky-500">
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="document.getElementById('uploadNewVersionModal').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                        <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                        <span>Unggah Versi Baru</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
