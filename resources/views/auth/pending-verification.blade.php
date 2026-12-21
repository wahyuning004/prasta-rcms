<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menunggu Verifikasi Akun - PRASTA SOLUSI (IzinYou)</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon-192.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .text-corporate { color: #0f172a; }
        .bg-corporate { background-color: #0f172a; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col justify-center items-center px-4 py-8 relative">
    <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-slate-200 via-slate-50 to-slate-50 z-0"></div>

    <div class="relative w-full max-w-md z-10">
        <a href="{{ route('home') }}" class="flex items-center justify-center gap-2.5 mb-5">
            <div class="w-10 h-10 rounded-xl bg-white shadow-md border border-sky-100 flex items-center justify-center p-1.5">
                <img src="{{ asset('images/logo-symbol-transparent.png') }}" alt="Prasta Solusi" class="w-full h-full object-contain">
            </div>
            <div class="leading-tight text-left">
                <h1 class="font-black text-base text-slate-900 tracking-tight">
                    PRASTA <span class="text-sky-600">SOLUSI</span> INDONESIA
                </h1>
                <p class="text-[10px] text-slate-500 font-semibold tracking-wider uppercase">Portal Resmi Perizinan (IzinYou)</p>
            </div>
        </a>

        <div class="bg-white px-6 py-7 sm:px-8 shadow-xl rounded-3xl border border-slate-100 text-center">
            <div class="w-16 h-16 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center mx-auto mb-4">
                <i data-lucide="clock-4" class="w-8 h-8"></i>
            </div>

            <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-700 border border-amber-200 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider mb-3">
                Pending Verification
            </span>

            <h2 class="text-xl font-extrabold text-corporate mb-2">Menunggu Verifikasi Akun</h2>

            <p class="text-sm text-slate-600 leading-relaxed mb-5">
                {{ session('success') ?? session('warning') ?? $message }}
            </p>

            @if($user)
                <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 text-left text-xs space-y-2 mb-6">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Nama PIC</span>
                        <span class="font-bold text-slate-800 text-right">{{ $user->name }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Perusahaan</span>
                        <span class="font-bold text-slate-800 text-right">{{ $user->company_name ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Email Kantor</span>
                        <span class="font-mono font-semibold text-slate-700 text-right">{{ $user->email }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">No. WhatsApp</span>
                        <span class="font-mono font-semibold text-slate-700 text-right">{{ $user->phone ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2 pt-2 border-t border-slate-200/70">
                        <span class="text-slate-500">Status Akun</span>
                        <span class="font-bold text-amber-700">Menunggu Verifikasi</span>
                    </div>
                </div>
            @endif

            <div class="space-y-2.5">
                <a href="{{ route('login') }}" class="w-full py-2.5 bg-corporate hover:bg-slate-800 text-white font-bold text-sm rounded-xl shadow-sm transition-all flex items-center justify-center gap-2">
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                    <span>Kembali ke Halaman Login</span>
                </a>
                <a href="{{ route('home') }}" class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs rounded-xl transition-all flex items-center justify-center gap-1.5">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>
        </div>

        <p class="text-center text-[10px] text-slate-400 mt-4">
            &copy; {{ date('Y') }} PT Prasta Solusi Indonesia &bull; Portal Resmi Perizinan (IzinYou)
        </p>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>
