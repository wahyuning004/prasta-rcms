<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progres &amp; Hasil Proyek - Legal Specialist IzinYou</title>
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
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-sky-600 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    @include('legal.partials.sidebar')

    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        <header class="min-h-16 lg:h-20 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between px-4 sm:px-8 py-3 lg:py-0 shrink-0 sticky top-0 z-20 gap-3">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleLegalSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h2 class="text-base sm:text-xl font-bold text-corporate">Progres &amp; Hasil Proyek</h2>
                    <p class="text-xs text-slate-500 mt-0.5 hidden sm:block">Perbarui tahapan pengerjaan dan serahkan hasil resmi instansi ke bagian Dokumen.</p>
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

        <div class="flex-1 p-4 sm:p-6 lg:p-8 pt-4 space-y-6">
            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center gap-2 pb-4 mb-5 border-b border-slate-100">
                    <i data-lucide="git-merge" class="w-5 h-5 text-sky-600"></i>
                    <div>
                        <h3 class="text-base font-bold text-corporate">Perbarui Progres Pengerjaan Proyek</h3>
                        <p class="text-xs text-slate-500">Perbarui tahapan pengerjaan klien secara real-time.</p>
                    </div>
                </div>
                <form action="{{ route('legal.tracking.update') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Pesanan *</label>
                        <select name="order_id" required class="w-full text-xs px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50">
                            @foreach($orders as $ord)
                                <option value="{{ $ord->id }}">{{ $ord->order_number }} - {{ $ord->company_name ?? $ord->client_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tahapan *</label>
                        <select name="stage_name" required class="w-full text-xs px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50">
                            @foreach($stages as $st)
                                <option value="{{ $st['code'] }}">{{ $st['order'] }}. {{ $st['name'] }} ({{ $st['percentage'] }}%)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Tahap *</label>
                        <select name="stage_status" required class="w-full text-xs px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50">
                            <option value="in_progress">Sedang Berjalan</option>
                            <option value="completed" selected>Selesai</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan *</label>
                        <div class="flex gap-2">
                            <input type="text" name="description" required placeholder="Catatan pembaruan..." class="flex-1 text-xs px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50">
                            <button type="submit" class="px-4 py-2.5 bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold rounded-xl shrink-0">Simpan</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center gap-2 pb-4 mb-4 border-b border-slate-100">
                    <i data-lucide="award" class="w-5 h-5 text-sky-600"></i>
                    <div>
                        <h3 class="text-base font-bold text-corporate">Unggah Hasil Resmi Instansi</h3>
                        <p class="text-xs text-slate-500">Pilih pesanan untuk mengunggah SK / hasil resmi dan menyerahkannya ke Document Officer.</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <select id="legalResultOrderSelect" class="flex-1 text-xs px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none">
                        @foreach($orders as $ord)
                            <option value="{{ $ord->id }}">{{ $ord->order_number }} - {{ $ord->company_name ?? $ord->client_name }}</option>
                        @endforeach
                    </select>
                    <button type="button" onclick="const val = document.getElementById('legalResultOrderSelect').value; if(val) window.location.href='/officer/projek/' + val + '/hasil-layanan';" class="px-4 py-2.5 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5 transition shadow-sm shrink-0">
                        <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                        <span>Unggah Hasil &amp; Serahkan ke Dokumen</span>
                    </button>
                </div>
            </div>
        </div>
    </main>

    <script>lucide.createIcons();</script>
</body>
</html>
