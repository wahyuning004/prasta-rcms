<!-- Mobile Backdrop -->
<div id="officerSidebarBackdrop" onclick="toggleOfficerSidebar()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-30 hidden lg:hidden"></div>

<!-- Dark Sidebar Document & Licensing Officer -->
<aside id="officerSidebar" class="fixed inset-y-0 left-0 z-40 w-72 bg-corporate text-slate-300 flex flex-col min-h-screen shrink-0 shadow-2xl border-r border-slate-800 transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:min-h-screen transition-transform duration-200">
    <!-- Logo Header (PRASTA SOLUSI INDONESIA) -->
    <div class="h-16 lg:h-18 flex items-center justify-between px-5 border-b border-slate-800 shrink-0">
        <a href="{{ route('officer.dashboard') }}" class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-slate-900 flex items-center justify-center shadow-inner flex-shrink-0 border border-slate-700 p-1">
                <img src="{{ asset('images/logo-symbol-transparent.png') }}" alt="Prasta Solusi" class="w-7 h-auto object-contain">
            </div>
            <div>
                <h1 class="font-extrabold text-white text-sm sm:text-base leading-tight">PRASTA SOLUSI</h1>
                <p class="text-[9px] sm:text-[10px] text-blue-400 font-semibold tracking-widest uppercase">Document &amp; Licensing</p>
            </div>
        </a>
        <button type="button" onclick="toggleOfficerSidebar()" class="lg:hidden text-slate-400 hover:text-white p-1">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <!-- Menu Navigation -->
    <div class="flex-1 overflow-y-auto sidebar-scroll py-3.5 px-3.5">
        <p class="px-2 text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2">Operasional Perizinan</p>

        @php
            $sidebarPendingDocs = $officerSidebarStats['pendingDocs'] ?? ($stats['pendingDocs'] ?? 0);
            $sidebarCriticalCount = ($officerSidebarStats['criticalProjects'] ?? ($stats['criticalProjects'] ?? 0))
                + ($officerSidebarStats['overdueProjects'] ?? ($stats['overdueProjects'] ?? 0));
            $sidebarActiveProjects = $officerSidebarStats['activeProjects'] ?? ($stats['activeProjects'] ?? 0);
            $sidebarPendingClients = $officerSidebarStats['pendingClientVerifications'] ?? 0;
            $sidebarPendingResets = $officerSidebarStats['pendingPasswordResets'] ?? 0;
        @endphp

        <nav class="space-y-1">
            <a href="{{ route('officer.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('officer.dashboard') ? 'bg-blue-600/15 text-blue-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                <span class="truncate">Dasbor Operasional</span>
            </a>

            <a href="{{ route('officer.documents') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('officer.documents*') ? 'bg-blue-600/15 text-blue-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i data-lucide="file-check-2" class="w-4 h-4 shrink-0"></i>
                    <span class="truncate">Antrean Dokumen</span>
                </div>
                @if($sidebarPendingDocs > 0)
                    <span class="bg-amber-500 text-slate-900 text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">{{ $sidebarPendingDocs }} Periksa</span>
                @endif
            </a>

            <a href="{{ route('officer.projects') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('officer.projects*') ? 'bg-blue-600/15 text-blue-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i data-lucide="timer" class="w-4 h-4 shrink-0"></i>
                    <span class="truncate">Tenggat Waktu Proyek</span>
                </div>
                @if($sidebarCriticalCount > 0)
                    <span class="bg-rose-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">{{ $sidebarCriticalCount }} Kritis</span>
                @elseif($sidebarActiveProjects > 0)
                    <span class="bg-blue-500/20 text-blue-300 text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">{{ $sidebarActiveProjects }} Aktif</span>
                @endif
            </a>

            <p class="px-2 text-[11px] font-semibold text-slate-500 uppercase tracking-wider pt-3 pb-1.5">Verifikasi Akun Klien</p>

            <a href="{{ route('officer.clients.verifications') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('officer.clients.*') ? 'bg-blue-600/15 text-blue-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i data-lucide="user-check" class="w-4 h-4 shrink-0"></i>
                    <span class="truncate">Validasi Pendaftaran</span>
                </div>
                @if($sidebarPendingClients > 0)
                    <span class="bg-amber-500 text-slate-900 text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">{{ $sidebarPendingClients }} Baru</span>
                @endif
            </a>

            <a href="{{ route('officer.password-resets.index') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('officer.password-resets.*') ? 'bg-blue-600/15 text-blue-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i data-lucide="key-round" class="w-4 h-4 shrink-0"></i>
                    <span class="truncate">Lupa Password (WA)</span>
                </div>
                @if($sidebarPendingResets > 0)
                    <span class="bg-rose-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">{{ $sidebarPendingResets }} Baru</span>
                @endif
            </a>

            <p class="px-2 text-[11px] font-semibold text-slate-500 uppercase tracking-wider pt-3 pb-1.5">Akun Staf</p>

            <a href="{{ route('officer.profile.edit') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('officer.profile.*') ? 'bg-blue-600/15 text-blue-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <i data-lucide="user-cog" class="w-4 h-4 shrink-0"></i>
                <span class="truncate">Profil Staf Officer</span>
            </a>
        </nav>
    </div>

    <!-- User Profile (Bottom) -->
    <div class="p-3 border-t border-slate-800 shrink-0">
        <div class="flex items-center gap-2.5 p-2 rounded-xl bg-slate-800/60 border border-slate-700/80">
            <a href="{{ route('officer.profile.edit') }}" class="flex items-center gap-2.5 flex-1 min-w-0 group">
                <div class="w-8 h-8 rounded-full bg-blue-900/60 text-blue-300 border border-blue-500/30 flex items-center justify-center font-bold text-xs shrink-0">
                    {{ strtoupper(substr($user->name ?? 'O', 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-bold text-white truncate group-hover:text-blue-300 transition-colors">{{ $user->name }}</p>
                    <p class="text-[10px] text-blue-400 truncate flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-400 inline-block"></span>
                        Licensing Officer
                    </p>
                </div>
            </a>
            <form action="{{ route('logout') }}" method="POST" class="inline shrink-0">
                @csrf
                <button type="submit" title="Keluar / Logout" class="text-slate-300 hover:text-rose-400 p-1.5 rounded-lg hover:bg-slate-700 transition-colors">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </div>
</aside>

<script>
    function toggleOfficerSidebar() {
        const sidebar = document.getElementById('officerSidebar');
        const backdrop = document.getElementById('officerSidebarBackdrop');
        if (sidebar && backdrop) {
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }
    }
</script>

