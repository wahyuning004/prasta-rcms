<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $isPureLegal ? 'Formulir Penerbitan Dokumen Hasil Layanan' : 'Pembaruan Dokumen Hasil Layanan' }} – {{ $order->order_number }} - IzinYou</title>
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

@php
    $hasGovRevisionNote = $serviceResult && str_contains($serviceResult->notes ?? '', '[Catatan Instansi via Legal ke Dokumen]');
    $hasLegalResultFile = $serviceResult && !empty($serviceResult->file_path);
    $hasLegalResultNumber = $serviceResult && !empty($serviceResult->result_number);
    // Syarat ketat status Issued: dokumen resmi memang sudah diterbitkan instansi dan hasil resminya sudah diterima oleh Legal
    $isResultReadyToIssue = $isDocsApproved && $hasLegalResultFile && $hasLegalResultNumber && !$hasGovRevisionNote;

    // Alur Status Sisi Dokumen:
    // Draft -> Berkas Divalidasi -> Perlu Revisi -> Menunggu Proses Legal -> Hasil Diterima dari Legal -> Diteruskan ke Pelanggan -> Selesai
    $docActiveStep = 1; // Draft
    if ($serviceResult && in_array($serviceResult->status, ['issued', 'revised'], true)) {
        $docActiveStep = 6; // Diteruskan ke Pelanggan / Selesai
    } elseif ($hasLegalResultFile && !$hasGovRevisionNote) {
        $docActiveStep = 5; // Hasil Diterima dari Legal
    } elseif ($hasGovRevisionNote || $order->documents->where('status', 'rejected')->isNotEmpty()) {
        $docActiveStep = 3; // Perlu Revisi
    } elseif ($isDocsApproved) {
        $docActiveStep = 4; // Menunggu Proses Legal
    } elseif ($order->documents->where('status', 'approved')->isNotEmpty()) {
        $docActiveStep = 2; // Berkas Divalidasi
    }

    // Alur Proses Sisi Legal:
    // Diterima dari Dokumen -> Diproses ke Pemerintah/Instansi -> Menunggu Hasil -> Revisi/Penolakan Instansi ATAU Hasil Resmi Terbit
    $legalActiveStep = 1; // Diterima dari Dokumen
    if ($hasLegalResultFile && !$hasGovRevisionNote) {
        $legalActiveStep = 4; // Hasil Resmi Terbit
    } elseif ($hasGovRevisionNote) {
        $legalActiveStep = 3.5; // Revisi/Penolakan Instansi
    } elseif ($order->current_stage === 'Diproses ke Pemerintah/Instansi' || $order->progress_percentage >= 70) {
        $legalActiveStep = 3; // Menunggu Hasil
    } elseif ($isDocsApproved) {
        $legalActiveStep = 2; // Diproses ke Pemerintah/Instansi
    }
@endphp

@if($isPureLegal)
    <!-- ========================================================================= -->
    <!-- HALAMAN LEGAL & COMPLIANCE: "Formulir Penerbitan Dokumen Hasil Layanan"     -->
    <!-- Peran: Mengurus proses ke Pemerintah/Instansi & menerima hasil resmi       -->
    <!-- Alur: Instansi -> LEGAL -> DOKUMEN -> PELANGGAN (Tidak langsung ke Klien)   -->
    <!-- ========================================================================= -->

    <!-- Dark Sidebar Legal Specialist -->
    <aside class="w-72 bg-corporate text-slate-300 flex flex-col h-full shrink-0 shadow-2xl relative z-20 border-r border-slate-800">
        <!-- Logo Header (PRASTA SOLUSI INDONESIA) -->
        <div class="h-20 flex items-center px-6 border-b border-slate-800 gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-900 flex items-center justify-center shadow-inner flex-shrink-0 border border-slate-700 p-1">
                <img src="{{ asset('images/logo-symbol-transparent.png') }}" alt="Prasta Solusi" class="w-8 h-auto object-contain">
            </div>
            <div>
                <h1 class="font-extrabold text-white text-base leading-tight">PRASTA SOLUSI</h1>
                <p class="text-[10px] text-sky-400 font-semibold tracking-widest uppercase">Legal Specialist Panel</p>
            </div>
        </div>

        <!-- Menu Navigation -->
        <div class="flex-1 overflow-y-auto sidebar-scroll py-6 px-4">
            <p class="px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-4">Divisi Legalitas &amp; Regulasi</p>

            <nav class="space-y-1.5">
                <a href="{{ route('legal.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl group transition-all font-medium text-sm">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    <span>Dashboard Legalitas</span>
                </a>

                <a href="{{ route('legal.dashboard') }}#antrean-berkas" class="flex items-center justify-between px-3 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-xl group transition-all font-medium text-sm">
                    <div class="flex items-center gap-3">
                        <i data-lucide="file-check-2" class="w-5 h-5"></i>
                        <span>Kajian Berkas Klien</span>
                    </div>
                </a>

                <a href="{{ route('legal.dashboard') }}#tracking-update" class="flex items-center gap-3 px-3 py-2.5 bg-sky-600/15 text-sky-400 rounded-xl group transition-all font-medium text-sm">
                    <i data-lucide="file-plus-2" class="w-5 h-5"></i>
                    <span>Formulir Penerbitan Hasil</span>
                </a>

                <div class="pt-6">
                    <div class="p-4 rounded-2xl bg-gradient-to-br from-slate-800 to-slate-900 border border-slate-700/60 space-y-2">
                        <div class="flex items-center gap-2 text-sky-400 text-xs font-bold">
                            <i data-lucide="shield" class="w-4 h-4"></i>
                            <span>SOP Jalur Regulasi</span>
                        </div>
                        <p class="text-[11px] text-slate-400 leading-relaxed">
                            Hasil resmi instansi diserahkan kepada <strong>Bagian Dokumen</strong>. Bagian Dokumen yang akan meneruskan dokumen kepada Pelanggan.
                        </p>
                    </div>
                </div>
            </nav>
        </div>

        <!-- User Profile (Bottom) -->
        <div class="p-4 border-t border-slate-800">
            <div class="flex items-center gap-3 p-2.5 rounded-xl bg-slate-800/60 border border-slate-700/80">
                <div class="w-10 h-10 rounded-full bg-sky-900/60 text-sky-300 border border-sky-500/30 flex items-center justify-center font-bold">
                    {{ strtoupper(substr($user->name ?? 'L', 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-white truncate">{{ $user->name }}</p>
                    <p class="text-[11px] text-sky-400 truncate flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-sky-400 inline-block"></span>
                        Legal &amp; Compliance
                    </p>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" title="Keluar / Logout" class="text-slate-400 hover:text-rose-400 p-1.5 rounded-lg hover:bg-slate-700 transition-colors">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Area Legal -->
    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50/60">
        <!-- Header Legal -->
        <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0 relative z-10">
            <div class="flex items-center gap-4">
                <a href="{{ route('legal.dashboard') }}" class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition" title="Kembali ke Dashboard Legalitas">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-bold text-corporate">Formulir Penerbitan Dokumen Hasil Layanan</h2>
                        <span class="bg-sky-100 text-sky-800 text-[11px] font-bold px-2.5 py-0.5 rounded-full">Proses Instansi Pemerintah &amp; Penyerahan ke Dokumen</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pesanan: <span class="font-mono font-bold text-corporate">{{ $order->order_number }}</span> &bull;
                        Klien: <strong class="text-corporate">{{ $order->user?->company_name ?? $order->user?->name }}</strong> &bull;
                        Layanan: <strong class="text-corporate">{{ $service?->name ?? 'Layanan Perizinan' }}</strong>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @include('partials.notification-dropdown')
                <span class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 bg-sky-50 border border-sky-200 text-sky-800 rounded-xl text-xs font-semibold">
                    <i data-lucide="scale" class="w-3.5 h-3.5 text-sky-600"></i>
                    <span>Legal &amp; Regulatory Specialist</span>
                </span>
                <a href="{{ route('legal.dashboard') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    <span>Dashboard Legal</span>
                </a>
            </div>
        </header>

        <!-- Flash Messages -->
        @include('officer.partials.alerts')

        <!-- Scrollable Content Legal -->
        <div class="flex-1 overflow-y-auto p-8 space-y-6 sidebar-scroll">

            <!-- Banner Alur Tugas Legal -->
            <div class="bg-white rounded-3xl p-6 border border-sky-100 shadow-sm relative overflow-hidden">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-700 flex items-center justify-center shrink-0 border border-sky-200">
                        <i data-lucide="scale" class="w-6 h-6"></i>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-corporate text-sm">Divisi Legal &amp; Compliance – Pengurusan Instansi Pemerintah</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800">Alur: Instansi &rarr; Legal &rarr; Dokumen &rarr; Pelanggan</span>
                        </div>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                            Sebagai Tim Legal, Anda bertugas <strong>mengurus proses kepada pemerintah/instansi dan menerima hasil resmi dari pemerintah/instansi</strong>. Tim Legal tidak berkomunikasi langsung dengan Pelanggan. Jika pemerintah/instansi menerbitkan dokumen resmi, isi nomor registrasi/SK, upload hasil resmi, dan kirimkan ke <strong>Bagian Dokumen</strong>. Jika pemerintah/instansi meminta revisi atau menolak, kirimkan informasi tersebut hanya kepada <strong>Bagian Dokumen</strong>.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Pipeline Alur Proses Legal -->
            <div class="bg-white rounded-3xl p-5 border border-sky-100 shadow-sm">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-3">Alur Proses Legal &amp; Compliance</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-center text-xs">
                    <div class="p-2.5 rounded-xl border {{ $legalActiveStep >= 1 ? 'bg-sky-50/80 border-sky-200 text-sky-900 font-bold' : 'bg-slate-50 border-slate-100 text-slate-400' }}">
                        <span class="block text-[10px] text-slate-400 mb-0.5">Langkah 1</span>
                        Diterima dari Dokumen
                    </div>
                    <div class="p-2.5 rounded-xl border {{ $legalActiveStep >= 2 ? 'bg-sky-50/80 border-sky-200 text-sky-900 font-bold' : 'bg-slate-50 border-slate-100 text-slate-400' }}">
                        <span class="block text-[10px] text-slate-400 mb-0.5">Langkah 2</span>
                        Diproses ke Pemerintah/Instansi
                    </div>
                    <div class="p-2.5 rounded-xl border {{ $legalActiveStep >= 3 ? 'bg-sky-50/80 border-sky-200 text-sky-900 font-bold' : 'bg-slate-50 border-slate-100 text-slate-400' }}">
                        <span class="block text-[10px] text-slate-400 mb-0.5">Langkah 3</span>
                        Menunggu Hasil
                    </div>
                    <div class="p-2.5 rounded-xl border {{ $legalActiveStep >= 4 ? 'bg-emerald-600 text-white font-bold' : ($legalActiveStep == 3.5 ? 'bg-amber-500 text-white font-bold' : 'bg-slate-50 border-slate-100 text-slate-400') }}">
                        <span class="block text-[10px] {{ $legalActiveStep >= 3.5 ? 'text-white/80' : 'text-slate-400' }} mb-0.5">Keputusan Instansi</span>
                        {{ $legalActiveStep == 3.5 ? 'Revisi/Penolakan Instansi' : 'Hasil Resmi Terbit' }}
                    </div>
                </div>
            </div>

            <!-- 1. TABEL BERKAS PERSYARATAN YANG LOLOS VALIDASI BAGIAN DOKUMEN -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <i data-lucide="folder-check" class="w-5 h-5 text-sky-600"></i>
                        <h3 class="text-sm font-bold text-corporate">Berkas Persyaratan yang Telah Lolos Validasi Bagian Dokumen</h3>
                    </div>
                    <span class="text-xs text-slate-400">Modal Dokumen untuk Diproses ke Kementerian / Instansi Pemerintah</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-slate-400 font-semibold uppercase tracking-wider border-b border-slate-100">
                                <th class="py-2.5 px-4">Nama Dokumen Persyaratan</th>
                                <th class="py-2.5 px-4">Sifat</th>
                                <th class="py-2.5 px-4">Status Validasi Dokumen</th>
                                <th class="py-2.5 px-4">Kesiapan Berkas Pengajuan</th>
                                <th class="py-2.5 px-4">Unduh untuk Instansi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($allRequirements as $req)
                                @php
                                    $clientDoc = $docsByRequirement->get($req->id);
                                @endphp
                                <tr class="hover:bg-slate-50/50">
                                    <td class="py-3 px-4 font-bold text-corporate">
                                        {{ $req->document_name }}
                                        <span class="block text-[11px] text-slate-400 font-normal">{{ $req->document_type ?? 'Persyaratan Teknis' }}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($req->is_mandatory)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Wajib</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600">Opsional</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($clientDoc && $clientDoc->status === 'approved')
                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                                                <i data-lucide="check" class="w-3 h-3"></i> Lolos Validasi Dokumen
                                            </span>
                                        @elseif($clientDoc && $clientDoc->status === 'rejected')
                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded-full border border-rose-200">
                                                <i data-lucide="x" class="w-3 h-3"></i> Perlu Revisi
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">
                                                <i data-lucide="clock" class="w-3 h-3"></i> Belum Selesai Diverifikasi
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($clientDoc && !empty($clientDoc->file_path))
                                            <span class="text-emerald-700 font-semibold flex items-center gap-1">
                                                <i data-lucide="file-check" class="w-3.5 h-3.5"></i> Siap Diajukan ({{ $clientDoc->file_size ?: 'Ada' }})
                                            </span>
                                        @else
                                            <span class="text-slate-400 italic">Belum Tersedia</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($clientDoc && !empty($clientDoc->file_path))
                                            <a href="{{ route('documents.current.download', $clientDoc->id) }}" class="inline-flex items-center gap-1 text-sky-600 hover:text-sky-800 font-semibold">
                                                <i data-lucide="download" class="w-3 h-3"></i> Unduh File
                                            </a>
                                        @else
                                            <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-4 text-center text-slate-400 italic">
                                        Tidak ada daftar berkas khusus untuk layanan ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2. HASIL RESMI DARI INSTANSI YANG SAAT INI TERSIMPAN (JIKA SUDAH PERNAH DIUNGGAH) -->
            @if($serviceResult)
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <i data-lucide="award" class="w-5 h-5 text-sky-600"></i>
                            <h3 class="text-sm font-bold text-corporate">Hasil Resmi / Keputusan Instansi Terakhir</h3>
                        </div>
                        <span class="px-3 py-1 rounded-xl text-xs {{ $serviceResult->statusBadge() }}">
                            {{ $serviceResult->statusLabel() }} (Diserahkan ke Dokumen)
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 rounded-2xl bg-sky-50/40 border border-sky-100">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Judul Dokumen Resmi</span>
                            <p class="font-bold text-corporate text-sm mt-0.5">{{ $serviceResult->result_title }}</p>
                            <span class="inline-block mt-1 text-[11px] font-semibold text-slate-600 bg-white px-2 py-0.5 rounded border border-slate-200">
                                {{ $serviceResult->result_type ?: 'Dokumen Resmi' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Nomor SK / Registrasi Resmi</span>
                            <p class="font-mono font-bold text-sky-700 text-sm mt-0.5">{{ $serviceResult->result_number ?: '-' }}</p>
                            <span class="text-[11px] text-slate-400 block mt-1">Dicatat dari instansi terkait</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Berkas Hasil Instansi</span>
                            @if(!empty($serviceResult->file_path))
                                <a href="{{ route('officer.projects.results.download', $serviceResult->id) }}" class="mt-1 px-3 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-bold inline-flex items-center gap-1.5 shadow-sm transition">
                                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                    <span>Unduh Berkas Resmi ({{ $serviceResult->original_filename }})</span>
                                </a>
                            @else
                                <span class="text-xs text-amber-600 font-semibold italic mt-1 block">Berkas belum diunggah</span>
                            @endif
                        </div>
                    </div>

                    @if($serviceResult->notes)
                        <div class="mt-3 pt-3 border-t border-slate-100">
                            <span class="text-[11px] font-bold text-slate-500 block mb-1">Catatan Evaluasi Instansi ke Dokumen:</span>
                            <p class="text-xs text-slate-700 bg-white p-3 rounded-xl border border-slate-100 font-medium">
                                {{ $serviceResult->notes }}
                            </p>
                        </div>
                    @endif
                </div>
            @endif

            <!-- 3. FORMULIR PENERBITAN DOKUMEN HASIL LAYANAN (LEGAL -> DOKUMEN) -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-sky-600 text-white flex items-center justify-center shadow-md">
                            <i data-lucide="file-plus-2" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-corporate">
                                Formulir Penerbitan Dokumen Hasil Layanan
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Catat nomor dokumen resmi, unggah hasil resmi dari instansi pemerintah, atau catat penolakan/revisi instansi untuk dikirim ke Bagian Dokumen.
                            </p>
                        </div>
                    </div>

                    <span class="text-[11px] text-slate-400 hidden sm:inline font-mono">
                        order_id: #{{ $order->id }}
                    </span>
                </div>

                <form method="POST" action="{{ route('officer.projects.results.store', $order->id) }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    <input type="hidden" name="status" value="draft">

                    <!-- Pilihan Keputusan dari Pemerintah/Instansi -->
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl">
                        <label class="block text-xs font-bold text-slate-700 mb-2">
                            Hasil &amp; Keputusan dari Pemerintah / Instansi Terkait <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <label class="flex items-start gap-3 p-3 bg-white border border-slate-200 rounded-xl cursor-pointer hover:border-sky-500 transition">
                                <input type="radio" name="gov_decision" value="issued_by_gov" checked onchange="handleGovDecisionChange(this.value)" class="w-4 h-4 text-sky-600 mt-0.5">
                                <div>
                                    <span class="text-xs font-bold text-slate-800 block">✅ Hasil Resmi Diterbitkan oleh Pemerintah/Instansi</span>
                                    <span class="text-[11px] text-slate-500 block mt-0.5">Dokumen resmi (SK/NIB/Sertifikat) telah terbit. Isi nomor SK, unggah berkas resmi, dan serahkan ke Bagian Dokumen.</span>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-3 bg-white border border-slate-200 rounded-xl cursor-pointer hover:border-amber-500 transition">
                                <input type="radio" name="gov_decision" value="revision_requested" onchange="handleGovDecisionChange(this.value)" class="w-4 h-4 text-amber-600 mt-0.5">
                                <div>
                                    <span class="text-xs font-bold text-amber-900 block">⚠️ Pemerintah/Instansi Meminta Perbaikan / Revisi Berkas</span>
                                    <span class="text-[11px] text-slate-500 block mt-0.5">Instansi menolak atau meminta perbaikan dokumen. Sampaikan catatan evaluasi hanya kepada Bagian Dokumen.</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <!-- Judul Dokumen Hasil Resmi -->
                        <div class="md:col-span-2">
                            <label for="result_title" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Judul Dokumen Hasil Resmi dari Instansi <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="result_title"
                                   name="result_title"
                                   value="{{ old('result_title', $serviceResult?->result_title ?? ($service?->name ? 'Sertifikat & Izin Resmi ' . $service->name : 'Sertifikat Standar & Izin Operasional')) }}"
                                   required
                                   maxlength="255"
                                   placeholder="Contoh: Nomor Induk Berusaha (NIB) &amp; Sertifikat Standar Usaha"
                                   class="w-full text-xs px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-sky-500 font-medium">
                            <span class="text-[11px] text-slate-400 mt-1 block">Judul resmi dokumen yang diterbitkan kementerian/instansi pemerintah.</span>
                        </div>

                        <!-- Jenis Dokumen Hasil -->
                        <div>
                            <label for="result_type" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Jenis Dokumen Hasil
                            </label>
                            <input type="text"
                                   id="result_type"
                                   name="result_type"
                                   list="resultTypeSuggestionsLegal"
                                   value="{{ old('result_type', $serviceResult?->result_type ?? 'Sertifikat & Izin Resmi') }}"
                                   maxlength="100"
                                   placeholder="Pilih atau ketik jenis dokumen..."
                                   class="w-full text-xs px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-sky-500 font-medium">
                            <datalist id="resultTypeSuggestionsLegal">
                                <option value="Sertifikat Standar Usaha">
                                <option value="Nomor Induk Berusaha (NIB)">
                                <option value="Surat Keputusan (SK) Izin">
                                <option value="Sertifikat Laik Operasi (SLO)">
                                <option value="Laporan Audit &amp; Kajian Teknis">
                                <option value="Akta &amp; Pengesahan Kemenkumham">
                                <option value="Sertifikasi Halal BPJPH">
                                <option value="Izin Edar BPOM / Kemenkes">
                            </datalist>
                            <span class="text-[11px] text-slate-400 mt-1 block">Kategori bentuk dokumen legalitas atau sertifikasi dari instansi.</span>
                        </div>

                        <!-- Nomor SK / Registrasi Resmi -->
                        <div>
                            <label for="result_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Nomor Dokumen / Nomor Registrasi Resmi (Nomor SK)
                            </label>
                            <input type="text"
                                   id="result_number"
                                   name="result_number"
                                   value="{{ old('result_number', $serviceResult?->result_number) }}"
                                   maxlength="100"
                                   placeholder="Contoh: SK-KEMENKES/2026/092 / NIB: 0123456789"
                                   class="w-full text-xs px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-sky-500 font-mono font-medium">
                            <span class="text-[11px] text-slate-400 mt-1 block">Nomor unik ketetapan yang tertera pada berkas instansi pemerintah.</span>
                        </div>

                        <!-- Upload Berkas Hasil Resmi dari Instansi -->
                        <div class="md:col-span-2" id="fileUploadContainer">
                            <label for="file_result" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Unggah Berkas Dokumen Hasil Resmi yang Diterima dari Pemerintah/Instansi
                                @if(!$serviceResult || empty($serviceResult->file_path))
                                    <span class="text-rose-500 font-normal">(Wajib saat hasil resmi terbit)</span>
                                @else
                                    <span class="text-sky-600 font-normal">(Berkas telah ada, unggah untuk memperbarui jika perlu)</span>
                                @endif
                            </label>
                            <input type="file"
                                   id="file_result"
                                   name="file_result"
                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                   class="w-full text-xs px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-sky-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100">
                            <span class="text-[11px] text-slate-400 mt-1 block">
                                Format: PDF, JPG, PNG, DOC, DOCX. Maksimal 10 MB. Berkas akan diserahkan ke Bagian Dokumen.
                            </span>
                        </div>

                        <!-- Deskripsi / Ringkasan Hasil Keputusan Instansi -->
                        <div class="md:col-span-2">
                            <label for="result_description" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Deskripsi / Ruang Lingkup Izin dari Instansi
                            </label>
                            <textarea id="result_description"
                                      name="result_description"
                                      rows="3"
                                      maxlength="3000"
                                      placeholder="Ringkasan izin yang disetujui instansi, masa berlaku dokumen, ruang lingkup KBLI / perizinan teknis..."
                                      class="w-full text-xs p-4 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-sky-500">{{ old('result_description', $serviceResult?->result_description) }}</textarea>
                            <span class="text-[11px] text-slate-400 mt-1 block">Keterangan ini akan diteruskan oleh Bagian Dokumen kepada Pelanggan.</span>
                        </div>

                        <!-- Catatan untuk Bagian Dokumen -->
                        <div class="md:col-span-2">
                            <label for="notes" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Catatan untuk Bagian Dokumen (Instruksi Koordinasi atau Catatan Revisi Instansi)
                            </label>
                            <textarea id="notes"
                                      name="notes"
                                      rows="3"
                                      maxlength="3000"
                                      placeholder="Tuliskan catatan untuk Document Officer. Jika instansi meminta perbaikan berkas, jelaskan rincian kekurangan yang harus disampaikan Bagian Dokumen kepada Pelanggan..."
                                      class="w-full text-xs p-4 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-sky-500">{{ old('notes', $serviceResult?->notes) }}</textarea>
                            <span class="text-[11px] text-sky-700 mt-1 block font-medium">
                                ℹ️ Catatan ini hanya dikirimkan kepada Document &amp; Licensing Officer. Tim Legal tidak berkomunikasi langsung dengan Pelanggan.
                            </span>
                        </div>

                    </div>

                    <!-- Tombol Aksi Legal -->
                    <div class="flex items-center justify-between pt-6 border-t border-slate-100">
                        <a href="{{ route('legal.dashboard') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                            Batal &amp; Kembali
                        </a>

                        <div class="flex items-center gap-3">
                            <button type="submit"
                                    id="legalSubmitBtn"
                                    class="px-6 py-2.5 bg-sky-700 hover:bg-sky-800 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2">
                                <i data-lucide="send" class="w-4 h-4 text-sky-200"></i>
                                <span id="legalSubmitBtnText">
                                    Kirim Hasil Resmi ke Bagian Dokumen
                                </span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </main>

@else
    <!-- ========================================================================= -->
    <!-- HALAMAN DOCUMENT & LICENSING OFFICER: "Pembaruan Dokumen Hasil Layanan"     -->
    <!-- Peran: Menerima dan meneruskan hasil layanan kepada Pelanggan              -->
    <!-- Alur: LEGAL -> DOKUMEN -> PELANGGAN (Officer adalah pintu ke Klien)        -->
    <!-- ========================================================================= -->

    <!-- Dark Sidebar Officer -->
    @include('officer.partials.sidebar')

    <!-- Main Content Area Officer -->
    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50/60">

        <!-- Header Officer -->
        <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0 relative z-10">
            <div class="flex items-center gap-4">
                <a href="{{ route('officer.projects') }}" class="p-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition" title="Kembali ke Pemantauan Proyek">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-bold text-corporate">Pembaruan Dokumen Hasil Layanan</h2>
                        <span class="bg-blue-100 text-blue-800 text-[11px] font-bold px-2.5 py-0.5 rounded-full">Penerimaan &amp; Penerusan ke Pelanggan</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pesanan: <span class="font-mono font-bold text-corporate">{{ $order->order_number }}</span> &bull;
                        Layanan: <strong class="text-corporate">{{ $service?->name ?? 'Layanan Perizinan' }}</strong>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @include('partials.notification-dropdown')
                <span class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl text-xs font-semibold">
                    <i data-lucide="send" class="w-3.5 h-3.5 text-blue-600"></i>
                    <span>Document Officer Portal</span>
                </span>
                <a href="{{ route('officer.projects') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="timer" class="w-4 h-4"></i>
                    <span>Tenggat Proyek</span>
                </a>
            </div>
        </header>

        <!-- Flash Messages -->
        @include('officer.partials.alerts')

        <!-- Scrollable Content Officer -->
        <div class="flex-1 overflow-y-auto p-8 space-y-6 sidebar-scroll">

            <!-- Banner Alur Tugas Document Officer -->
            <div class="bg-white rounded-3xl p-6 border border-blue-100 shadow-sm relative overflow-hidden">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center shrink-0 border border-blue-200">
                        <i data-lucide="send" class="w-6 h-6"></i>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center gap-2">
                            <h3 class="font-bold text-corporate text-sm">Divisi Dokumen &amp; Perizinan (Document &amp; Licensing Officer)</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Fungsi: Perantara Komunikasi &amp; Penerusan Hasil</span>
                        </div>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                            Halaman ini khusus untuk <strong>menerima dan meneruskan hasil layanan kepada Pelanggan</strong>. Officer tidak bertugas mengurus penerbitan dokumen kepada pemerintah/instansi. Tugas Anda adalah melihat hasil yang dikirim oleh Tim Legal, memperbarui rincian jika diperlukan, memastikan kesiapan hasil, dan secara resmi meneruskannya kepada Pelanggan agar dapat diakses melalui portal klien.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Pipeline Alur Status Dokumen -->
            <div class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-sm">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-3">Alur Status Dokumen &amp; Perizinan</span>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 text-center text-xs">
                    <div class="p-2.5 rounded-xl border {{ $docActiveStep >= 1 ? 'bg-blue-50/80 border-blue-200 text-blue-900 font-bold' : 'bg-slate-50 border-slate-100 text-slate-400' }}">
                        <span class="block text-[10px] text-slate-400 mb-0.5">Tahap 1</span>
                        Draft
                    </div>
                    <div class="p-2.5 rounded-xl border {{ $docActiveStep >= 2 ? 'bg-blue-50/80 border-blue-200 text-blue-900 font-bold' : 'bg-slate-50 border-slate-100 text-slate-400' }}">
                        <span class="block text-[10px] text-slate-400 mb-0.5">Tahap 2</span>
                        Berkas Divalidasi
                    </div>
                    <div class="p-2.5 rounded-xl border {{ $docActiveStep === 3 ? 'bg-rose-50 border-rose-300 text-rose-900 font-bold ring-1 ring-rose-200' : ($docActiveStep > 3 ? 'bg-slate-50 border-slate-200 text-slate-600' : 'bg-slate-50 border-slate-100 text-slate-400') }}">
                        <span class="block text-[10px] {{ $docActiveStep === 3 ? 'text-rose-600' : 'text-slate-400' }} mb-0.5">Kondisional</span>
                        Perlu Revisi
                    </div>
                    <div class="p-2.5 rounded-xl border {{ $docActiveStep >= 4 ? 'bg-blue-50/80 border-blue-200 text-blue-900 font-bold' : 'bg-slate-50 border-slate-100 text-slate-400' }}">
                        <span class="block text-[10px] text-slate-400 mb-0.5">Tahap 3</span>
                        Menunggu Proses Legal
                    </div>
                    <div class="p-2.5 rounded-xl border {{ $docActiveStep >= 5 ? 'bg-emerald-50 border-emerald-300 text-emerald-900 font-bold ring-1 ring-emerald-200' : 'bg-slate-50 border-slate-100 text-slate-400' }}">
                        <span class="block text-[10px] text-emerald-600 mb-0.5">Tahap 4</span>
                        Hasil Diterima dari Legal
                    </div>
                    <div class="p-2.5 rounded-xl border {{ $docActiveStep >= 6 ? 'bg-emerald-50 border-emerald-300 text-emerald-900 font-bold' : 'bg-slate-50 border-slate-100 text-slate-400' }}">
                        <span class="block text-[10px] text-slate-400 mb-0.5">Tahap 5</span>
                        Diteruskan ke Pelanggan
                    </div>
                    <div class="p-2.5 rounded-xl border {{ $order->status === 'completed' || ($serviceResult && in_array($serviceResult->status, ['issued', 'revised'], true)) ? 'bg-emerald-600 text-white font-bold shadow-sm' : 'bg-slate-50 border-slate-100 text-slate-400' }}">
                        <span class="block text-[10px] {{ $order->status === 'completed' || ($serviceResult && in_array($serviceResult->status, ['issued', 'revised'], true)) ? 'text-emerald-100' : 'text-slate-400' }} mb-0.5">Tahap Akhir</span>
                        Selesai
                    </div>
                </div>
            </div>

            <!-- KOTAK STATUS & AKSI KHUSUS BERDASARKAN TAHAPAN -->
            @if($docActiveStep === 3)
                <!-- Jika Status: Perlu Revisi -> Tombol/Aksi mengarah kepada Pelanggan via mekanisme revisi existing -->
                <div class="p-5 bg-rose-50 border border-rose-200 rounded-3xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                            <i data-lucide="alert-circle" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-rose-950">Status: Perlu Revisi Dokumen Persyaratan</h4>
                            <p class="text-xs text-rose-800 mt-1 leading-relaxed">
                                @if($hasGovRevisionNote)
                                    Pemerintah / Instansi terkait meminta perbaikan dokumen: <em>"{{ $serviceResult->notes }}"</em>. Sampaikan instruksi revisi ini kepada Pelanggan.
                                @else
                                    Terdapat berkas persyaratan pelanggan yang belum lengkap atau perlu diperbaiki sesuai standar regulasi.
                                @endif
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('officer.documents.client', $order->user_id) }}" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold inline-flex items-center gap-2 shrink-0 shadow-sm transition">
                        <i data-lucide="send" class="w-4 h-4"></i>
                        <span>Arahkan Instruksi Revisi ke Pelanggan</span>
                    </a>
                </div>
            @elseif($docActiveStep === 5)
                <!-- Jika Status: Hasil Diterima dari Legal -> Dokumen dapat meneruskan hasil kepada pelanggan -->
                <div class="p-5 bg-emerald-50 border border-emerald-200 rounded-3xl flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                            <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-emerald-950">Status: Hasil Diterima dari Legal</h4>
                            <p class="text-xs text-emerald-800 mt-1 leading-relaxed">
                                Dokumen hasil resmi dari instansi pemerintah telah diunggah dan diterima dari Tim Legal. Anda berwenang memeriksa berkas dan meneruskannya kepada Pelanggan.
                            </p>
                        </div>
                    </div>
                    <span class="px-4 py-2 bg-emerald-600 text-white rounded-xl text-xs font-bold shrink-0 shadow-sm">
                        Siap Diteruskan ke Pelanggan
                    </span>
                </div>
            @endif

            <!-- 1. KARTU RINGKASAN PESANAN & MITRA -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm relative overflow-hidden">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Informasi Mitra</span>
                        <h4 class="font-bold text-corporate text-sm">{{ $order->user?->name ?? 'Klien' }}</h4>
                        <p class="text-xs text-blue-700 font-semibold mt-0.5">{{ $order->user?->company_name ?? 'Perusahaan Pribadi' }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">{{ $order->user?->phone ?? '-' }} &bull; {{ $order->user?->email ?? '-' }}</p>
                    </div>

                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Status Pengerjaan</span>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-800">
                                {{ $order->current_stage ?? 'Pesanan Diterima' }}
                            </span>
                            <span class="font-mono text-xs font-bold text-blue-600">{{ $order->progress_percentage ?? 15 }}%</span>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1.5">Status Order: <strong class="text-corporate uppercase">{{ $order->status }}</strong></p>
                    </div>

                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Kesiapan Berkas Klien</span>
                        @if($isDocsApproved)
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200">
                                <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i> Berkas Divalidasi
                            </span>
                            <p class="text-[11px] text-emerald-600 font-medium mt-1">Seluruh persyaratan disetujui (Approved).</p>
                        @else
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-amber-700 bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200">
                                <i data-lucide="alert-triangle" class="w-3.5 h-3.5"></i> Perlu Verifikasi / Revisi
                            </span>
                            <p class="text-[11px] text-amber-600 font-medium mt-1">Belum memenuhi syarat penerbitan.</p>
                        @endif
                    </div>

                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Status Hasil Layanan</span>
                        @if($serviceResult)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs {{ $serviceResult->statusBadge() }}">
                                <i data-lucide="{{ $serviceResult->status === 'issued' ? 'award' : ($serviceResult->status === 'draft' ? 'file-edit' : ($serviceResult->status === 'revised' ? 'refresh-cw' : 'slash')) }}" class="w-3.5 h-3.5"></i>
                                <span>{{ $serviceResult->statusLabel() }}</span>
                            </span>
                            @if($serviceResult->issued_at)
                                <p class="text-[11px] text-slate-400 mt-1">Diteruskan: {{ $serviceResult->issued_at->format('d M Y, H:i') }}</p>
                            @endif
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-500">
                                <i data-lucide="clock" class="w-3.5 h-3.5"></i> Menunggu Hasil dari Legal
                            </span>
                            <p class="text-[11px] text-slate-400 mt-1">Belum ada dokumen hasil.</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 2. PEMERIKSAAN KELENGKAPAN BERKAS PERSYARATAN PELANGGAN -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <i data-lucide="clipboard-check" class="w-5 h-5 text-blue-600"></i>
                        <h3 class="text-sm font-bold text-corporate">Pemeriksaan Kelengkapan Dokumen Persyaratan Pelanggan</h3>
                    </div>
                    <a href="{{ route('officer.documents.client', $order->user_id) }}" class="text-xs font-bold text-blue-600 hover:text-blue-800 flex items-center gap-1">
                        <span>Buka Modul Pemeriksaan Berkas</span>
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-slate-400 font-semibold uppercase tracking-wider border-b border-slate-100">
                                <th class="py-2.5 px-4">Nama Dokumen Persyaratan</th>
                                <th class="py-2.5 px-4">Sifat</th>
                                <th class="py-2.5 px-4">Status Pengunggahan</th>
                                <th class="py-2.5 px-4">Status Verifikasi Dokumen</th>
                                <th class="py-2.5 px-4">Aksi Revisi / Unduh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($allRequirements as $req)
                                @php
                                    $clientDoc = $docsByRequirement->get($req->id);
                                @endphp
                                <tr class="hover:bg-slate-50/50">
                                    <td class="py-3 px-4 font-bold text-corporate">
                                        {{ $req->document_name }}
                                        <span class="block text-[11px] text-slate-400 font-normal">{{ $req->document_type ?? 'Persyaratan Teknis' }}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($req->is_mandatory)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Wajib</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600">Opsional</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($clientDoc && !empty($clientDoc->file_path))
                                            <span class="text-emerald-700 font-semibold flex items-center gap-1">
                                                <i data-lucide="file-check" class="w-3.5 h-3.5"></i> Diunggah ({{ $clientDoc->file_size ?: 'Ada' }})
                                            </span>
                                        @else
                                            <span class="text-slate-400 italic">Belum Diunggah</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($clientDoc)
                                            @if($clientDoc->status === 'approved')
                                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                                                    <i data-lucide="check" class="w-3 h-3"></i> Disetujui (Approved)
                                                </span>
                                            @elseif($clientDoc->status === 'rejected')
                                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-700 bg-rose-50 px-2.5 py-0.5 rounded-full border border-rose-200">
                                                    <i data-lucide="x" class="w-3 h-3"></i> Perlu Revisi
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-700 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">
                                                    <i data-lucide="clock" class="w-3 h-3"></i> Menunggu Verifikasi
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2">
                                            @if($clientDoc && !empty($clientDoc->file_path))
                                                <a href="{{ route('documents.current.download', $clientDoc->id) }}" class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-800 font-semibold">
                                                    <i data-lucide="download" class="w-3 h-3"></i> File
                                                </a>
                                            @endif

                                            @if($clientDoc && $clientDoc->status === 'rejected')
                                                <a href="{{ route('officer.documents.client', $order->user_id) }}" class="inline-flex items-center gap-1 text-rose-600 hover:text-rose-800 font-bold ml-2">
                                                    <i data-lucide="refresh-cw" class="w-3 h-3"></i> Aksi Revisi
                                                </a>
                                            @elseif($clientDoc && $clientDoc->status === 'uploaded')
                                                <a href="{{ route('officer.documents.client', $order->user_id) }}" class="inline-flex items-center gap-1 text-amber-600 hover:text-amber-800 font-semibold ml-2">
                                                    <i data-lucide="check-square" class="w-3 h-3"></i> Validasi
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-4 text-center text-slate-400 italic">
                                        Tidak ada daftar berkas khusus untuk layanan ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. HASIL RESMI YANG DIKIRIMKAN OLEH TIM LEGAL -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <i data-lucide="inbox" class="w-5 h-5 text-emerald-600"></i>
                        <h3 class="text-sm font-bold text-corporate">Hasil Resmi yang Dikirimkan oleh Tim Legal</h3>
                    </div>
                    @if($serviceResult && !empty($serviceResult->file_path))
                        <span class="px-3 py-1 rounded-xl text-xs bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                            Hasil Diterima dari Legal
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-xl text-xs bg-slate-100 text-slate-500 font-medium">
                            Menunggu Pengunggahan oleh Legal
                        </span>
                    @endif
                </div>

                @if($serviceResult && !empty($serviceResult->file_path))
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 p-4 rounded-2xl bg-emerald-50/40 border border-emerald-100">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Judul Dokumen dari Legal</span>
                            <p class="font-bold text-corporate text-sm mt-0.5">{{ $serviceResult->result_title }}</p>
                            <span class="inline-block mt-1 text-[11px] font-semibold text-slate-500 bg-white px-2 py-0.5 rounded border border-slate-200">
                                {{ $serviceResult->result_type ?: 'Dokumen Resmi' }}
                            </span>
                        </div>

                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Nomor SK / Registrasi Resmi</span>
                            <p class="font-mono font-bold text-blue-700 text-sm mt-0.5">{{ $serviceResult->result_number ?: '-' }}</p>
                            <span class="text-[11px] text-slate-400 block mt-1">Dicatat oleh Tim Legal</span>
                        </div>

                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Pengunggah &amp; Waktu Terima</span>
                            <p class="font-bold text-corporate text-xs mt-0.5">{{ $serviceResult->issuer?->name ?? 'Tim Legal' }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                {{ $serviceResult->updated_at ? $serviceResult->updated_at->format('d M Y, H:i') : '-' }}
                            </p>
                        </div>

                        <div class="flex flex-col justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Berkas Resmi dari Instansi</span>
                            <div class="mt-1">
                                <a href="{{ route('officer.projects.results.download', $serviceResult->id) }}" class="w-full px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5 shadow-sm transition">
                                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                    <span>Unduh &amp; Periksa Berkas</span>
                                </a>
                                <span class="text-[10px] text-slate-400 block mt-1 truncate" title="{{ $serviceResult->original_filename }}">
                                    {{ $serviceResult->original_filename }} ({{ $serviceResult->file_size }})
                                </span>
                            </div>
                        </div>
                    </div>

                    @if($serviceResult->notes)
                        <div class="mt-4 pt-3 border-t border-slate-100">
                            <span class="text-[11px] font-bold text-slate-500 block mb-1">Catatan Pengantar dari Tim Legal untuk Dokumen:</span>
                            <p class="text-xs text-slate-700 bg-white p-3 rounded-xl border border-slate-100 font-medium">
                                {{ $serviceResult->notes }}
                            </p>
                        </div>
                    @endif
                @else
                    <div class="p-6 bg-slate-50 rounded-2xl border border-slate-100 text-center">
                        <i data-lucide="clock" class="w-8 h-8 text-slate-400 mx-auto mb-2"></i>
                        <h4 class="text-xs font-bold text-slate-700">Belum Ada Dokumen Hasil Resmi yang Diserahkan oleh Legal</h4>
                        <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                            Tim Legal &amp; Compliance sedang mengurus proses ke instansi/pemerintah. Status "Issued" baru dapat digunakan setelah berkas resmi dari instansi diunggah oleh Legal dan diterima oleh Bagian Dokumen.
                        </p>
                    </div>
                @endif
            </div>

            <!-- 4. FORMULIR PEMBARUAN DOKUMEN HASIL LAYANAN (DOKUMEN -> PELANGGAN) -->
            <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-blue-600 text-white flex items-center justify-center shadow-md">
                            <i data-lucide="send" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-corporate">
                                Pembaruan Dokumen Hasil Layanan
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Periksa data hasil dari Legal, perbarui data jika diperlukan, pastikan hasil siap, lalu teruskan secara resmi kepada Pelanggan.
                            </p>
                        </div>
                    </div>

                    <span class="text-[11px] text-slate-400 hidden sm:inline font-mono">
                        order_id: #{{ $order->id }}
                    </span>
                </div>

                <form method="POST" action="{{ route('officer.projects.results.store', $order->id) }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <!-- Judul Dokumen Hasil Layanan -->
                        <div class="md:col-span-2">
                            <label for="result_title" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Judul Dokumen Hasil Layanan <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="result_title"
                                   name="result_title"
                                   value="{{ old('result_title', $serviceResult?->result_title ?? ($service?->name ? 'Sertifikat & Izin Resmi ' . $service->name : 'Sertifikat Standar & Izin Operasional')) }}"
                                   required
                                   maxlength="255"
                                   placeholder="Contoh: Nomor Induk Berusaha (NIB) &amp; Sertifikat Standar Usaha"
                                   class="w-full text-xs px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500 font-medium">
                            <span class="text-[11px] text-slate-400 mt-1 block">Judul resmi yang akan dibaca oleh Pelanggan pada portal klien.</span>
                        </div>

                        <!-- Jenis Dokumen Hasil -->
                        <div>
                            <label for="result_type" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Jenis Dokumen Hasil
                            </label>
                            <input type="text"
                                   id="result_type"
                                   name="result_type"
                                   list="resultTypeSuggestionsOfficer"
                                   value="{{ old('result_type', $serviceResult?->result_type ?? 'Sertifikat & Izin Resmi') }}"
                                   maxlength="100"
                                   placeholder="Pilih atau ketik jenis dokumen..."
                                   class="w-full text-xs px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500 font-medium">
                            <datalist id="resultTypeSuggestionsOfficer">
                                <option value="Sertifikat Standar Usaha">
                                <option value="Nomor Induk Berusaha (NIB)">
                                <option value="Surat Keputusan (SK) Izin">
                                <option value="Sertifikat Laik Operasi (SLO)">
                                <option value="Laporan Audit &amp; Kajian Teknis">
                                <option value="Akta &amp; Pengesahan Kemenkumham">
                                <option value="Sertifikasi Halal BPJPH">
                                <option value="Izin Edar BPOM / Kemenkes">
                            </datalist>
                            <span class="text-[11px] text-slate-400 mt-1 block">Kategori bentuk dokumen legalitas atau sertifikasi.</span>
                        </div>

                        <!-- Nomor Dokumen / Nomor Registrasi -->
                        <div>
                            <label for="result_number" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Nomor Dokumen / Nomor Registrasi Resmi
                            </label>
                            <input type="text"
                                   id="result_number"
                                   name="result_number"
                                   value="{{ old('result_number', $serviceResult?->result_number) }}"
                                   maxlength="100"
                                   placeholder="Contoh: 0123456789 / SK-KEMENKES/2026/092"
                                   class="w-full text-xs px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500 font-mono font-medium">
                            <span class="text-[11px] text-slate-400 mt-1 block">Nomor unik dari instansi pemerintah yang diteruskan ke Pelanggan.</span>
                        </div>

                        <!-- Status Penerusan Hasil ke Pelanggan -->
                        <div>
                            <label for="status" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Status Penerusan Hasil ke Pelanggan <span class="text-rose-500">*</span>
                            </label>
                            <select id="status"
                                    name="status"
                                    required
                                    onchange="handleStatusChange(this.value)"
                                    class="w-full text-xs px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500 font-bold">
                                <option value="issued" {{ old('status', $serviceResult?->status ?? ($isResultReadyToIssue ? 'issued' : 'draft')) === 'issued' ? 'selected' : '' }} {{ !$isResultReadyToIssue ? 'disabled' : '' }}>
                                    🚀 Teruskan &amp; Terbitkan Resmi ke Pelanggan (Issued) {{ !$isResultReadyToIssue ? ' [Terkunci: Hasil Resmi Belum Diterima dari Legal / Berkas Belum Approved]' : '' }}
                                </option>
                                <option value="draft" {{ old('status', $serviceResult?->status) === 'draft' ? 'selected' : '' }}>
                                    📁 Draft – Simpan Sementara di Dokumen (Belum Diteruskan ke Pelanggan)
                                </option>
                                <option value="revised" {{ old('status', $serviceResult?->status) === 'revised' ? 'selected' : '' }}>
                                    🔄 Revised – Teruskan Pembaruan / Revisi Hasil ke Pelanggan
                                </option>
                                <option value="revoked" {{ old('status', $serviceResult?->status) === 'revoked' ? 'selected' : '' }}>
                                    🚫 Revoked – Cabut / Batalkan Dokumen Hasil
                                </option>
                            </select>

                            <!-- Peringatan Kepatuhan Status Issued -->
                            <div id="statusWarningText" class="mt-2 text-[11px]">
                                @if(!$isResultReadyToIssue)
                                    <div class="p-3 bg-amber-50 text-amber-800 rounded-xl border border-amber-200 leading-relaxed">
                                        <strong>⚠️ Pilihan "Issued" Terkunci:</strong>
                                        Status "Issued" hanya boleh digunakan ketika dokumen resmi memang sudah diterbitkan oleh Pemerintah/Instansi dan hasil resminya sudah diterima oleh Legal.
                                        @if(!$isDocsApproved)
                                            <span class="block mt-1 font-semibold text-rose-700">&bull; Berkas persyaratan pelanggan belum selesai diverifikasi / disetujui (Approved).</span>
                                        @elseif(!$hasLegalResultFile)
                                            <span class="block mt-1 font-semibold text-amber-700">&bull; Dokumen masih dalam proses pengurusan atau menunggu hasil dari pemerintah/instansi.</span>
                                        @elseif($hasGovRevisionNote)
                                            <span class="block mt-1 font-semibold text-rose-700">&bull; Instansi meminta revisi berkas. Selesaikan perbaikan dengan Pelanggan terlebih dahulu.</span>
                                        @endif
                                    </div>
                                @else
                                    <p class="text-emerald-700 font-semibold flex items-center gap-1">
                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                        Hasil resmi telah diterima dari Legal dan berkas persyaratan telah lengkap. Dokumen siap diteruskan kepada Pelanggan.
                                    </p>
                                @endif
                            </div>
                        </div>

                        <!-- Upload Berkas Dokumen Hasil Resmi -->
                        <div>
                            <label for="file_result" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Upload Berkas Dokumen Hasil Resmi
                                @if(!$serviceResult || empty($serviceResult->file_path))
                                    <span class="text-rose-500 font-normal">(Wajib untuk status Issued jika Legal belum mengunggah)</span>
                                @else
                                    <span class="text-emerald-700 font-semibold">(Tersedia berkas dari Legal. Unggah hanya jika ingin mengganti)</span>
                                @endif
                            </label>
                            <input type="file"
                                   id="file_result"
                                   name="file_result"
                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                   class="w-full text-xs px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            <span class="text-[11px] text-slate-400 mt-1 block">
                                Format: PDF, JPG, PNG, DOC, DOCX. Maksimal 10 MB. Dokumen ini yang akan diunduh oleh Pelanggan.
                            </span>
                        </div>

                        <!-- Deskripsi / Ringkasan untuk Pelanggan -->
                        <div class="md:col-span-2">
                            <label for="result_description" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Deskripsi / Ringkasan untuk Pelanggan
                            </label>
                            <textarea id="result_description"
                                      name="result_description"
                                      rows="3"
                                      maxlength="3000"
                                      placeholder="Jelaskan ringkasan izin yang telah terbit, masa berlaku dokumen, ruang lingkup KBLI / perizinan yang disetujui..."
                                      class="w-full text-xs p-4 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">{{ old('result_description', $serviceResult?->result_description) }}</textarea>
                            <span class="text-[11px] text-slate-400 mt-1 block">Deskripsi ini akan tampil pada portal klien saat Pelanggan memeriksa hasil layanan miliknya.</span>
                        </div>

                        <!-- Catatan Internal Staf -->
                        <div class="md:col-span-2">
                            <label for="notes" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Catatan Internal Staf Dokumen &amp; Perizinan
                            </label>
                            <textarea id="notes"
                                      name="notes"
                                      rows="2"
                                      maxlength="3000"
                                      placeholder="Catatan tambahan internal dokumen, verifikasi kesesuaian berkas legal, atau alasan revisi/pencabutan..."
                                      class="w-full text-xs p-4 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">{{ old('notes', $serviceResult?->notes) }}</textarea>
                            <span class="text-[11px] text-slate-400 mt-1 block">Catatan pemeliharaan rekaman internal untuk audit trail dan pelacakan SOP.</span>
                        </div>

                    </div>

                    <!-- Tombol Aksi Officer -->
                    <div class="flex items-center justify-between pt-6 border-t border-slate-100">
                        <a href="{{ route('officer.projects') }}" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                            Batal &amp; Kembali
                        </a>

                        <div class="flex items-center gap-3">
                            <button type="submit"
                                    id="submitBtn"
                                    class="px-6 py-2.5 {{ $isResultReadyToIssue ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-slate-900 hover:bg-slate-800' }} text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2">
                                <i data-lucide="send" class="w-4 h-4 text-emerald-200"></i>
                                <span id="submitBtnText">
                                    {{ $isResultReadyToIssue ? 'Teruskan Hasil ke Pelanggan' : 'Simpan Pembaruan Dokumen Hasil' }}
                                </span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </main>
@endif

    <script>
        lucide.createIcons();

        // Skrip untuk Halaman Legal: menyesuaikan aksi ketika memilih keputusan instansi
        function handleGovDecisionChange(val) {
            const submitBtn = document.getElementById('legalSubmitBtn');
            const submitBtnText = document.getElementById('legalSubmitBtnText');

            if (val === 'revision_requested') {
                if (submitBtnText) submitBtnText.textContent = 'Kirim Catatan Revisi ke Bagian Dokumen';
                if (submitBtn) submitBtn.className = 'px-6 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2';
            } else {
                if (submitBtnText) submitBtnText.textContent = 'Kirim Hasil Resmi ke Bagian Dokumen';
                if (submitBtn) submitBtn.className = 'px-6 py-2.5 bg-sky-700 hover:bg-sky-800 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2';
            }
        }

        // Skrip untuk Halaman Officer: menyesuaikan tombol ketika memilih status penerusan
        function handleStatusChange(status) {
            const submitBtnText = document.getElementById('submitBtnText');
            const submitBtn = document.getElementById('submitBtn');

            if (!submitBtnText || !submitBtn) return;

            if (status === 'issued') {
                submitBtnText.textContent = 'Teruskan Hasil ke Pelanggan';
                submitBtn.className = 'px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2';
            } else if (status === 'draft') {
                submitBtnText.textContent = 'Simpan sebagai Draft Dokumen';
                submitBtn.className = 'px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2';
            } else if (status === 'revised') {
                submitBtnText.textContent = 'Teruskan Pembaruan/Revisi ke Pelanggan';
                submitBtn.className = 'px-6 py-2.5 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2';
            } else if (status === 'revoked') {
                submitBtnText.textContent = 'Cabut / Batalkan Dokumen (Revoked)';
                submitBtn.className = 'px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-md transition flex items-center gap-2';
            }
        }
    </script>
</body>
</html>
