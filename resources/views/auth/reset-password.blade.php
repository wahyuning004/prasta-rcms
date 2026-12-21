<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Password Baru - PRASTA SOLUSI (IzinYou)</title>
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
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="shield-check" class="w-7 h-7"></i>
                </div>
                <h2 class="text-xl font-extrabold text-corporate">Buat Password Baru</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Akun: <strong class="text-slate-700">{{ $resetRequest->user->name }}</strong> ({{ $resetRequest->phone }})
                </p>
            </div>

            <form action="{{ route('password.reset.post', ['token' => $token]) }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="newPassword" class="block text-xs font-bold text-slate-700 mb-1">Password Baru <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input id="newPassword" name="password" type="password" required placeholder="Min. 8 karakter (huruf & angka)"
                               class="w-full pl-3 pr-10 py-2.5 text-sm rounded-xl border bg-slate-50 border-slate-200 focus:bg-white focus:border-sky-500 focus:outline-none @error('password') border-rose-400 bg-rose-50 @enderror">
                        <button type="button" onclick="togglePass('newPassword', 'eyeNewPass')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700">
                            <i data-lucide="eye" id="eyeNewPass" class="w-4 h-4"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-[11px] text-rose-500 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="confirmNewPassword" class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Password Baru <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <input id="confirmNewPassword" name="password_confirmation" type="password" required placeholder="Ulangi password baru"
                               class="w-full pl-3 pr-10 py-2.5 text-sm rounded-xl border bg-slate-50 border-slate-200 focus:bg-white focus:border-sky-500 focus:outline-none">
                        <button type="button" onclick="togglePass('confirmNewPassword', 'eyeConfirmPass')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700">
                            <i data-lucide="eye" id="eyeConfirmPass" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold text-sm rounded-xl shadow-md transition-all flex items-center justify-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Simpan Password Baru</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();
        function togglePass(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            const isPass = input.type === 'password';
            input.type = isPass ? 'text' : 'password';
            icon.setAttribute('data-lucide', isPass ? 'eye-off' : 'eye');
            lucide.createIcons();
        }
    </script>
</body>
</html>
