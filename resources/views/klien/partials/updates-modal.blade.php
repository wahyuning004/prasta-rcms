<!-- Modal Riwayat Pembaruan & Aktivitas Proyek -->
<div id="updatesModal" onclick="if (event.target === this) closeUpdatesModal()" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-2xl sm:max-w-3xl w-full p-5 sm:p-7 shadow-2xl border border-slate-100 relative max-h-[85vh] flex flex-col">
        
        <!-- Header Modal -->
        <div class="flex items-center justify-between pb-3.5 border-b border-slate-100 mb-4 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold shrink-0">
                    <i data-lucide="history" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="font-bold text-corporate text-base">Riwayat Pembaruan &amp; Aktivitas</h3>
                    <p class="text-xs text-slate-400">
                        @if(isset($order) && $order)
                            Pesanan: <span class="font-mono font-bold text-slate-700">{{ $order->order_number }}</span> &bull;
                        @endif
                        Linimasa pencatatan status dan verifikasi pengerjaan
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeUpdatesModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Content Linimasa (Scroll hanya di dalam modal) -->
        <div class="flex-1 overflow-y-auto sidebar-scroll pr-1.5 space-y-4 text-xs">
            @php
                $trackingList = collect($trackings ?? ($order->trackings ?? []))->sortByDesc(function($item) {
                    return $item->date_recorded ?? $item->created_at ?? $item->id;
                });
            @endphp

            @if($trackingList->isNotEmpty())
                <div class="relative pl-6 sm:pl-7 space-y-4 before:absolute before:left-3 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                    @foreach($trackingList as $track)
                        @php
                            $roleBadge = method_exists($track, 'roleBadge') ? $track->roleBadge() : null;
                            $isCompleted = ($track->status ?? '') === 'completed';
                            $isInProgress = ($track->status ?? '') === 'in_progress';
                            $updaterName = $track->updater->name ?? null;
                            $updaterRole = $track->updater->role ?? null;
                        @endphp
                        <div class="relative group">
                            <!-- Node Bullet -->
                            <div class="absolute -left-6 sm:-left-7 top-1 w-5 h-5 rounded-full bg-white border-2 {{ $isCompleted ? 'border-emerald-500 text-emerald-600' : ($isInProgress ? 'border-sky-500 text-sky-600' : 'border-slate-300 text-slate-400') }} flex items-center justify-center shadow-xs">
                                @if($isCompleted)
                                    <i data-lucide="check" class="w-2.5 h-2.5"></i>
                                @elseif($isInProgress)
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-pulse"></span>
                                @else
                                    <i data-lucide="circle" class="w-2 h-2"></i>
                                @endif
                            </div>

                            <!-- Card Pembaruan -->
                            <div class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-100 hover:bg-slate-50 transition-colors space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h4 class="font-bold text-corporate text-xs">{{ $track->stage_name }}</h4>
                                        @if($isCompleted)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Selesai</span>
                                        @elseif($isInProgress)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800">Sedang Berjalan</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">Tercatat</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-slate-400 font-mono">
                                        {{ \Carbon\Carbon::parse($track->date_recorded ?? $track->created_at)->format('d M Y, H:i') }} WIB
                                    </span>
                                </div>

                                <p class="text-xs text-slate-600 leading-relaxed">
                                    {{ $track->description }}
                                </p>

                                @if(!empty($track->notes))
                                    <div class="text-[11px] text-slate-600 bg-white p-2.5 rounded-xl border border-slate-200/80 mt-1.5">
                                        <span class="font-bold text-slate-700">Catatan Petugas:</span> {{ $track->notes }}
                                    </div>
                                @endif

                                <!-- Sumber Perubahan / Petugas -->
                                <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between text-[11px] text-slate-400">
                                    <span class="flex items-center gap-1">
                                        <i data-lucide="user-check" class="w-3.5 h-3.5 text-slate-400"></i>
                                        <span>Sumber:</span>
                                        <strong class="text-slate-700">
                                            @if($roleBadge && !empty($roleBadge['label']))
                                                {{ $roleBadge['label'] }}
                                            @elseif($updaterName)
                                                {{ $updaterName }} ({{ ucfirst($updaterRole ?? 'Petugas') }})
                                            @else
                                                Sistem Otomatis
                                            @endif
                                        </strong>
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-10">
                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                        <i data-lucide="history" class="w-5 h-5"></i>
                    </div>
                    <p class="font-bold text-slate-600 text-xs">Belum Ada Riwayat Pembaruan</p>
                    <p class="text-[11px] text-slate-400 mt-1">Aktivitas dan perkembangan tahapan proyek akan dicatat otomatis di sini.</p>
                </div>
            @endif
        </div>

        <!-- Footer Modal -->
        <div class="pt-3 border-t border-slate-100 flex justify-end shrink-0">
            <button type="button" onclick="closeUpdatesModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-all">
                Tutup
            </button>
        </div>

    </div>
</div>

<script>
    function openUpdatesModal() {
        const modal = document.getElementById('updatesModal');
        if (modal) {
            modal.classList.remove('hidden');
            if (window.lucide) {
                lucide.createIcons();
            }
        }
    }

    function closeUpdatesModal() {
        const modal = document.getElementById('updatesModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }
</script>
