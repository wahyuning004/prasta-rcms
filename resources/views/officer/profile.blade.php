<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Document &amp; Licensing Officer - IzinYou</title>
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
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-blue-600 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    <!-- Dark Sidebar Officer -->
    @include('officer.partials.sidebar')

    <!-- Main Content Area -->
    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        
        <!-- Header -->
        <header class="min-h-16 lg:h-18 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between px-4 sm:px-6 py-2.5 lg:py-0 shrink-0 sticky top-0 z-20 gap-3">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleOfficerSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base sm:text-lg font-bold text-corporate truncate">Profil &amp; Keamanan Akun Officer</h2>
                        <span class="hidden sm:inline-block bg-blue-100 text-blue-800 text-[10px] sm:text-[11px] font-bold px-2 py-0.5 rounded-full">Akun Internal</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 hidden sm:block">Kelola informasi identitas staf Document &amp; Licensing Officer dan kredensial keamanan login.</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('officer.dashboard') }}" class="px-3 py-1.5 sm:px-4 sm:py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Kembali ke Dasbor</span>
                </a>
            </div>
        </header>

        <!-- Flash Messages -->
        @include('officer.partials.alerts')

        <!-- Content -->
        <div class="flex-1 p-4 sm:p-6 space-y-4 max-w-5xl mx-auto w-full">

            <!-- Card Profil Staf Header -->
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-sm flex flex-col sm:flex-row items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-blue-900/80 text-blue-300 border-2 border-blue-500/30 flex items-center justify-center font-extrabold text-xl shadow-inner shrink-0">
                    {{ strtoupper(substr($user->name ?? 'O', 0, 1)) }}
                </div>
                <div class="flex-1 text-center sm:text-left">
                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                        <h3 class="text-base font-bold text-corporate">{{ $user->name }}</h3>
                        <span class="bg-blue-50 text-blue-700 text-[11px] font-bold px-2 py-0.5 rounded-full border border-blue-200">
                            {{ $user->getRoleLabel() }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $user->email }} &bull; {{ $user->phone ?? 'Belum ada nomor HP' }}</p>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $user->company_name ?? 'CV Prasta Solusi Indonesia' }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
                
                <!-- Form 1: Ubah Data Profil -->
                <div class="bg-white rounded-2xl p-4.5 sm:p-5 border border-slate-200/80 shadow-sm">
                    <div class="flex items-center gap-2 mb-3 pb-2.5 border-b border-slate-100">
                        <i data-lucide="user" class="w-4 h-4 text-blue-600"></i>
                        <h4 class="font-bold text-corporate text-sm">Informasi Data Akun</h4>
                    </div>

                    <form action="{{ route('officer.profile.update') }}" method="POST" class="space-y-3">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="name" class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required class="w-full text-xs px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div>
                            <label for="email" class="block text-xs font-bold text-slate-700 mb-1">Alamat Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full text-xs px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp / HP</label>
                            <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required class="w-full text-xs px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div>
                            <label for="pic_position" class="block text-xs font-bold text-slate-700 mb-1">Jabatan / Posisi</label>
                            <input type="text" id="pic_position" name="pic_position" value="{{ old('pic_position', $user->pic_position ?? 'Document & Licensing Officer') }}" class="w-full text-xs px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div>
                            <label for="company_name" class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Divisi</label>
                            <input type="text" id="company_name" name="company_name" value="{{ old('company_name', $user->company_name ?? 'CV Prasta Solusi Indonesia') }}" class="w-full text-xs px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div>
                            <label for="address" class="block text-xs font-bold text-slate-700 mb-1">Alamat Kantor</label>
                            <textarea id="address" name="address" rows="2" class="w-full text-xs px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">{{ old('address', $user->address) }}</textarea>
                        </div>

                        <div class="pt-1">
                            <button type="submit" class="w-full py-2 bg-blue-600 hover:bg-blue-500 text-white font-bold text-xs rounded-xl shadow-sm transition">
                                Simpan Perubahan Profil
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Form 2: Ubah Kata Sandi -->
                <div class="bg-white rounded-2xl p-4.5 sm:p-5 border border-slate-200/80 shadow-sm">
                    <div class="flex items-center gap-2 mb-3 pb-2.5 border-b border-slate-100">
                        <i data-lucide="key-round" class="w-4 h-4 text-blue-600"></i>
                        <h4 class="font-bold text-corporate text-sm">Keamanan &amp; Kata Sandi</h4>
                    </div>

                    <form action="{{ route('officer.profile.password') }}" method="POST" class="space-y-3">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="current_password" class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Saat Ini</label>
                            <input type="password" id="current_password" name="current_password" required placeholder="Masukkan kata sandi saat ini" class="w-full text-xs px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi Baru</label>
                            <input type="password" id="password" name="password" required placeholder="Minimal 8 karakter kombinasi huruf & angka" class="w-full text-xs px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required placeholder="Ulangi kata sandi baru" class="w-full text-xs px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-blue-500">
                        </div>

                        <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-200/60 text-[11px] text-slate-500 space-y-0.5">
                            <p class="font-bold text-slate-700">Persyaratan Keamanan:</p>
                            <ul class="list-disc list-inside space-y-0.5">
                                <li>Panjang minimal 8 karakter</li>
                                <li>Wajib memuat kombinasi huruf dan angka</li>
                            </ul>
                        </div>

                        <div class="pt-1">
                            <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs rounded-xl shadow-sm transition">
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </div>

            </div>

        </div>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>

