<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Masuk / Daftar - PRASTA SOLUSI (IzinYou)</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon-192.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .text-corporate { color: #0f172a; }
        .bg-corporate { background-color: #0f172a; }
        .input-compact {
            transition: all 0.15s ease-in-out;
        }
        .input-compact:focus {
            box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.2);
        }
        /* Scale down reCAPTCHA on small mobile viewports to prevent overflow */
        .recaptcha-wrapper {
            transform-origin: center center;
            transform: scale(0.85);
            margin: -4px 0;
        }
        @media (max-height: 700px) {
            .recaptcha-wrapper {
                transform: scale(0.78);
                margin: -7px 0;
            }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-sky-500 selection:text-white h-[100dvh] max-h-[100dvh] overflow-hidden flex flex-col justify-center items-center px-3 py-2 sm:px-6 relative">

    <!-- Subtle Ambient Glows -->
    <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-slate-200 via-slate-50 to-slate-50 z-0"></div>
    <div class="absolute top-0 right-0 w-80 h-80 bg-sky-100 rounded-full mix-blend-multiply filter blur-3xl opacity-40 pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-72 h-72 bg-blue-100 rounded-full mix-blend-multiply filter blur-3xl opacity-30 pointer-events-none"></div>

    @php
        $isRegisterTab = old('is_register') === '1' 
            || session('active_tab') === 'register' 
            || ($activeTab ?? 'login') === 'register' 
            || $errors->has('name') 
            || $errors->has('company') 
            || $errors->has('password_confirmation') 
            || $errors->has('terms');
    @endphp

    <!-- Main Container (Zero Scroll, Fits in 1 Viewport) -->
    <div class="relative w-full max-w-[420px] sm:max-w-md z-10 flex flex-col my-auto">

        <!-- Compact Brand Header -->
        <a href="/" class="flex items-center justify-center gap-2.5 mb-2.5 sm:mb-3 group cursor-pointer">
            <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-white shadow-md border border-sky-100 flex items-center justify-center p-1.5 group-hover:scale-105 transition-transform">
                <img src="{{ asset('images/logo-symbol-transparent.png') }}" alt="Prasta Solusi" class="w-full h-full object-contain">
            </div>
            <div class="leading-tight text-left">
                <h1 class="font-black text-sm sm:text-base text-slate-900 tracking-tight">
                    PRASTA <span class="text-sky-600">SOLUSI</span> INDONESIA
                </h1>
                <p class="text-[9px] sm:text-[10px] text-slate-500 font-semibold tracking-wider uppercase">Portal Resmi Perizinan (IzinYou)</p>
            </div>
        </a>

        <!-- Card Container -->
        <div class="bg-white px-4 py-3.5 sm:px-6 sm:py-5 shadow-xl sm:shadow-2xl rounded-2xl sm:rounded-3xl border border-slate-100/80">

            <!-- Tab Switcher: [ Masuk ] [ Daftar ] -->
            <div class="grid grid-cols-2 p-1 bg-slate-100 rounded-xl mb-3 text-xs font-bold">
                <button type="button" id="tabBtnLogin" onclick="switchAuthTab('login')" 
                    class="py-1.5 rounded-lg transition-all flex items-center justify-center gap-1.5 {{ !$isRegisterTab ? 'bg-white text-corporate shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                    <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                    <span>Masuk</span>
                </button>
                <button type="button" id="tabBtnRegister" onclick="switchAuthTab('register')" 
                    class="py-1.5 rounded-lg transition-all flex items-center justify-center gap-1.5 {{ $isRegisterTab ? 'bg-white text-corporate shadow-xs' : 'text-slate-500 hover:text-slate-800' }}">
                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                    <span>Daftar</span>
                </button>
            </div>

            {{-- Compact Alert Notifications --}}
            @if (session('error'))
                <div class="mb-2 py-1 px-2.5 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg text-[11px] flex items-center gap-2">
                    <i data-lucide="alert-triangle" class="w-3.5 h-3.5 text-amber-600 shrink-0"></i>
                    <span class="truncate">{{ session('error') }}</span>
                </div>
            @endif

            @if (session('success'))
                <div class="mb-2 py-1 px-2.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-[11px] flex items-center gap-2">
                    <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                    <span class="truncate">{{ session('success') }}</span>
                </div>
            @endif

            <!-- TAB 1: FORM LOGIN (MASUK) -->
            <div id="authLoginPane" class="{{ $isRegisterTab ? 'hidden' : 'block' }}">
                <form class="space-y-2.5 sm:space-y-3" action="{{ route('login.post') }}" method="POST" id="loginForm">
                    @csrf

                    <!-- Nomor WhatsApp -->
                    <div>
                        <label for="loginPhone" class="block text-[11px] sm:text-xs font-bold text-slate-700 mb-1">
                            Nomor WhatsApp <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative rounded-lg shadow-xs">
                            <div class="absolute inset-y-0 left-0 pl-2.5 sm:pl-3 flex items-center pointer-events-none">
                                <i data-lucide="phone" class="h-4 w-4 text-sky-600"></i>
                            </div>
                            <input 
                                id="loginPhone" 
                                name="phone" 
                                type="text" 
                                placeholder="08xxxxxxxxxx"
                                autocomplete="tel" 
                                required 
                                value="{{ old('phone', old('email', old('login'))) }}"
                                class="input-compact block w-full pl-8 sm:pl-9 pr-3 py-1.5 sm:py-2 text-xs sm:text-sm border rounded-lg sm:rounded-xl bg-slate-50 border-slate-200 focus:outline-none focus:border-sky-500 focus:bg-white @if($errors->has('phone') || $errors->has('email')) border-rose-400 bg-rose-50 @endif"
                            >
                        </div>
                        @if($errors->has('phone'))
                            <p class="text-[10px] sm:text-xs text-rose-500 mt-0.5 font-medium">{{ $errors->first('phone') }}</p>
                        @elseif($errors->has('email') && !$isRegisterTab)
                            <p class="text-[10px] sm:text-xs text-rose-500 mt-0.5 font-medium">{{ $errors->first('email') }}</p>
                        @endif
                    </div>

                    <!-- Password -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="loginPassword" class="text-[11px] sm:text-xs font-bold text-slate-700">Password <span class="text-rose-500">*</span></label>
                            <a href="{{ route('password.forgot') }}" class="text-[10px] sm:text-[11px] text-sky-600 font-semibold hover:underline">Lupa Password?</a>
                        </div>
                        <div class="relative rounded-lg shadow-xs">
                            <div class="absolute inset-y-0 left-0 pl-2.5 sm:pl-3 flex items-center pointer-events-none">
                                <i data-lucide="lock" class="h-4 w-4 text-slate-400"></i>
                            </div>
                            <input 
                                id="loginPassword" 
                                name="password" 
                                type="password" 
                                autocomplete="current-password" 
                                required 
                                placeholder="Masukkan password"
                                class="input-compact block w-full pl-8 sm:pl-9 pr-8 sm:pr-9 py-1.5 sm:py-2 text-xs sm:text-sm border rounded-lg sm:rounded-xl bg-slate-50 border-slate-200 focus:outline-none focus:border-sky-500 focus:bg-white"
                            >
                            <button type="button" onclick="togglePasswordVisibility('loginPassword', 'eyeIconLogin')" class="absolute inset-y-0 right-0 pr-2.5 sm:pr-3 flex items-center text-slate-400 hover:text-slate-700">
                                <i data-lucide="eye" id="eyeIconLogin" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center justify-between pt-0.5">
                        <label class="flex items-center gap-1.5 cursor-pointer text-[11px] text-slate-600">
                            <input type="checkbox" name="remember-me" class="rounded text-sky-600 focus:ring-0 w-3.5 h-3.5">
                            <span>Ingat Saya</span>
                        </label>
                        <span class="text-[10px] text-slate-400 flex items-center gap-1">
                            <i data-lucide="shield-check" class="w-3 h-3 text-sky-600"></i> 2FA OTP Protected
                        </span>
                    </div>

                    <!-- reCAPTCHA v2 (Scaled Compact) -->
                    <div class="flex justify-center my-0.5 overflow-hidden">
                        <div class="recaptcha-wrapper">
                            <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key', env('RECAPTCHA_SITE_KEY', '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI')) }}"></div>
                        </div>
                    </div>
                    @error('g-recaptcha-response')
                        <p class="text-[10px] text-rose-500 text-center font-medium">{{ $message }}</p>
                    @enderror

                    <!-- Tombol Masuk -->
                    <button type="submit" id="submitLoginBtn" class="w-full py-2 sm:py-2.5 bg-corporate hover:bg-slate-800 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all flex items-center justify-center gap-1.5">
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        <span>Masuk ke Akun</span>
                    </button>

                    <p class="text-center text-[11px] text-slate-500 pt-1">
                        Belum memiliki akun?
                        <button type="button" onclick="switchAuthTab('register')" class="text-sky-600 font-bold hover:underline">Daftar Sekarang &rarr;</button>
                    </p>
                </form>
            </div>

            <!-- TAB 2: FORM REGISTER (DAFTAR) -->
            <div id="authRegisterPane" class="{{ $isRegisterTab ? 'block' : 'hidden' }}">
                <form class="space-y-2 sm:space-y-2.5" action="{{ route('register.post') }}" method="POST" id="registerForm">
                    @csrf
                    <input type="hidden" name="is_register" value="1">
                    <input type="hidden" name="device_fingerprint" id="regDeviceFingerprint" value="">
                    <input type="hidden" name="device_name" id="regDeviceName" value="">

                    <!-- Grid Baris 1: Nama PIC & Perusahaan -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="regName" class="block text-[10px] sm:text-[11px] font-bold text-slate-700 mb-0.5">Nama PIC <span class="text-rose-500">*</span></label>
                            <input 
                                id="regName" 
                                name="name" 
                                type="text" 
                                required 
                                maxlength="100"
                                value="{{ old('name') }}" 
                                placeholder="Nama Lengkap" 
                                class="input-compact block w-full px-2.5 py-1.5 text-xs border rounded-lg bg-slate-50 border-slate-200 focus:outline-none focus:border-sky-500 focus:bg-white @error('name') border-rose-400 bg-rose-50 @enderror"
                            >
                            @error('name')
                                <p class="text-[9px] text-rose-500 mt-0.5 font-medium truncate">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="regCompany" class="block text-[10px] sm:text-[11px] font-bold text-slate-700 mb-0.5">Perusahaan <span class="text-rose-500">*</span></label>
                            <input 
                                id="regCompany" 
                                name="company" 
                                type="text" 
                                required 
                                maxlength="150"
                                value="{{ old('company') }}" 
                                placeholder="PT / CV Mitra" 
                                class="input-compact block w-full px-2.5 py-1.5 text-xs border rounded-lg bg-slate-50 border-slate-200 focus:outline-none focus:border-sky-500 focus:bg-white @error('company') border-rose-400 bg-rose-50 @enderror"
                            >
                            @error('company')
                                <p class="text-[9px] text-rose-500 mt-0.5 font-medium truncate">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Grid Baris 2: Email & WhatsApp -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="regEmail" class="block text-[10px] sm:text-[11px] font-bold text-slate-700 mb-0.5">Email Kantor <span class="text-rose-500">*</span></label>
                            <input 
                                id="regEmail" 
                                name="email" 
                                type="email" 
                                required 
                                value="{{ old('email') }}" 
                                placeholder="pic@ptmitra.com" 
                                class="input-compact block w-full px-2.5 py-1.5 text-xs border rounded-lg bg-slate-50 border-slate-200 focus:outline-none focus:border-sky-500 focus:bg-white @if($isRegisterTab && $errors->has('email')) border-rose-400 bg-rose-50 @endif"
                            >
                            @if($isRegisterTab && $errors->has('email'))
                                <p class="text-[9px] text-rose-500 mt-0.5 font-medium leading-tight">{{ $errors->first('email') }}</p>
                            @endif
                        </div>
                        <div>
                            <label for="regPhone" class="block text-[10px] sm:text-[11px] font-bold text-slate-700 mb-0.5">No. WhatsApp <span class="text-rose-500">*</span></label>
                            <input 
                                id="regPhone" 
                                name="phone" 
                                type="tel" 
                                required 
                                value="{{ old('phone') }}" 
                                placeholder="08xxxxxxxxxx" 
                                class="input-compact block w-full px-2.5 py-1.5 text-xs border rounded-lg bg-slate-50 border-slate-200 focus:outline-none focus:border-sky-500 focus:bg-white @if($isRegisterTab && $errors->has('phone')) border-rose-400 bg-rose-50 @endif"
                            >
                            @if($isRegisterTab && $errors->has('phone'))
                                <p class="text-[9px] text-rose-500 mt-0.5 font-medium leading-tight">{{ $errors->first('phone') }}</p>
                            @endif
                        </div>
                    </div>

                    <!-- Grid Baris 3: Password & Konfirmasi -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="regPassword" class="block text-[10px] sm:text-[11px] font-bold text-slate-700 mb-0.5">Password <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input 
                                    id="regPassword" 
                                    name="password" 
                                    type="password" 
                                    required 
                                    placeholder="Min. 8 kar" 
                                    class="input-compact block w-full pl-2.5 pr-8 py-1.5 text-xs border rounded-lg bg-slate-50 border-slate-200 focus:outline-none focus:border-sky-500 focus:bg-white @error('password') border-rose-400 bg-rose-50 @enderror"
                                >
                                <button type="button" onclick="togglePasswordVisibility('regPassword', 'eyeIconRegPassword')" aria-label="Tampilkan atau sembunyikan password" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-700">
                                    <i data-lucide="eye" id="eyeIconRegPassword" class="h-3.5 w-3.5"></i>
                                </button>
                            </div>
                            @error('password')
                                <p class="text-[9px] text-rose-500 mt-0.5 font-medium leading-tight">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="regConfirm" class="block text-[10px] sm:text-[11px] font-bold text-slate-700 mb-0.5">Konfirmasi <span class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input 
                                    id="regConfirm" 
                                    name="password_confirmation" 
                                    type="password" 
                                    required 
                                    placeholder="Ulangi pass" 
                                    class="input-compact block w-full pl-2.5 pr-8 py-1.5 text-xs border rounded-lg bg-slate-50 border-slate-200 focus:outline-none focus:border-sky-500 focus:bg-white"
                                >
                                <button type="button" onclick="togglePasswordVisibility('regConfirm', 'eyeIconRegConfirm')" aria-label="Tampilkan atau sembunyikan konfirmasi password" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-700">
                                    <i data-lucide="eye" id="eyeIconRegConfirm" class="h-3.5 w-3.5"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Terms Checkbox -->
                    <div class="flex items-start gap-1.5 pt-0.5 text-[10px] text-slate-500 leading-tight">
                        <input id="terms" name="terms" type="checkbox" required checked class="h-3.5 w-3.5 mt-0.5 text-sky-600 rounded">
                        <label for="terms" class="cursor-pointer select-none">
                            Saya setuju dengan <a href="#" class="text-sky-600 font-bold hover:underline">Syarat &amp; Ketentuan</a> serta Kebijakan Privasi IzinYou.
                        </label>
                    </div>

                    <!-- reCAPTCHA v2 (Scaled Compact) -->
                    <div class="flex justify-center my-0.5 overflow-hidden">
                        <div class="recaptcha-wrapper">
                            <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key', env('RECAPTCHA_SITE_KEY', '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI')) }}"></div>
                        </div>
                    </div>

                    <!-- Tombol Daftar -->
                    <button type="submit" id="submitRegBtn" class="w-full py-2 sm:py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs sm:text-sm rounded-xl shadow-md transition-all flex items-center justify-center gap-1.5">
                        <i data-lucide="user-plus" class="w-4 h-4"></i>
                        <span>Daftarkan Akun Klien</span>
                    </button>

                    <p class="text-center text-[11px] text-slate-500 pt-0.5">
                        Sudah punya akun?
                        <button type="button" onclick="switchAuthTab('login')" class="text-sky-600 font-bold hover:underline">Masuk di Sini &rarr;</button>
                    </p>
                </form>
            </div>
        </div>

        <!-- Footer Note -->
        <p class="text-center text-[10px] text-slate-400 mt-2">
            &copy; {{ date('Y') }} PT Prasta Solusi Indonesia &bull; Terproteksi Enkripsi SSL &amp; 2FA WhatsApp
        </p>
    </div>

    <script>
        lucide.createIcons();

        function switchAuthTab(tab) {
            const loginPane = document.getElementById('authLoginPane');
            const regPane = document.getElementById('authRegisterPane');
            const btnLogin = document.getElementById('tabBtnLogin');
            const btnReg = document.getElementById('tabBtnRegister');

            if (tab === 'register') {
                loginPane.classList.add('hidden');
                loginPane.classList.remove('block');
                regPane.classList.remove('hidden');
                regPane.classList.add('block');

                btnReg.classList.add('bg-white', 'text-corporate', 'shadow-xs');
                btnReg.classList.remove('text-slate-500');
                btnLogin.classList.remove('bg-white', 'text-corporate', 'shadow-xs');
                btnLogin.classList.add('text-slate-500');

                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, null, '{{ route("register") }}');
                }
            } else {
                regPane.classList.add('hidden');
                regPane.classList.remove('block');
                loginPane.classList.remove('hidden');
                loginPane.classList.add('block');

                btnLogin.classList.add('bg-white', 'text-corporate', 'shadow-xs');
                btnLogin.classList.remove('text-slate-500');
                btnReg.classList.remove('bg-white', 'text-corporate', 'shadow-xs');
                btnReg.classList.add('text-slate-500');

                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, null, '{{ route("login") }}');
                }
            }
            lucide.createIcons();
        }

        function togglePasswordVisibility(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input || !icon) return;

            const isPass = input.type === 'password';
            input.type = isPass ? 'text' : 'password';
            icon.setAttribute('data-lucide', isPass ? 'eye-off' : 'eye');
            lucide.createIcons();
        }

        // Deteksi identitas perangkat (misal: itel P55 5G) secara ringan tanpa mengubah tampilan
        (async function initDeviceFingerprint() {
            const fpInput = document.getElementById('regDeviceFingerprint');
            const nameInput = document.getElementById('regDeviceName');
            if (!fpInput || !nameInput) return;

            let model = '';
            try {
                if (navigator.userAgentData && navigator.userAgentData.getHighEntropyValues) {
                    const hints = await navigator.userAgentData.getHighEntropyValues(['model', 'platform', 'platformVersion']);
                    if (hints && hints.model) {
                        model = String(hints.model).trim();
                    }
                }
            } catch (e) {}

            if (!model) {
                const match = navigator.userAgent.match(/Android\s+[\d\.]+;\s*([^;\)]+?)(?:\s+Build\/|\))/i);
                if (match && match[1] && match[1].trim().toLowerCase() !== 'k') {
                    model = match[1].trim();
                }
            }
            nameInput.value = model;

            const rawSignals = [
                model || 'unknown-model',
                navigator.userAgent || '',
                navigator.platform || '',
                screen.width + 'x' + screen.height + 'x' + screen.colorDepth,
                (Intl.DateTimeFormat().resolvedOptions().timeZone || ''),
                navigator.language || '',
                String(navigator.hardwareConcurrency || ''),
                String(navigator.deviceMemory || '')
            ].join('|');

            try {
                if (window.crypto && window.crypto.subtle) {
                    const encoded = new TextEncoder().encode(rawSignals);
                    const hashBuffer = await window.crypto.subtle.digest('SHA-256', encoded);
                    const hashArray = Array.from(new Uint8Array(hashBuffer));
                    fpInput.value = hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
                    return;
                }
            } catch (e) {}

            // Fallback hash sederhana jika Web Crypto tidak tersedia (HTTP non-localhost)
            let h = 0;
            for (let i = 0; i < rawSignals.length; i++) {
                h = ((h << 5) - h) + rawSignals.charCodeAt(i);
                h |= 0;
            }
            fpInput.value = 'fb_' + Math.abs(h).toString(16) + '_' + rawSignals.length;
        })();
    </script>
</body>
</html>
