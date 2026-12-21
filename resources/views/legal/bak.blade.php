<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara Kajian (BAK) - Legal Specialist IzinYou</title>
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
        <header class="min-h-16 lg:h-20 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between px-4 sm:px-8 py-3 lg:py-0 shrink-0 sticky top-0 z-20 gap-3">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleLegalSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h2 class="text-base sm:text-xl font-bold text-corporate">Berita Acara Kajian (BAK)</h2>
                    <p class="text-xs text-slate-500 mt-0.5 hidden sm:block">Penerbitan dan cetak dokumen Berita Acara Kajian resmi per berkas teknis.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @include('partials.notification-dropdown')
                <a href="{{ route('legal.dashboard') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Dashboard</span>
                </a>
            </div>
        </header>

        @include('klien.partials.alerts')

        <div class="flex-1 p-4 sm:p-6 lg:p-8 pt-4">
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-2.5 px-4">Nama Berkas Teknis</th>
                                <th class="py-2.5 px-4">Perusahaan Klien</th>
                                <th class="py-2.5 px-4">No. Order</th>
                                <th class="py-2.5 px-4">Status</th>
                                <th class="py-2.5 px-4 text-right">Cetak BAK</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($documents as $doc)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="py-3 px-4 font-bold text-corporate">{{ $doc->document_name ?? $doc->req_document_name ?? basename($doc->file_path) }}</td>
                                    <td class="py-3 px-4 text-slate-600">{{ $doc->company_name ?? '-' }}</td>
                                    <td class="py-3 px-4 font-mono text-slate-600">{{ $doc->order_number ?? '-' }}</td>
                                    <td class="py-3 px-4">
                                        @php $m = $doc->statusMeta(); @endphp
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $m['badge'] }}">{{ $m['label'] }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <a href="{{ route('legal.document.bak', $doc->id) }}" target="_blank" class="px-3 py-1.5 bg-corporate hover:bg-slate-800 text-white rounded-xl text-xs font-bold inline-flex items-center gap-1.5 transition">
                                            <i data-lucide="printer" class="w-3.5 h-3.5 text-gold"></i>
                                            <span>Cetak BAK</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-slate-400">Belum ada berkas yang tersedia untuk dicetak BAK.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>
