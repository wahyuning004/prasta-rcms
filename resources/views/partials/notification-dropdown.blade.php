<!-- Pusat Notifikasi Terpadu IZINYOU -->
@php
    $unreadCount = $currentUnreadNotificationsCount ?? 0;
    $notificationsList = $currentUserNotifications ?? collect();
@endphp

<div class="relative inline-block text-left" id="appNotificationContainer">
    <button type="button"
            id="appNotificationBtn"
            onclick="toggleAppNotificationDropdown(event)"
            title="Pemberitahuan Sistem ({{ $unreadCount }} Belum Dibaca)"
            class="relative p-2.5 rounded-xl text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-all focus:outline-none focus:ring-2 focus:ring-sky-500/20">
        <i data-lucide="bell" class="w-5 h-5"></i>
        @if($unreadCount > 0)
            <span class="absolute top-1.5 right-1.5 min-w-[18px] h-[18px] px-1 bg-rose-500 text-white text-[10px] font-extrabold rounded-full border-2 border-white flex items-center justify-center animate-pulse shadow-sm">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div id="appNotificationDropdown"
         class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-2xl border border-slate-200/80 py-2 z-50 overflow-hidden transform transition-all duration-200">
        <!-- Header Dropdown -->
        <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
            <div>
                <h4 class="font-bold text-xs text-slate-900 flex items-center gap-1.5">
                    <i data-lucide="bell-ring" class="w-3.5 h-3.5 text-sky-600"></i>
                    <span>Pusat Notifikasi</span>
                </h4>
                <p class="text-[10px] text-slate-400 mt-0.5">
                    @if($unreadCount > 0)
                        <span class="text-rose-600 font-semibold">{{ $unreadCount }} tindakan</span> membutuhkan perhatian
                    @else
                        Semua operasional up-to-date
                    @endif
                </p>
            </div>
            @if($unreadCount > 0)
                <form action="{{ route('notifications.mark-all-read') }}" method="POST" class="inline m-0">
                    @csrf
                    <button type="submit" class="text-[11px] font-semibold text-sky-600 hover:text-sky-800 hover:underline transition-colors flex items-center gap-1">
                        <i data-lucide="check-check" class="w-3 h-3"></i>
                        <span>Tandai semua dibaca</span>
                    </button>
                </form>
            @endif
        </div>

        <!-- Notification List -->
        <div class="max-h-84 overflow-y-auto divide-y divide-slate-100/80 py-1">
            @forelse($notificationsList as $item)
                <a href="{{ route('notifications.go', $item->id) }}"
                   class="p-3.5 flex items-start gap-3 transition-colors block group {{ ! $item->is_read ? 'bg-sky-50/40 hover:bg-sky-50' : 'hover:bg-slate-50' }}">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 mt-0.5 shadow-sm
                        {{ ! empty($item->color) && $item->color === 'rose' ? 'bg-rose-100 text-rose-600' : '' }}
                        {{ ! empty($item->color) && $item->color === 'emerald' ? 'bg-emerald-100 text-emerald-600' : '' }}
                        {{ ! empty($item->color) && $item->color === 'amber' ? 'bg-amber-100 text-amber-600' : '' }}
                        {{ ! empty($item->color) && $item->color === 'blue' ? 'bg-blue-100 text-blue-600' : '' }}
                        {{ ! empty($item->color) && in_array($item->color, ['sky', 'corporate']) ? 'bg-sky-100 text-sky-600' : '' }}
                        {{ empty($item->color) ? 'bg-slate-100 text-slate-600' : '' }}">
                        <i data-lucide="{{ $item->icon ?: 'bell' }}" class="w-4 h-4"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-slate-800 group-hover:text-sky-600 transition-colors truncate">
                                {{ $item->title }}
                            </p>
                            <span class="text-[9px] text-slate-400 font-medium shrink-0 whitespace-nowrap">
                                {{ $item->time_ago }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1 leading-snug line-clamp-2">
                            {{ $item->message }}
                        </p>
                    </div>
                    @if(! $item->is_read)
                        <span class="w-2 h-2 rounded-full bg-sky-600 shrink-0 mt-2" title="Belum dibaca"></span>
                    @endif
                </a>
            @empty
                <div class="py-8 px-4 text-center">
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5">
                        <i data-lucide="bell-off" class="w-6 h-6"></i>
                    </div>
                    <p class="text-xs font-bold text-slate-700">Belum ada notifikasi baru</p>
                    <p class="text-[11px] text-slate-400 mt-0.5 max-w-[240px] mx-auto">
                        Semua tugas, berkas, dan informasi operasional Anda telah up-to-date.
                    </p>
                </div>
            @endforelse
        </div>

        <!-- Footer Dropdown -->
        <div class="px-4 py-2 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between text-[10px] text-slate-400">
            <span>Sistem Notifikasi Terintegrasi</span>
            <span class="font-bold text-slate-600">IZINYOU RCMS</span>
        </div>
    </div>
</div>

<script>
    if (typeof window.toggleAppNotificationDropdown === 'undefined') {
        window.toggleAppNotificationDropdown = function (event) {
            event.stopPropagation();
            const dropdown = document.getElementById('appNotificationDropdown');
            if (dropdown) {
                dropdown.classList.toggle('hidden');
                if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
                    lucide.createIcons();
                }
            }
        };

        document.addEventListener('click', function (event) {
            const container = document.getElementById('appNotificationContainer');
            const dropdown = document.getElementById('appNotificationDropdown');
            if (dropdown && !dropdown.classList.contains('hidden')) {
                if (container && !container.contains(event.target)) {
                    dropdown.classList.add('hidden');
                }
            }
        });
    }
</script>
