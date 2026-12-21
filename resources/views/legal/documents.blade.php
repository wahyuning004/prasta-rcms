<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kajian Berkas Klien - Legal Specialist IzinYou</title>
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
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-sky-600 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    @include('legal.partials.sidebar')

    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        <header class="min-h-14 py-2.5 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between px-4 sm:px-6 shrink-0 sticky top-0 z-20 gap-2">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleLegalSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-corporate">Kajian Berkas Klien</h2>
                    <p class="text-[11px] text-slate-500 hidden sm:block">Dikelompokkan berdasarkan nama perusahaan.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @include('partials.notification-dropdown')
                <a href="{{ route('legal.dashboard') }}" class="px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1 transition">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Dashboard</span>
                </a>
            </div>
        </header>

        @include('klien.partials.alerts')

        <div class="flex-1 p-4 sm:p-6 space-y-4">
            <!-- Toolbar Filter & Search -->
            <div class="bg-white rounded-2xl p-3.5 border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <a href="{{ route('legal.documents', array_filter(['q' => $search])) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ empty($filterStatus) || $filterStatus === 'all' ? 'bg-corporate text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Semua</a>
                    <a href="{{ route('legal.documents', array_filter(['status' => 'diteruskan_ke_legal', 'q' => $search])) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $filterStatus === 'diteruskan_ke_legal' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Menunggu Legal</a>
                    <a href="{{ route('legal.documents', array_filter(['status' => 'diproses_ke_instansi', 'q' => $search])) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $filterStatus === 'diproses_ke_instansi' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Diproses</a>
                    <a href="{{ route('legal.documents', array_filter(['status' => 'disetujui_instansi', 'q' => $search])) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $filterStatus === 'disetujui_instansi' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Disetujui</a>
                    <a href="{{ route('legal.documents', array_filter(['status' => 'ditolak_instansi', 'q' => $search])) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $filterStatus === 'ditolak_instansi' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Ditolak</a>
                </div>

                <form method="GET" action="{{ route('legal.documents') }}" class="flex items-center gap-2">
                    @if(!empty($filterStatus) && $filterStatus !== 'all')
                        <input type="hidden" name="status" value="{{ $filterStatus }}">
                    @endif
                    <div class="relative">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="Cari perusahaan, PIC, berkas..." class="pl-8 pr-3 py-1.5 text-xs rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-sky-500 w-56 sm:w-64">
                    </div>
                    <button type="submit" class="px-3 py-1.5 bg-corporate hover:bg-slate-800 text-white text-xs font-bold rounded-lg">Cari</button>
                </form>
            </div>

            <!-- Daftar Perusahaan (Grouped) -->
            <div class="space-y-3">
                @forelse($groupedByCompany as $idx => $group)
                    @php
                        $initials = collect(explode(' ', $group->company_name))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'PT';
                    @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                        <!-- Header Baris Perusahaan -->
                        <button type="button" onclick="toggleCompanyGroup({{ $idx }})" class="w-full px-4 sm:px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 hover:bg-slate-50/80 transition text-left">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-xl bg-slate-900 text-white flex items-center justify-center font-bold text-xs shrink-0">{{ $initials }}</div>
                                <div class="min-w-0">
                                    <p class="font-bold text-corporate text-sm truncate">{{ $group->company_name }}</p>
                                    <p class="text-[11px] text-slate-500">PIC: {{ $group->client_name }} &bull; {{ $group->total }} Dokumen</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 flex-wrap">
                                @if($group->pending > 0)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">{{ $group->pending }} Menunggu</span>
                                @endif
                                @if($group->processing > 0)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">{{ $group->processing }} Diproses</span>
                                @endif
                                @if($group->approved > 0)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $group->approved }} Disetujui</span>
                                @endif
                                @if($group->rejected > 0)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">{{ $group->rejected }} Ditolak</span>
                                @endif
                                <span class="px-2.5 py-1 rounded-lg bg-sky-600 text-white text-[11px] font-bold inline-flex items-center gap-1">
                                    <span>Periksa</span>
                                    <i data-lucide="chevron-down" id="chev-{{ $idx }}" class="w-3.5 h-3.5 transition-transform"></i>
                                </span>
                            </div>
                        </button>

                        <!-- Daftar Berkas Perusahaan (Default Terbuka untuk Perusahaan Pertama) -->
                        <div id="company-group-{{ $idx }}" class="{{ $idx === 0 ? '' : 'hidden' }} border-t border-slate-100 divide-y divide-slate-100 bg-slate-50/40">
                            @foreach($group->documents as $doc)
                                @php
                                    $docTitle = $doc->document_name ?? $doc->req_document_name ?? basename($doc->file_path);
                                    $m = $doc->statusMeta();
                                @endphp
                                <div class="px-4 sm:px-5 py-3 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 hover:bg-white transition">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-corporate text-xs">{{ $docTitle }}</span>
                                            <span class="font-mono text-[10px] font-bold text-sky-700 bg-sky-50 border border-sky-200 px-1.5 py-0.5 rounded">v{{ $doc->version ?? 1 }}</span>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full border {{ $m['badge'] }}">{{ $m['label'] }}</span>
                                        </div>
                                        <p class="text-[10px] text-slate-400 mt-0.5">
                                            <span class="font-mono font-semibold text-slate-500">{{ $doc->order_number ?? '-' }}</span>
                                            &bull; {{ $doc->req_document_type ?? $doc->document_type ?? 'Persyaratan Teknis' }}
                                            &bull; {{ date('d M Y, H:i', strtotime($doc->updated_at ?? $doc->created_at)) }}
                                            @if($doc->instansi_notes)
                                                &bull; <span class="text-slate-600 italic">"{{ \Illuminate\Support\Str::limit($doc->instansi_notes, 60) }}"</span>
                                            @endif
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0 flex-wrap">
                                        <a href="{{ route('legal.document.preview', $doc->id) }}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-corporate border border-slate-200 rounded-lg text-[11px] font-bold inline-flex items-center gap-1 transition">
                                            <i data-lucide="eye" class="w-3 h-3 text-sky-600"></i>
                                            <span>Lihat</span>
                                        </a>
                                        <a href="{{ route('documents.current.download', $doc->id) }}" class="px-2.5 py-1 bg-white hover:bg-slate-100 text-corporate border border-slate-200 rounded-lg text-[11px] font-bold inline-flex items-center gap-1 transition">
                                            <i data-lucide="download" class="w-3 h-3 text-sky-600"></i>
                                            <span>Unduh</span>
                                        </a>
                                        <button type="button" onclick="openVerifyModal({{ json_encode(['id' => $doc->id, 'title' => $docTitle, 'company_name' => $group->company_name, 'order_number' => $doc->order_number, 'status' => $doc->status]) }})" class="px-2.5 py-1 bg-sky-600 hover:bg-sky-500 text-white rounded-lg text-[11px] font-bold inline-flex items-center gap-1 transition">
                                            <i data-lucide="clipboard-check" class="w-3 h-3"></i>
                                            <span>Tindak Lanjut</span>
                                        </button>
                                        <a href="{{ route('legal.document.bak', $doc->id) }}" target="_blank" class="px-2.5 py-1 bg-corporate hover:bg-slate-800 text-white rounded-lg text-[11px] font-bold inline-flex items-center gap-1 transition">
                                            <i data-lucide="printer" class="w-3 h-3 text-gold"></i>
                                            <span>BAK</span>
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-2xl p-10 border border-dashed border-slate-200 text-center text-xs text-slate-400">
                        Tidak ada berkas perusahaan yang diteruskan pada filter ini.
                    </div>
                @endforelse
            </div>
        </div>
    </main>

    <!-- Modal Tindak Lanjut (Hanya 3 Tombol: Diproses, Disetujui, Ditolak) -->
    <div id="verifyModal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100 relative">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-sky-100 text-sky-700 flex items-center justify-center shrink-0">
                        <i data-lucide="landmark" class="w-4 h-4"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-corporate text-sm truncate" id="modalDocTitle">Tindak Lanjut Berkas</h3>
                        <p class="text-[11px] text-slate-400 truncate" id="modalCompanyInfo">-</p>
                    </div>
                </div>
                <button type="button" onclick="closeVerifyModal()" class="text-slate-400 hover:text-slate-600 p-1 shrink-0">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="verifyForm" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="status" id="verifyStatusInput" value="diproses_ke_instansi">

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Catatan / Keterangan</label>
                    <textarea name="notes" id="verifyNotes" rows="3" placeholder="Tuliskan catatan proses, nomor persetujuan, atau alasan penolakan (wajib jika ditolak)..." class="w-full text-xs p-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-sky-500"></textarea>
                </div>

                <!-- 3 Button Aksi Langsung -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="submitLegalAction('diproses_ke_instansi')" class="py-2.5 px-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-[11px] rounded-xl shadow-xs transition flex items-center justify-center gap-1">
                        <i data-lucide="send" class="w-3.5 h-3.5"></i>
                        <span>Diproses</span>
                    </button>
                    <button type="button" onclick="submitLegalAction('disetujui_instansi')" class="py-2.5 px-2 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[11px] rounded-xl shadow-xs transition flex items-center justify-center gap-1">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                        <span>Disetujui</span>
                    </button>
                    <button type="button" onclick="submitLegalAction('ditolak_instansi')" class="py-2.5 px-2 bg-rose-600 hover:bg-rose-500 text-white font-bold text-[11px] rounded-xl shadow-xs transition flex items-center justify-center gap-1">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        <span>Ditolak</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function toggleCompanyGroup(idx) {
            const panel = document.getElementById('company-group-' + idx);
            const chev = document.getElementById('chev-' + idx);
            if (!panel) return;
            panel.classList.toggle('hidden');
            if (chev) chev.classList.toggle('rotate-180');
        }

        function openVerifyModal(doc) {
            document.getElementById('modalDocTitle').innerText = doc.title || 'Dokumen Teknis';
            document.getElementById('modalCompanyInfo').innerText = (doc.company_name || '-') + ' (' + (doc.order_number || '-') + ')';
            document.getElementById('verifyNotes').value = '';
            document.getElementById('verifyForm').action = '/legal/document/' + doc.id + '/verify';
            document.getElementById('verifyModal').classList.remove('hidden');
            if (window.lucide) lucide.createIcons();
        }

        function closeVerifyModal() {
            document.getElementById('verifyModal').classList.add('hidden');
        }

        function submitLegalAction(targetStatus) {
            const notes = document.getElementById('verifyNotes');
            if (targetStatus === 'ditolak_instansi' && (!notes.value || notes.value.trim() === '')) {
                notes.focus();
                notes.classList.add('border-rose-500');
                alert('Alasan penolakan wajib diisi.');
                return;
            }
            document.getElementById('verifyStatusInput').value = targetStatus;
            document.getElementById('verifyForm').submit();
        }
    </script>
</body>
</html>
