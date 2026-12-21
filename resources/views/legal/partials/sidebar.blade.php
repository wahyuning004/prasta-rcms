<!-- Mobile Backdrop -->
<div id="legalSidebarBackdrop" onclick="toggleLegalSidebar()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-30 hidden lg:hidden"></div>

<!-- Dark Sidebar Legal Specialist -->
<aside id="legalSidebar" class="fixed inset-y-0 left-0 z-40 w-72 bg-corporate text-slate-300 flex flex-col min-h-screen shrink-0 shadow-2xl border-r border-slate-800 transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:min-h-screen transition-transform duration-200">
    <!-- Logo Header -->
    <div class="h-16 lg:h-18 flex items-center justify-between px-5 border-b border-slate-800 shrink-0">
        <a href="{{ route('legal.dashboard') }}" class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-slate-900 flex items-center justify-center shadow-inner flex-shrink-0 border border-slate-700 p-1">
                <img src="{{ asset('images/logo-symbol-transparent.png') }}" alt="Prasta Solusi" class="w-7 h-auto object-contain">
            </div>
            <div>
                <h1 class="font-extrabold text-white text-sm sm:text-base leading-tight">PRASTA SOLUSI</h1>
                <p class="text-[9px] sm:text-[10px] text-sky-400 font-semibold tracking-widest uppercase">Legal Specialist Panel</p>
            </div>
        </a>
        <button type="button" onclick="toggleLegalSidebar()" class="lg:hidden text-slate-400 hover:text-white p-1">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <!-- Menu Navigation -->
    <div class="flex-1 overflow-y-auto sidebar-scroll py-3.5 px-3.5">
        <p class="px-2 text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-2">Divisi Legalitas &amp; Teknis</p>

        @php
            $legalPendingDocsCount = $stats['pendingDocs'] ?? 0;
        @endphp

        <nav class="space-y-1">
            <a href="{{ route('legal.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('legal.dashboard') ? 'bg-sky-600/15 text-sky-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <i data-lucide="layout-dashboard" class="w-4 h-4 shrink-0"></i>
                <span class="truncate">Dashboard Legalitas</span>
            </a>

            <a href="{{ route('legal.documents') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('legal.documents') ? 'bg-sky-600/15 text-sky-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i data-lucide="file-check-2" class="w-4 h-4 shrink-0"></i>
                    <span class="truncate">Kajian Berkas Klien</span>
                </div>
                @if($legalPendingDocsCount > 0)
                    <span class="bg-amber-500 text-slate-900 text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">{{ $legalPendingDocsCount }} Review</span>
                @endif
            </a>

            <a href="{{ route('legal.tracking') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('legal.tracking') ? 'bg-sky-600/15 text-sky-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <i data-lucide="git-merge" class="w-4 h-4 shrink-0"></i>
                <span class="truncate">Progres &amp; Hasil Proyek</span>
            </a>

            <a href="{{ route('legal.checksheet') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('legal.checksheet') ? 'bg-sky-600/15 text-sky-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i data-lucide="clipboard-check" class="w-4 h-4 shrink-0"></i>
                    <span class="truncate">Checksheet Regulasi</span>
                </div>
                <span class="bg-sky-500/20 text-sky-300 text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">SOP 2026</span>
            </a>

            <a href="{{ route('legal.bak') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl group transition-all font-medium text-xs sm:text-sm {{ request()->routeIs('legal.bak') ? 'bg-sky-600/15 text-sky-400 font-bold' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i data-lucide="scroll-text" class="w-4 h-4 shrink-0"></i>
                    <span class="truncate">Berita Acara Kajian (BAK)</span>
                </div>
                <span class="bg-slate-800 text-slate-400 text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap shrink-0">Resmi</span>
            </a>

            <div class="pt-3">
                <div class="p-3 rounded-xl bg-gradient-to-br from-slate-800 to-slate-900 border border-slate-700/60 space-y-1.5">
                    <div class="flex items-center gap-1.5 text-sky-400 text-xs font-bold">
                        <i data-lucide="shield" class="w-3.5 h-3.5"></i>
                        <span>Standar Terakreditasi</span>
                    </div>
                    <ul class="text-[10px] text-slate-400 space-y-0.5 list-disc list-inside">
                        <li>Permenkes No. 62/2017 (Alkes)</li>
                        <li>Perka BPOM CDOB &amp; Kosmetik</li>
                        <li>SJPH Halal BPJPH Kemenag</li>
                    </ul>
                </div>
            </div>
        </nav>
    </div>

    <!-- User Profile (Bottom) -->
    <div class="p-3 border-t border-slate-800 shrink-0">
        <div class="flex items-center gap-2.5 p-2 rounded-xl bg-slate-800/60 border border-slate-700/80">
            <div class="w-8 h-8 rounded-full bg-sky-900/60 text-sky-300 border border-sky-500/30 flex items-center justify-center font-bold text-xs shrink-0">
                {{ strtoupper(substr($user->name ?? 'L', 0, 1)) }}
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold text-white truncate">{{ $user->name }}</p>
                <p class="text-[10px] text-sky-400 truncate flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-sky-400 inline-block"></span>
                    Legal &amp; Regulatory
                </p>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="inline shrink-0">
                @csrf
                <button type="submit" title="Keluar / Logout" class="text-slate-400 hover:text-rose-400 p-1.5 rounded-lg hover:bg-slate-700 transition-colors">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </div>
</aside>

<script>
    function toggleLegalSidebar() {
        const sidebar = document.getElementById('legalSidebar');
        const backdrop = document.getElementById('legalSidebarBackdrop');
        if (sidebar && backdrop) {
            sidebar.classList.toggle('-translate-x-full');
            backdrop.classList.toggle('hidden');
        }
    }
</script>
