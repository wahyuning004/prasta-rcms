<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - PRASTA SOLUSI (IzinYou)</title>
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

        <div class="bg-white px-6 py-7 sm:px-8 shadow-xl rounded-3xl border border-slate-100">
            <div class="text-center mb-5">
                <div class="w-14 h-14 rounded-2xl bg-sky-50 border border-sky-200 text-sky-600 flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="key-round" class="w-7 h-7"></i>
                </div>
                <h2 class="text-xl font-extrabold text-corporate">Lupa Password</h2>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Masukkan nomor WhatsApp yang terdaftar. Petugas dokumen kami akan mengirimkan tautan perubahan password melalui WhatsApp.
                </p>
            </div>

            @if(session('success'))
                <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-start gap-2">
                    <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-start gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <form action="{{ route('password.forgot.post') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="forgotPhone" class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i data-lucide="phone" class="h-4 w-4 text-sky-600"></i>
                        </div>
                        <input id="forgotPhone" name="phone" type="tel" required value="{{ old('phone') }}"
                               placeholder="08xxxxxxxxxx"
                               class="w-full pl-9 pr-3 py-2.5 text-sm rounded-xl border bg-slate-50 border-slate-200 focus:bg-white focus:border-sky-500 focus:outline-none @error('phone') border-rose-400 bg-rose-50 @enderror">
                    </div>
                    @error('phone')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="w-full py-2.5 bg-corporate hover:bg-slate-800 text-white font-bold text-sm rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    <span>Kirim Permintaan ke Petugas</span>
                </button>
            </form>

            <div class="mt-5 text-center">
                <a href="{{ route('login') }}" class="text-xs font-semibold text-slate-500 hover:text-corporate inline-flex items-center gap-1">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali ke Halaman Login</span>
                </a>
            </div>
        </div>
    </div>

    <script>lucide.createIcons();</script>
</body>
</html>
