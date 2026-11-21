<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeriksaan Berkas: {{ $client->name }} – {{ $client->company_name ?? 'Klien' }} - Document &amp; Licensing Officer</title>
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
        <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0 relative z-10">
            <div class="flex items-center gap-4">
                <a href="{{ route('officer.documents') }}" class="p-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition" title="Kembali ke Daftar Klien">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-slate-400">Pemeriksaan Berkas Klien</span>
                        <span class="text-slate-300">/</span>
                        <h2 class="text-lg font-bold text-corporate flex items-center gap-2">
                            <span>{{ $client->name }}</span>
                            @if($client->company_name)
                                <span class="text-slate-400 font-normal">&ndash;</span>
                                <span class="text-blue-700 font-extrabold">{{ $client->company_name }}</span>
                            @endif
                        </h2>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Seluruh berkas persyaratan khusus milik klien ini diverifikasi secara terisolasi.</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                @include('partials.notification-dropdown')
                <a href="{{ route('officer.documents') }}" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                    <i data-lucide="users" class="w-4 h-4 text-blue-400"></i>
                    <span>Daftar Klien</span>
                </a>
                <a href="{{ route('officer.dashboard') }}" class="px-4 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                    <span>Dasbor</span>
                </a>
            </div>
        </header>

        <!-- Flash Messages -->
        @include('officer.partials.alerts')

        <!-- Scrollable Content -->
        <div class="flex-1 overflow-y-auto p-8 space-y-6 sidebar-scroll">
            
            <!-- 1. KARTU IDENTITAS KLIEN & STATUS PEMERIKSAAN -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm relative overflow-hidden">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    
                    <!-- Detail Klien & Perusahaan -->
                    <div class="flex items-start gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-slate-900 to-slate-800 text-blue-400 flex items-center justify-center font-extrabold text-lg shadow-md shrink-0">
                            {{ strtoupper(substr($client->name, 0, 1)) }}{{ strtoupper(substr($client->company_name ?: 'K', 0, 1)) }}
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h3 class="text-xl font-extrabold text-corporate">
                                    {{ $client->name }}
                                    @if($client->company_name)
                                        <span class="text-slate-400 font-normal">&ndash;</span>
                                        <span class="text-blue-700">{{ $client->company_name }}</span>
                                    @endif
                                </h3>

                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold {{ $clientInspectionStatus['badge'] }}">
                                    <span class="w-2 h-2 rounded-full {{ $clientInspectionStatus['dot'] }} inline-block"></span>
                                    <span>{{ $clientInspectionStatus['label'] }}</span>
                                </span>
                            </div>

                            <div class="text-xs text-slate-500 flex flex-wrap items-center gap-x-4 gap-y-1">
                                <span class="flex items-center gap-1">
                                    <i data-lucide="building-2" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <strong>{{ $client->company_name ?: 'Individu / Perorangan' }}</strong>
                                    @if($client->pic_position)
                                        ({{ $client->pic_position }})
                                    @endif
                                </span>

                                <span class="flex items-center gap-1">
                                    <i data-lucide="mail" class="w-3.5 h-3.5 text-slate-400"></i>
                                    <span>{{ $client->email }}</span>
                                </span>

                                @if($client->phone)
                                    <span class="flex items-center gap-1">
                                        <i data-lucide="phone" class="w-3.5 h-3.5 text-slate-400"></i>
                                        <span>{{ $client->phone }}</span>
                                    </span>
                                @endif

                                @if($client->nib)
                                    <span class="flex items-center gap-1 bg-slate-100 px-2 py-0.5 rounded text-[11px] font-mono">
                                        <span>NIB:</span>
                                        <strong class="text-slate-700">{{ $client->nib }}</strong>
                                    </span>
                                @endif

                                @if($client->npwp)
                                    <span class="flex items-center gap-1 bg-slate-100 px-2 py-0.5 rounded text-[11px] font-mono">
                                        <span>NPWP:</span>
                                        <strong class="text-slate-700">{{ $client->npwp }}</strong>
                                    </span>
                                @endif
                            </div>

                            <!-- Pesanan Terkait Milik Klien Ini -->
                            <div class="pt-2 flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Pesanan Klien:</span>
                                @foreach($clientOrders as $cord)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 border border-slate-200 text-corporate rounded-lg text-xs font-semibold">
                                        <span class="font-mono font-bold bg-slate-900 text-white px-1.5 py-0.5 rounded text-[10px]">
                                            {{ $cord->order_number }}
                                        </span>
                                        <span>{{ $cord->resolvedService()?->name ?? 'Layanan' }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Mini Stat Metric Cards -->
                    <div class="grid grid-cols-4 gap-2.5 shrink-0 bg-slate-50 p-3.5 rounded-2xl border border-slate-200/80">
                        <div class="text-center px-2">
                            <p class="text-[10px] font-bold text-slate-400 uppercase">Total</p>
                            <p class="text-lg font-extrabold text-corporate mt-0.5">{{ $clientStats['total'] }}</p>
                            <span class="text-[10px] text-slate-500">Berkas</span>
                        </div>
                        <div class="text-center px-2 border-l border-slate-200">
                            <p class="text-[10px] font-bold text-amber-600 uppercase">Menunggu</p>
                            <p class="text-lg font-extrabold text-amber-700 mt-0.5">{{ $clientStats['pending'] }}</p>
                            <span class="text-[10px] text-amber-600">Review</span>
                        </div>
                        <div class="text-center px-2 border-l border-slate-200">
                            <p class="text-[10px] font-bold text-emerald-600 uppercase">Disetujui</p>
                            <p class="text-lg font-extrabold text-emerald-700 mt-0.5">{{ $clientStats['approved'] }}</p>
                            <span class="text-[10px] text-emerald-600">Lengkap</span>
                        </div>
                        <div class="text-center px-2 border-l border-slate-200">
                            <p class="text-[10px] font-bold text-rose-600 uppercase">Revisi</p>
                            <p class="text-lg font-extrabold text-rose-700 mt-0.5">{{ $clientStats['rejected'] }}</p>
                            <span class="text-[10px] text-rose-600">Perbaikan</span>
                        </div>
                    </div>

                </div>
            </div>

            <!-- 2. FILTER DOKUMEN KHUSUS KLIEN INI -->
            <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <form method="GET" action="{{ route('officer.documents.client', $client->id) }}" class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                    
                    @if($clientOrders->count() > 1)
                        <select name="order_id" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:outline-none focus:border-blue-500 font-medium">
                            <option value="all" {{ $docFilterOrder === 'all' ? 'selected' : '' }}>Semua Pesanan Klien</option>
                            @foreach($clientOrders as $cord)
                                <option value="{{ $cord->id }}" {{ (string)$docFilterOrder === (string)$cord->id ? 'selected' : '' }}>
                                    {{ $cord->order_number }} - {{ $cord->resolvedService()?->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif

                    <div class="relative flex-1 sm:w-60">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        <input type="text" name="q" value="{{ $docSearch }}" placeholder="Cari nama dokumen persyaratan..." class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">
                    </div>

                    <select name="status" onchange="this.form.submit()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:bg-white focus:outline-none focus:border-blue-500 font-medium">
                        <option value="all" {{ $docFilterStatus === 'all' ? 'selected' : '' }}>Semua Status Berkas</option>
                        <option value="uploaded" {{ $docFilterStatus === 'uploaded' ? 'selected' : '' }}>Menunggu Review</option>
                        <option value="approved" {{ $docFilterStatus === 'approved' ? 'selected' : '' }}>Disetujui / Lengkap</option>
                        <option value="rejected" {{ $docFilterStatus === 'rejected' ? 'selected' : '' }}>Perlu Revisi</option>
                    </select>

                    <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition">
                        Filter
                    </button>

                    @if($docSearch || $docFilterStatus !== 'all' || ($docFilterOrder && $docFilterOrder !== 'all'))
                        <a href="{{ route('officer.documents.client', $client->id) }}" class="text-xs text-slate-500 hover:text-rose-600 font-semibold">
                            Reset
                        </a>
                    @endif
                </form>

                <div class="text-xs text-slate-500">
                    Menampilkan <strong>{{ $documents->count() }}</strong> berkas milik klien ini
                </div>
            </div>

            <!-- 3. TABEL PEMERIKSAAN DOKUMEN KHUSUS KLIEN INI -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-corporate flex items-center gap-2">
                            <i data-lucide="file-check-2" class="w-4 h-4 text-blue-600"></i>
                            <span>Daftar Berkas Persyaratan Milik {{ $client->name }} &ndash; {{ $client->company_name ?: 'Klien' }}</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Petugas dapat memvalidasi setiap berkas satu per satu dan memberikan catatan revisi jika diperlukan.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse table-auto">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/75 text-slate-400 text-xs font-semibold uppercase tracking-wider">
                                <th class="py-3 px-4">Nama Dokumen</th>
                                <th class="py-3 px-3 text-center">Versi</th>
                                <th class="py-3 px-3">Waktu</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($documents as $doc)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <!-- Nama & Jenis Dokumen -->
                                    <td class="py-3 px-4">
                                        <div class="max-w-[340px]">
                                            <div class="flex items-start gap-1.5">
                                                <span class="font-bold text-corporate text-xs leading-snug line-clamp-2" title="{{ $doc->document_name ?? $doc->requirement?->document_name ?? 'Dokumen Persyaratan' }}">
                                                    {{ $doc->document_name ?? $doc->requirement?->document_name ?? 'Dokumen Persyaratan' }}
                                                </span>
                                                @if($doc->requirement?->is_mandatory ?? true)
                                                    <span class="bg-rose-50 text-rose-700 border border-rose-200 text-[9px] font-bold px-1 py-0.5 rounded shrink-0">Wajib</span>
                                                @else
                                                    <span class="bg-slate-100 text-slate-600 text-[9px] font-medium px-1 py-0.5 rounded shrink-0">Opsional</span>
                                                @endif
                                            </div>
                                            <div class="text-[10px] text-slate-400 mt-0.5 flex items-center gap-1.5 flex-wrap">
                                                <span>{{ $doc->requirement?->document_type ?? $doc->document_type ?? 'Berkas Teknis' }}</span>
                                                @if($clientOrders->count() > 1 && $doc->order?->order_number)
                                                    <span>&bull;</span>
                                                    <span class="font-mono font-medium text-slate-600 bg-slate-100 px-1 py-0.2 rounded">{{ $doc->order->order_number }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Versi (Hanya v1, v2, dst.) -->
                                    <td class="py-3 px-3 text-center whitespace-nowrap">
                                        <span class="inline-block bg-blue-50 text-blue-700 font-mono text-xs font-bold px-2 py-0.5 rounded-md border border-blue-200" title="{{ $doc->original_filename ? $doc->original_filename . ($doc->file_size ? ' (' . $doc->file_size . ')' : '') : 'Versi ' . ($doc->version ?? 1) }}">
                                            v{{ $doc->version ?? 1 }}
                                        </span>
                                    </td>

                                    <!-- Waktu Masuk -->
                                    <td class="py-3 px-3 text-xs text-slate-600 whitespace-nowrap">
                                        <p class="font-medium text-slate-700">{{ \Carbon\Carbon::parse($doc->created_at)->translatedFormat('d M Y') }}</p>
                                        <p class="text-[10px] text-slate-400">{{ \Carbon\Carbon::parse($doc->created_at)->format('H:i') }} WIB</p>
                                    </td>

                                    <!-- Status Kelengkapan -->
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        @php $meta = $doc->statusMeta(); @endphp
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $meta['badge'] }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $meta['dot'] }}"></span>
                                            {{ $meta['label'] }}
                                        </span>
                                        @if($doc->notes)
                                            <p class="text-[10px] text-slate-500 mt-0.5 italic line-clamp-1 max-w-[150px]" title="{{ $doc->notes }}">
                                                "{{ $doc->notes }}"
                                            </p>
                                        @endif
                                    </td>

                                    <!-- Aksi Pemeriksaan -->
                                    <td class="py-3 px-4 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                            <a href="{{ route('officer.documents.show', $doc->id) }}" class="p-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg transition" title="Tinjau &amp; Audit Keaslian Lengkap">
                                                <i data-lucide="shield-check" class="w-4 h-4"></i>
                                            </a>
                                            <a href="{{ route('officer.documents.download', $doc->id) }}" class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg transition" title="Unduh Berkas ({{ $doc->original_filename ?: 'Berkas' }})">
                                                <i data-lucide="download" class="w-4 h-4"></i>
                                            </a>
                                            <button type="button" onclick="openVerifyModal('{{ $doc->id }}', '{{ addslashes($doc->document_name ?? $doc->requirement?->document_name ?? 'Dokumen') }}', '{{ $doc->status }}', '{{ addslashes($doc->notes ?? '') }}')" class="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold flex items-center gap-1 shadow-sm transition">
                                                <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i>
                                                <span>Kaji</span>
                                            </button>

                                            <!-- Tombol Teruskan ke Legal jika berkas Lolos Validasi -->
                                            @if($doc->canBeForwardedToLegal())
                                                <form action="{{ route('officer.documents.forward-legal', $doc->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <button type="submit" class="px-2 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold flex items-center gap-1 transition" title="Teruskan Berkas Lolos ke Bagian Legal">
                                                        <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                                        <span>Ke Legal</span>
                                                    </button>
                                                </form>
                                            @endif

                                            <!-- Tombol Tindak Lanjut jika Instansi Menolak berkas -->
                                            @if($doc->status === 'ditolak_instansi')
                                                <a href="{{ route('officer.documents.show', $doc->id) }}" class="px-2 py-1.5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold flex items-center gap-1 transition" title="Tindak Lanjuti Penolakan Instansi ke Pelanggan">
                                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                                    <span>Revisi Klien</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-slate-400">
                                        <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2 text-slate-300"></i>
                                        <p class="text-sm font-semibold">Tidak ada berkas yang ditemukan untuk klien ini.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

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

                    <!-- Pilihan Keputusan Status Dokumen & Officer -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Keputusan Hasil Pemeriksaan Dokumen:</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:bg-emerald-50/50 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/30">
                                <input type="radio" name="status" value="approved" id="statusApproved" class="text-emerald-600 focus:ring-emerald-500">
                                <span class="text-xs font-bold text-emerald-800">Lolos Validasi</span>
                            </label>

                            <label class="flex items-center gap-2 p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:bg-rose-50/50 has-[:checked]:border-rose-500 has-[:checked]:bg-rose-50/30">
                                <input type="radio" name="status" value="rejected" id="statusRejected" class="text-rose-600 focus:ring-rose-500">
                                <span class="text-xs font-bold text-rose-800">Perlu Revisi</span>
                            </label>

                            <label class="flex items-center gap-2 p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:bg-sky-50/50 has-[:checked]:border-sky-500 has-[:checked]:bg-sky-50/30">
                                <input type="radio" name="status" value="sedang_diperiksa" id="statusInReview" class="text-sky-600 focus:ring-sky-500">
                                <span class="text-xs font-bold text-sky-800">Sedang Diperiksa</span>
                            </label>

                            <label class="flex items-center gap-2 p-2.5 border border-slate-200 rounded-xl cursor-pointer hover:bg-red-50/50 has-[:checked]:border-red-500 has-[:checked]:bg-red-50/30">
                                <input type="radio" name="status" value="tidak_valid" id="statusInvalid" class="text-red-600 focus:ring-red-500">
                                <span class="text-xs font-bold text-red-800">Tidak Valid</span>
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

            if (status === 'approved' || status === 'valid') {
                document.getElementById('statusApproved').checked = true;
            } else if (status === 'rejected' || status === 'perlu_revisi') {
                document.getElementById('statusRejected').checked = true;
            } else if (status === 'sedang_diperiksa') {
                document.getElementById('statusInReview').checked = true;
            } else if (status === 'tidak_valid') {
                document.getElementById('statusInvalid').checked = true;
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

