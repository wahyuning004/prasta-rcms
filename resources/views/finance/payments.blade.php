<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Antrean Verifikasi Pembayaran - Finance IzinYou</title>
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
        .text-gold { color: #d4af37; }
        .bg-gold { background-color: #d4af37; }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-amber-600 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    <!-- Dark Sidebar -->
    @include('finance.partials.sidebar')

    <!-- Main Content Area -->
    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        
        <!-- Header -->
        <header class="h-16 lg:h-18 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shrink-0 sticky top-0 z-20">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-lg font-bold text-corporate">Antrean Verifikasi Pembayaran</h2>
                    <span class="bg-amber-100 text-amber-800 text-[11px] font-bold px-2 py-0.5 rounded-full">Verifikasi Dua Arah</span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Validasi transfer bank, audit forensik keaslian bukti bayar, konfirmasi 'Lunas', atau 'Tolak' pembayaran.</p>
            </div>

            <div class="flex items-center gap-2">
                @include('partials.notification-dropdown')
                <a href="{{ route('finance.dashboard') }}" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold flex items-center gap-1.5 transition-all">
                    <i data-lucide="layout-dashboard" class="w-3.5 h-3.5"></i>
                    <span>Dasbor</span>
                </a>
                <a href="{{ route('finance.export.xlsx') }}" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all" title="Unduh Antrean format Excel (.xlsx)">
                    <i data-lucide="sheet" class="w-3.5 h-3.5"></i>
                    <span>Excel</span>
                </a>
                <a href="{{ route('finance.export.pdf') }}" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all" title="Unduh Antrean format PDF (.pdf)">
                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                    <span>PDF</span>
                </a>
            </div>
        </header>

        <!-- Flash Messages -->
        @include('finance.partials.alerts')

        <!-- Scrollable Content -->
        <div class="flex-1 p-4 sm:p-6 pt-3 space-y-4">

            <!-- Filter Tabs & Search Bar -->
            <div class="bg-white rounded-xl p-3.5 border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
                <!-- Status Tabs -->
                <div class="flex items-center gap-1.5 flex-wrap">
                    <a href="{{ route('finance.payments', ['status' => 'all', 'search' => $searchTerm]) }}" 
                       class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ empty($filterStatus) || $filterStatus === 'all' ? 'bg-corporate text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua Status ({{ $stats['totalPayments'] }})
                    </a>
                    <a href="{{ route('finance.payments', ['status' => 'waiting_confirmation', 'search' => $searchTerm]) }}" 
                       class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $filterStatus === 'waiting_confirmation' ? 'bg-amber-600 text-white shadow-sm' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' }}">
                        Menunggu Verifikasi ({{ $stats['pendingPayments'] }})
                    </a>
                    <a href="{{ route('finance.payments', ['status' => 'success', 'search' => $searchTerm]) }}" 
                       class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $filterStatus === 'success' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                        Lunas / Terverifikasi ({{ $stats['verifiedPayments'] }})
                    </a>
                    <a href="{{ route('finance.payments', ['status' => 'failed', 'search' => $searchTerm]) }}" 
                       class="px-2.5 py-1.5 rounded-lg text-xs font-bold transition-all {{ $filterStatus === 'failed' ? 'bg-rose-600 text-white shadow-sm' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' }}">
                        Ditolak ({{ $stats['failedPayments'] }})
                    </a>
                </div>

                <!-- Search Input -->
                <form action="{{ route('finance.payments') }}" method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="status" value="{{ $filterStatus }}">
                    <div class="relative w-full sm:w-64">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        <input type="text" name="search" value="{{ $searchTerm }}" placeholder="Cari no. order, klien, PT..." class="w-full text-xs pl-9 pr-3.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-amber-500">
                    </div>
                    @if($searchTerm)
                        <a href="{{ route('finance.payments', ['status' => $filterStatus]) }}" class="px-2 py-1.5 text-xs text-slate-500 hover:text-slate-800" title="Reset Pencarian">
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        </a>
                    @endif
                    <button type="submit" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-all">Cari</button>
                </form>
            </div>

            <!-- Payments Table -->
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-2.5 px-4">Perusahaan / PIC</th>
                                <th class="py-2.5 px-4">Metode Pembayaran</th>
                                <th class="py-2.5 px-4">Nominal</th>
                                <th class="py-2.5 px-4">Status Pembayaran</th>
                                <th class="py-2.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($payments as $pay)
                                @php
                                    $v = $pay->verification ?? null;
                                    $isCancelled = $pay->order?->isCancelled();
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-2.5 px-4">
                                        <p class="font-bold text-corporate text-xs">{{ $pay->company_name ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-500">PIC: {{ $pay->client_name ?? '-' }}</p>
                                        @if($pay->client_phone)
                                            <p class="text-[10px] text-slate-400 font-mono">{{ $pay->client_phone }}</p>
                                        @endif
                                        <!-- Nomor Pesanan & Waktu di Bawah PIC / Nomor Telepon -->
                                        <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                            <span class="font-mono text-[10px] font-bold bg-slate-900 text-white px-2 py-0.5 rounded-md">
                                                {{ $pay->order_number ?? '-' }}
                                            </span>
                                            <span class="text-[10px] text-slate-400 font-sans font-normal">
                                                {{ date('d M Y, H:i', strtotime($pay->created_at)) }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-4">
                                        <p class="text-xs font-semibold text-slate-700">{{ $pay->payment_method ?? 'Transfer Bank' }}</p>
                                    </td>
                                    <td class="py-2.5 px-4 font-bold text-corporate text-xs">
                                        Rp {{ number_format($pay->amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-2.5 px-4">
                                        <!-- Status Pembayaran Saat Ini -->
                                        <div>
                                            @if($isCancelled)
                                                <span class="inline-flex items-center gap-1 bg-rose-50 text-rose-700 border border-rose-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                    <i data-lucide="slash" class="w-3.5 h-3.5"></i> Pesanan Dibatalkan
                                                </span>
                                            @elseif($pay->status === 'success')
                                                <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                    <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Lunas / Terverifikasi
                                                </span>
                                            @elseif($pay->status === 'failed')
                                                <span class="inline-flex items-center gap-1 bg-rose-50 text-rose-700 border border-rose-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                    <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> Ditolak
                                                </span>
                                                @if(!empty($pay->rejection_reason))
                                                    <div class="text-[11px] text-rose-600 bg-rose-50/70 p-1.5 rounded-lg border border-rose-100 mt-1 max-w-xs" title="{{ $pay->rejection_reason }}">
                                                        Alasan: {{ $pay->rejection_reason }}
                                                    </div>
                                                @endif
                                            @else
                                                <span class="inline-flex items-center gap-1 bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                    <i data-lucide="clock" class="w-3.5 h-3.5"></i> Menunggu Verifikasi
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-4 text-right">
                                        @if($isCancelled)
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button type="button" onclick="openPaymentDetailModal({{ $pay->id }}, '{{ addslashes($pay->order_number ?? '') }}', 'cancelled', '')" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold flex items-center gap-1 transition-all">
                                                    <i data-lucide="info" class="w-3.5 h-3.5"></i> Detail
                                                </button>
                                            </div>
                                        @elseif($pay->status === 'waiting_confirmation')
                                            <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                                <button type="button" onclick="openTwoWayAuditModal({{ $pay->id }}, '{{ addslashes($pay->order_number ?? '') }}', 'waiting_confirmation', '')" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all" title="Lihat Bukti Pembayaran">
                                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i> Lihat
                                                </button>
                                            </div>
                                        @elseif($pay->status === 'success')
                                            <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                                <!-- Hanya tombol Detail untuk pembayaran lunas -->
                                                <button type="button" onclick="openPaymentDetailModal({{ $pay->id }}, '{{ addslashes($pay->order_number ?? '') }}', 'success', '')" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold flex items-center gap-1 transition-all" title="Lihat Detail">
                                                    <i data-lucide="info" class="w-3.5 h-3.5"></i> Detail
                                                </button>
                                                <a href="{{ route('finance.invoice.generate', $pay->order_id) }}" target="_blank" class="px-2 py-1.5 bg-corporate hover:bg-slate-800 text-white rounded-lg text-xs font-bold flex items-center gap-1 transition-all" title="Buka Invoice">
                                                    <i data-lucide="printer" class="w-3.5 h-3.5 text-gold"></i> Invoice
                                                </a>
                                                <a href="{{ route('finance.invoice.pdf', $pay->order_id) }}" class="px-2 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-bold flex items-center gap-1 transition-all" title="Unduh PDF">
                                                    <i data-lucide="download" class="w-3.5 h-3.5"></i> PDF
                                                </a>
                                            </div>
                                        @elseif($pay->status === 'failed')
                                            <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                                <!-- Hanya tombol Detail untuk pembayaran ditolak (Final) -->
                                                <button type="button" onclick="openPaymentDetailModal({{ $pay->id }}, '{{ addslashes($pay->order_number ?? '') }}', 'failed', '{{ addslashes($pay->rejection_reason ?? '') }}')" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-bold flex items-center gap-1 transition-all" title="Lihat Detail & Bukti">
                                                    <i data-lucide="info" class="w-3.5 h-3.5"></i> Detail
                                                </button>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-slate-400 text-sm">
                                        <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2">
                                            <i data-lucide="inbox" class="w-6 h-6"></i>
                                        </div>
                                        <p class="font-bold text-slate-600">Tidak ada data pembayaran ditemukan</p>
                                        <p class="text-xs text-slate-400 mt-1">Coba ubah filter status atau kata kunci pencarian Anda.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

    <!-- MODAL DETAIL AUDIT KEASLIAN DUA ARAH & TOLAK PEMBAYARAN -->
    @include('finance.partials.two-way-audit-modal')

    <!-- Injeksi Data Verifikasi Dua Arah -->
    <script>
        window.paymentAudits = {
            @foreach($payments as $p)
                @if(isset($p->verification))
                    "{{ $p->id }}": @json($p->verification),
                @endif
            @endforeach
        };
        @php
            $paymentSummariesMap = $payments->mapWithKeys(fn ($p) => [
                (string) $p->id => [
                    'service_name' => $p->service_name ?? 'Layanan Perizinan',
                    'company_name' => $p->company_name ?? '-',
                    'client_name' => $p->client_name ?? '-',
                    'client_phone' => $p->client_phone ?? '-',
                    'invoice_number' => $p->invoice_number ?? '-',
                    'payment_method' => $p->payment_method ?? 'Transfer Bank',
                    'base_price' => (float) ($p->base_price ?? $p->total_cost ?? $p->amount),
                    'discount_amount' => (float) ($p->discount_amount ?? 0),
                    'promo_code' => $p->promo_code ?? null,
                    'total_cost' => (float) ($p->total_cost ?? $p->amount),
                    'amount' => (float) $p->amount,
                ],
            ]);
        @endphp
        window.paymentSummaries = @json($paymentSummariesMap);
        lucide.createIcons();
    </script>
</body>
</html>
