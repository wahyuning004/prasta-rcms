<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Lupa Password (WA) - Officer IzinYou</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .text-corporate { color: #0f172a; }
        .bg-corporate { background-color: #0f172a; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    @include('officer.partials.sidebar')

    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        <header class="min-h-16 lg:h-18 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shrink-0 sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleOfficerSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-corporate">Permintaan Lupa Password (WhatsApp)</h2>
                    <p class="text-xs text-slate-500 hidden sm:block">Kirim link perubahan password yang aman ke nomor WhatsApp pelanggan.</p>
                </div>
            </div>
            <a href="{{ route('officer.dashboard') }}" class="px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali</span>
            </a>
        </header>

        @include('officer.partials.alerts')

        <div class="flex-1 p-4 sm:p-6 space-y-5">
            {{-- Panel Link Reset Baru yang baru saja dibuat --}}
            @if(session('wa_reset_link'))
                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-emerald-800 mb-1">Link Reset Password untuk {{ session('wa_target_name') }} (berlaku 24 jam)</p>
                        <input type="text" readonly value="{{ session('wa_reset_link') }}" id="generatedResetLink"
                               class="w-full md:w-[460px] px-3 py-1.5 text-xs font-mono bg-white border border-emerald-300 rounded-lg text-slate-700">
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('generatedResetLink').value); this.textContent='Tersalin!';"
                                class="px-3 py-2 bg-white hover:bg-emerald-100 text-emerald-800 border border-emerald-300 rounded-xl text-xs font-bold transition">
                            Salin Link
                        </button>
                        <a href="{{ session('wa_me_url') }}" target="_blank" rel="noopener noreferrer"
                           class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold inline-flex items-center gap-1.5 shadow-sm transition">
                            <i data-lucide="message-circle" class="w-4 h-4"></i>
                            <span>Kirim via WhatsApp</span>
                        </a>
                    </div>
                </div>
            @endif

            {{-- Ringkasan Status --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Permintaan</p>
                    <p class="text-2xl font-extrabold text-corporate mt-1">{{ $statusCounts['all'] ?? 0 }}</p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-amber-200/80 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Menunggu Petugas</p>
                    <p class="text-2xl font-extrabold text-amber-700 mt-1">{{ $statusCounts['pending'] ?? 0 }}</p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-blue-200/80 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Link Terkirim</p>
                    <p class="text-2xl font-extrabold text-blue-700 mt-1">{{ $statusCounts['link_sent'] ?? 0 }}</p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-emerald-200/80 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Selesai</p>
                    <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $statusCounts['completed'] ?? 0 }}</p>
                </div>
            </div>

            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-sm space-y-4">
                <form method="GET" action="{{ route('officer.password-resets.index') }}" class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-1">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        <input type="text" name="q" value="{{ $search ?? '' }}"
                               placeholder="Cari nomor WhatsApp, nama PIC, perusahaan, atau email..."
                               class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:outline-none">
                    </div>
                    <select name="status" class="px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:outline-none">
                        <option value="all" {{ ($statusFilter ?? 'all') === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="pending" {{ ($statusFilter ?? '') === 'pending' ? 'selected' : '' }}>Menunggu Petugas</option>
                        <option value="link_sent" {{ ($statusFilter ?? '') === 'link_sent' ? 'selected' : '' }}>Link Terkirim</option>
                        <option value="completed" {{ ($statusFilter ?? '') === 'completed' ? 'selected' : '' }}>Selesai</option>
                        <option value="rejected" {{ ($statusFilter ?? '') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-corporate hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition">
                        Filter Data
                    </button>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/70 border-b border-slate-100 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-2.5 px-4">Akun &amp; Perusahaan</th>
                                <th class="py-2.5 px-4">Nomor WhatsApp</th>
                                <th class="py-2.5 px-4">Tanggal Permintaan</th>
                                <th class="py-2.5 px-4">Status</th>
                                <th class="py-2.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($resetRequests as $req)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3 px-4">
                                        @if($req->user)
                                            <p class="font-bold text-corporate text-xs">{{ $req->user->name }}</p>
                                            <p class="text-[11px] text-slate-500">{{ $req->user->company_name ?? '-' }} &bull; {{ $req->user->email }}</p>
                                        @else
                                            <p class="font-semibold text-rose-600 text-xs">Nomor tidak terdaftar</p>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-xs font-mono font-semibold text-slate-700">
                                        {{ $req->phone }}
                                    </td>
                                    <td class="py-3 px-4 text-xs text-slate-500">
                                        {{ $req->created_at?->format('d M Y, H:i') }} WIB
                                        @if($req->handler)
                                            <span class="block text-[10px] text-slate-400">Petugas: {{ $req->handler->name }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($req->status === 'completed')
                                            <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                Selesai
                                            </span>
                                        @elseif($req->status === 'link_sent')
                                            <span class="inline-flex items-center gap-1 bg-blue-50 text-blue-700 border border-blue-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                Link Terkirim
                                            </span>
                                            @if($req->expires_at)
                                                <span class="block text-[10px] text-slate-400 mt-0.5">s/d {{ $req->expires_at->format('d M, H:i') }} WIB</span>
                                            @endif
                                        @elseif($req->status === 'rejected')
                                            <span class="inline-flex items-center gap-1 bg-rose-50 text-rose-700 border border-rose-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                Ditolak
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                Menunggu Petugas
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                                        @if($req->user && in_array($req->status, ['pending', 'link_sent'], true))
                                            <form action="{{ route('officer.password-resets.send', $req->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-xs font-bold inline-flex items-center gap-1 shadow-sm transition">
                                                    <i data-lucide="send" class="w-3.5 h-3.5"></i>
                                                    <span>{{ $req->status === 'link_sent' ? 'Kirim Ulang Link WA' : 'Buat & Kirim Link WA' }}</span>
                                                </button>
                                            </form>
                                        @endif

                                        @if($req->status === 'pending')
                                            <form action="{{ route('officer.password-resets.reject', $req->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold transition">
                                                    Tolak
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-xs text-slate-400">Belum ada permintaan lupa password.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(method_exists($resetRequests, 'links'))
                    <div class="pt-2">{{ $resetRequests->links() }}</div>
                @endif
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>
