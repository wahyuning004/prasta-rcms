<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Ditolak - PRASTA SOLUSI (IzinYou)</title>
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

    <div class="relative w-full max-w-lg z-10">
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
                <div class="w-16 h-16 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="x-circle" class="w-8 h-8"></i>
                </div>
                <span class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-700 border border-rose-200 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider mb-2">
                    Ditolak
                </span>
                <h2 class="text-xl font-extrabold text-corporate">Pendaftaran Akun Ditolak</h2>
                <p class="text-xs text-slate-500 mt-1">Akun Anda belum dapat mengakses Dashboard Pelanggan.</p>
            </div>

            <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 mb-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-rose-700 mb-1">Alasan Penolakan dari Tim Marketing</p>
                <p class="text-sm text-rose-900 leading-relaxed">{{ $user->rejection_reason ?? 'Data pendaftaran tidak valid atau belum memenuhi persyaratan.' }}</p>
            </div>

            @if ($errors->any())
                <div class="mb-4 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs space-y-1">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('verification.resubmit') }}" method="POST" class="space-y-3.5">
                @csrf
                <p class="text-xs font-bold text-slate-700 border-t border-slate-100 pt-4">Perbaiki Data &amp; Ajukan Ulang</p>

                <div>
                    <label for="resubmitName" class="block text-xs font-semibold text-slate-700 mb-1">Nama PIC</label>
                    <input id="resubmitName" name="name" type="text" required value="{{ old('name', $user->name) }}"
                           class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-sky-500 focus:outline-none">
                </div>

                <div>
                    <label for="resubmitCompany" class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan</label>
                    <input id="resubmitCompany" name="company" type="text" required value="{{ old('company', $user->company_name) }}"
                           class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-sky-500 focus:outline-none">
                </div>

                <div>
                    <label for="resubmitPhone" class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp</label>
                    <input id="resubmitPhone" name="phone" type="tel" required value="{{ old('phone', $user->phone) }}"
                           class="w-full px-3 py-2 text-sm rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-sky-500 focus:outline-none">
                </div>

                <button type="submit" class="w-full py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold text-sm rounded-xl shadow-sm transition-all flex items-center justify-center gap-2">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    <span>Ajukan Ulang Verifikasi</span>
                </button>
            </form>

            <div class="mt-4 text-center">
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
