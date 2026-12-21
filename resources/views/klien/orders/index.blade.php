<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan &amp; Pembayaran - IzinYou</title>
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
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-sky-500 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    @include('klien.partials.sidebar')

    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        <header class="h-16 lg:h-18 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shrink-0 sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleKlienSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-corporate">Pesanan &amp; Pembayaran</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola invoice tagihan, instruksi transfer, upload bukti pembayaran, dan riwayat transaksi layanan Anda.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                @include('partials.notification-dropdown')
                <a href="{{ route('klien.services.index') }}" class="px-3.5 py-1.5 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                    <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>
                    <span>Pesan Layanan</span>
                </a>
            </div>
        </header>

        @include('klien.partials.alerts')

        <div class="flex-1 p-4 sm:p-6 pt-3">
            <div class="max-w-6xl mx-auto space-y-4">
                @forelse($orders as $order)
                    @php
                        $paymentMeta = $order->paymentStatusMeta();
                        $service = $order->resolvedService();
                        $latestPayment = $order->latestPayment;
                    @endphp
                    <div class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200/80 shadow-sm hover:border-sky-300 transition space-y-3.5">
                        <!-- 1. Header Card: Order & Invoice Numbers + Badges -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold bg-slate-900 text-white px-3 py-1 rounded-lg">{{ $order->order_number }}</span>
                                @if($order->invoice)
                                    <span class="font-mono text-[11px] font-semibold bg-slate-100 text-slate-700 px-2.5 py-1 rounded-lg">{{ $order->invoice->invoice_number }}</span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if($paymentMeta['badge'] === 'emerald') bg-emerald-50 text-emerald-700 border border-emerald-200
                                    @elseif($paymentMeta['badge'] === 'rose') bg-rose-50 text-rose-700 border border-rose-200
                                    @elseif($paymentMeta['badge'] === 'sky') bg-sky-50 text-sky-700 border border-sky-200
                                    @else bg-amber-50 text-amber-700 border border-amber-200 @endif">
                                    Pembayaran: {{ $paymentMeta['label'] }}
                                </span>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if($order->status === 'completed') bg-emerald-100 text-emerald-800
                                    @elseif($order->isCancelled()) bg-rose-100 text-rose-800
                                    @else bg-blue-50 text-blue-700 @endif">
                                    Status Proyek: {{ $order->statusLabel() }}
                                </span>
                            </div>
                        </div>

                        <!-- 2. Nama Layanan & Tanggal Pemesanan -->
                        <div>
                            <h3 class="text-base sm:text-lg font-extrabold text-corporate">{{ $service?->name ?? 'Layanan Perizinan & Sertifikasi' }}</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Dipesan pada {{ $order->created_at->format('d F Y, H:i') }} WIB</p>
                            @if($order->isCancelled() && $order->cancellationReason())
                                <p class="text-[11px] text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2.5 py-1 mt-2 inline-block">
                                    {{ $order->cancellationReason() }}
                                </p>
                            @endif
                        </div>

                        <!-- 3. Detail Tagihan & Pembayaran (Grid) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 pt-1">
                            <!-- Kotak Tagihan -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-100 space-y-1.5 text-xs">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Rincian Tagihan</span>
                                <div>
                                    <span class="text-slate-500">Total Tagihan:</span>
                                    <p class="text-base font-black text-corporate">Rp {{ number_format((float) $order->total_cost, 0, ',', '.') }}</p>
                                </div>
                                <div class="pt-1 border-t border-slate-200/60 space-y-0.5 text-[11px] text-slate-600">
                                    <div class="flex justify-between">
                                        <span>Harga Normal:</span>
                                        <span class="font-semibold text-slate-700">Rp {{ number_format((float) ($service?->price ?? $order->base_price ?? $order->total_cost), 0, ',', '.') }}</span>
                                    </div>
                                    @if((float) $order->discount_amount > 0)
                                        <div class="flex justify-between text-emerald-600 font-semibold">
                                            <span>Diskon ({{ $order->promo_code }}):</span>
                                            <span>- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Kotak Pembayaran -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-100 space-y-1.5 text-xs">
                                <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block">Informasi Pembayaran</span>
                                <div class="space-y-1 text-[11px]">
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">Metode:</span>
                                        <strong class="text-corporate">{{ $latestPayment?->payment_method ?? ($order->payment_method ?? 'Transfer Bank Mandiri') }}</strong>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">Tanggal Bayar:</span>
                                        <span class="text-slate-700 font-medium">
                                            {{ $latestPayment ? ($latestPayment->paid_at ?? $latestPayment->verified_at ?? $latestPayment->created_at)->format('d M Y') : '-' }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-500">Jatuh Tempo:</span>
                                        <span class="text-slate-700 font-medium">{{ $order->invoice?->due_date ? $order->invoice->due_date->format('d M Y') : '-' }}</span>
                                    </div>
                                    <div class="flex items-center justify-between pt-1 border-t border-slate-200/60">
                                        <span class="text-slate-500">Status Verifikasi:</span>
                                        <span class="font-bold {{ $paymentMeta['badge'] === 'emerald' ? 'text-emerald-700' : ($paymentMeta['badge'] === 'rose' ? 'text-rose-700' : 'text-amber-700') }}">
                                            {{ $paymentMeta['label'] }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Kotak Bukti Pembayaran -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-100 space-y-2 text-xs flex flex-col justify-between">
                                <div>
                                    <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Bukti Pembayaran</span>
                                    @if($latestPayment && $latestPayment->payment_proof)
                                        <p class="text-[11px] text-slate-600">
                                            Diunggah: <strong class="text-slate-800">{{ $latestPayment->created_at->format('d M Y, H:i') }} WIB</strong>
                                        </p>
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            Pengirim: {{ $latestPayment->sender_name ?? '-' }} ({{ $latestPayment->bank_name ?? 'Bank' }})
                                        </p>
                                    @else
                                        <p class="text-[11px] text-slate-500 italic">
                                            @if($order->isCancelled())
                                                Pesanan telah dibatalkan.
                                            @else
                                                Belum ada file bukti pembayaran yang diunggah.
                                            @endif
                                        </p>
                                    @endif
                                </div>

                                @if($latestPayment && $latestPayment->payment_proof)
                                    <div>
                                        <a href="{{ route('payments.proof', $latestPayment->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-bold transition">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>Lihat Bukti</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- 4. Instruksi Pembayaran Transfer Jika Belum Dibayar -->
                        @if($paymentMeta['code'] !== 'paid' && !$order->isCancelled())
                            <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200 text-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <div class="space-y-1">
                                    <span class="font-bold text-amber-900 flex items-center gap-1.5">
                                        <i data-lucide="alert-circle" class="w-4 h-4 text-amber-600"></i>
                                        Menunggu Pembayaran
                                    </span>
                                    <p class="text-slate-700">
                                        Total Tagihan: <strong class="text-corporate">Rp {{ number_format((float) $order->total_cost, 0, ',', '.') }}</strong> &bull;
                                        Transfer ke: <strong class="text-corporate">Bank Mandiri 156-00-1928374-1</strong> a.n <strong>CV PRASTA SOLUSI INDONESIA</strong>
                                    </p>
                                    <p class="text-slate-500 text-[11px]">
                                        Batas Waktu Pembayaran (Jatuh Tempo): <strong class="text-amber-800">{{ $order->invoice?->due_date ? $order->invoice->due_date->format('d M Y') : 'Sesuai Tagihan' }}</strong>
                                    </p>
                                </div>
                                @if(! $latestPayment || $latestPayment->status === 'failed')
                                    <div class="shrink-0">
                                        <button type="button"
                                                onclick="openUploadModal('{{ $order->id }}', '{{ $order->order_number }}', '{{ addslashes($service?->name ?? 'Layanan') }}', '{{ (float) $order->total_cost }}')"
                                                class="px-4 py-2 bg-amber-600 hover:bg-amber-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                                            <i data-lucide="upload-cloud" class="w-4 h-4"></i>
                                            <span>Upload Bukti Pembayaran</span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <!-- 5. Riwayat Pembayaran Langsung -->
                        <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-50/70 border border-slate-100 text-xs space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-700 flex items-center gap-1.5 text-xs">
                                    <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-400"></i>
                                    Riwayat Pembayaran
                                </span>
                                <span class="text-[11px] text-slate-400">Log Aktivitas Keuangan</span>
                            </div>

                            <div class="space-y-1.5 pt-1">
                                @php
                                    $logs = $order->paymentLogs->take(4);
                                @endphp
                                @forelse($logs as $log)
                                    <div class="flex items-start gap-2 text-slate-600 text-[11px]">
                                        <span class="text-slate-400 mt-0.5">&bull;</span>
                                        <div class="flex-1">
                                            <strong class="font-mono text-corporate uppercase">{{ $log->status }}</strong>
                                            <span>&mdash; {{ $log->notes ?? 'Pembaruan status pembayaran' }}</span>
                                            <span class="text-slate-400">({{ $log->created_at->format('d M Y, H:i') }} WIB)</span>
                                        </div>
                                    </div>
                                @empty
                                    @if($latestPayment)
                                        <div class="flex items-start gap-2 text-slate-600 text-[11px]">
                                            <span class="text-slate-400 mt-0.5">&bull;</span>
                                            <div class="flex-1">
                                                <strong class="font-mono text-corporate uppercase">{{ $latestPayment->status }}</strong>
                                                <span>&mdash; {{ $paymentMeta['label'] }}</span>
                                                <span class="text-slate-400">({{ $latestPayment->created_at->format('d M Y, H:i') }} WIB)</span>
                                            </div>
                                        </div>
                                    @else
                                        <div class="flex items-start gap-2 text-slate-500 text-[11px] italic">
                                            <span class="text-slate-400 mt-0.5">&bull;</span>
                                            <div class="flex-1">
                                                <strong class="font-mono text-slate-700 not-italic">PENDING</strong>
                                                <span>&mdash; Menunggu konfirmasi dan pembayaran dari pelanggan</span>
                                                <span class="text-slate-400 not-italic">({{ $order->created_at->format('d M Y, H:i') }} WIB)</span>
                                            </div>
                                        </div>
                                    @endif
                                @endforelse
                            </div>
                        </div>

                        <!-- 6. Bottom Action Buttons: [Invoice] [Unduh PDF] [Lihat Bukti] [Batalkan Pesanan] [Upload Bukti] -->
                        <div class="pt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100">
                            <div class="flex flex-wrap items-center gap-2">
                                @if(! $order->isCancelled())
                                    <a href="{{ route('klien.orders.invoice', $order->id) }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-corporate rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                                        <i data-lucide="file-text" class="w-3.5 h-3.5 text-sky-600"></i>
                                        <span>Invoice</span>
                                    </a>
                                    <a href="{{ route('klien.orders.invoice.pdf', $order->id) }}" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                        <span>Unduh PDF</span>
                                    </a>
                                    @if($latestPayment && $latestPayment->payment_proof)
                                        <a href="{{ route('payments.proof', $latestPayment->id) }}" target="_blank" class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>Lihat Bukti</span>
                                        </a>
                                    @endif
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if($order->isCancelled())
                                    <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i data-lucide="slash" class="w-3.5 h-3.5"></i>
                                        <span>Pesanan Dibatalkan</span>
                                    </span>
                                @else
                                    @if($order->canBeCancelled())
                                        <button type="button"
                                                data-action="{{ route('klien.orders.cancel', $order->id) }}"
                                                data-order-number="{{ $order->order_number }}"
                                                data-service-name="{{ $service?->name ?? 'Layanan Perizinan & Sertifikasi' }}"
                                                onclick="openCancelOrderModal(this)"
                                                class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                                            <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                            <span>Batalkan Pesanan</span>
                                        </button>
                                    @endif
                                    @if($paymentMeta['code'] !== 'paid' && (! $latestPayment || $latestPayment->status === 'failed'))
                                        <button type="button"
                                                onclick="openUploadModal('{{ $order->id }}', '{{ $order->order_number }}', '{{ addslashes($service?->name ?? 'Layanan') }}', '{{ (float) $order->total_cost }}')"
                                                class="px-4 py-2 bg-amber-600 hover:bg-amber-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 transition shadow-sm">
                                            <i data-lucide="upload-cloud" class="w-3.5 h-3.5"></i>
                                            <span>Upload Bukti Pembayaran</span>
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="bg-white rounded-3xl p-12 border border-dashed border-slate-200 text-center">
                        <i data-lucide="receipt" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
                        <h3 class="text-base font-bold text-corporate">Belum Ada Pesanan Layanan</h3>
                        <p class="text-xs text-slate-500 mt-1 mb-5">Silakan pilih layanan perizinan atau sertifikasi dari katalog kami untuk memulai pengajuan.</p>
                        <a href="{{ route('klien.services.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs rounded-xl shadow-md transition">
                            <i data-lucide="layers" class="w-4 h-4"></i>
                            <span>Jelajahi Katalog Layanan</span>
                        </a>
                    </div>
                @endforelse

                @if($orders->hasPages())
                    <div class="pt-2">{{ $orders->links() }}</div>
                @endif
            </div>
        </div>
    </main>

    <!-- Modal Konfirmasi Pembatalan Pesanan -->
    <div id="cancelOrderModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100">
            <div class="flex items-start justify-between pb-3 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-corporate">Konfirmasi Pembatalan Pesanan</h3>
                        <p id="cancelOrderSubtitle" class="text-xs text-slate-500">-</p>
                    </div>
                </div>
                <button type="button" onclick="closeCancelOrderModal()" class="text-slate-400 hover:text-slate-600 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <p class="text-xs text-slate-600 leading-relaxed mb-4">
                Apakah Anda yakin ingin membatalkan pesanan ini? Pesanan yang dibatalkan tidak dapat dilanjutkan ke pembayaran namun tetap tersimpan sebagai riwayat transaksi.
            </p>

            <form id="cancelOrderForm" method="POST" action="#" class="space-y-4">
                @csrf
                <div>
                    <label for="cancelReasonInput" class="block text-xs font-bold text-slate-700 mb-1">Alasan Pembatalan (Opsional)</label>
                    <textarea id="cancelReasonInput" name="cancel_reason" rows="3" maxlength="500"
                              placeholder="Misal: Salah memilih jenis layanan atau ingin mengubah paket..."
                              class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-rose-500 focus:bg-white"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" onclick="closeCancelOrderModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                        Tidak, Kembali
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-sm">
                        Ya, Batalkan Pesanan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Upload Bukti Pembayaran -->
    <div id="uploadPaymentModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between pb-3 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                        <i data-lucide="upload-cloud" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-corporate">Upload Bukti Pembayaran</h3>
                        <p id="uploadModalSubtitle" class="text-xs text-slate-500">-</p>
                    </div>
                </div>
                <button type="button" onclick="closeUploadModal()" class="text-slate-400 hover:text-slate-600 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="uploadPaymentForm" method="POST" action="#" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="modalPaymentMethod" class="block text-xs font-bold text-slate-700 mb-1">Metode Pembayaran *</label>
                    <select id="modalPaymentMethod" name="payment_method" required onchange="handleModalMethodChange()"
                            class="w-full px-3.5 py-2.5 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-sky-500">
                        @foreach($paymentMethods as $methodKey => $methodInfo)
                            <option value="{{ $methodKey }}">{{ $methodKey }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Detail Rekening Tujuan Sesuai Pilihan -->
                <div id="modalMethodDetails" class="space-y-2">
                    @foreach($paymentMethods as $methodKey => $methodInfo)
                        @if($methodInfo['type'] === 'bank')
                            <div data-method-panel="{{ $methodKey }}" class="p-3.5 rounded-xl bg-sky-50 border border-sky-100 text-xs space-y-1.5 {{ $loop->first ? '' : 'hidden' }}">
                                <div class="flex justify-between items-center">
                                    <strong class="text-sky-900">{{ $methodInfo['bank_name'] }} ({{ $methodInfo['branch'] }})</strong>
                                    <span class="text-[10px] bg-white text-sky-700 px-2 py-0.5 rounded-md font-semibold border border-sky-200">Rekening Resmi</span>
                                </div>
                                <p class="text-slate-600 text-[11px]">No. Rekening: <strong class="font-mono text-corporate text-xs">{{ $methodInfo['account_number'] }}</strong></p>
                                <p class="text-slate-600 text-[11px]">Atas Nama: <strong class="text-corporate">{{ $methodInfo['account_holder'] }}</strong></p>
                            </div>
                        @else
                            <div data-method-panel="{{ $methodKey }}" class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs hidden text-center space-y-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 inline-block">QRIS Nasional</span>
                                <div class="w-32 mx-auto bg-white p-2 rounded-xl border border-slate-200">
                                    <img src="{{ asset($methodInfo['qr_image']) }}" alt="QRIS" class="w-full h-auto">
                                </div>
                                <p class="text-slate-600 text-[11px]">{{ $methodInfo['merchant_name'] }}</p>
                            </div>
                        @endif
                    @endforeach
                </div>

                <div>
                    <label for="modalSenderName" class="block text-xs font-bold text-slate-700 mb-1">Nama Pemilik Rekening / Pengirim *</label>
                    <input type="text" id="modalSenderName" name="sender_name" required maxlength="150"
                           placeholder="Contoh: Budi Santoso"
                           class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-sky-500">
                </div>

                <div>
                    <label for="modalAmount" class="block text-xs font-bold text-slate-700 mb-1">Nominal Pembayaran (Rp) *</label>
                    <input type="number" id="modalAmount" name="amount" required min="1" step="any"
                           class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-sky-500 font-mono font-bold">
                    <p class="text-[10px] text-slate-400 mt-1">Pastikan nominal transfer sesuai atau lebih besar dari total tagihan pesanan.</p>
                </div>

                <div>
                    <label for="modalPaymentProof" class="block text-xs font-bold text-slate-700 mb-1">File Bukti Transfer / Pembayaran *</label>
                    <input type="file" id="modalPaymentProof" name="payment_proof" required accept=".jpg,.jpeg,.png,.pdf"
                           class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100">
                    <p class="text-[10px] text-slate-400 mt-1">Format: JPG, PNG, atau PDF. Maksimal 5 MB.</p>
                </div>

                <div>
                    <label for="modalNotes" class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
                    <textarea id="modalNotes" name="notes" rows="2" maxlength="500"
                              placeholder="Misal: Sudah ditransfer via m-banking..."
                              class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-sky-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeUploadModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold shadow-sm flex items-center gap-1.5">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Kirim Bukti Pembayaran</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function openCancelOrderModal(button) {
            const modal = document.getElementById('cancelOrderModal');
            const form = document.getElementById('cancelOrderForm');
            const subtitle = document.getElementById('cancelOrderSubtitle');
            const reason = document.getElementById('cancelReasonInput');

            form.action = button.dataset.action || '#';
            subtitle.textContent = (button.dataset.orderNumber || '') + ' — ' + (button.dataset.serviceName || '');
            if (reason) reason.value = '';
            modal.classList.remove('hidden');
        }

        function closeCancelOrderModal() {
            document.getElementById('cancelOrderModal').classList.add('hidden');
        }

        function openUploadModal(orderId, orderNumber, serviceName, amount) {
            const modal = document.getElementById('uploadPaymentModal');
            const form = document.getElementById('uploadPaymentForm');
            const subtitle = document.getElementById('uploadModalSubtitle');
            const amountInput = document.getElementById('modalAmount');

            form.action = '/klien/pesanan/' + orderId + '/pembayaran';
            subtitle.textContent = orderNumber + ' — ' + serviceName;
            if (amountInput) amountInput.value = amount;

            modal.classList.remove('hidden');
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }

        function closeUploadModal() {
            document.getElementById('uploadPaymentModal').classList.add('hidden');
        }

        function handleModalMethodChange() {
            const select = document.getElementById('modalPaymentMethod');
            const val = select.value;
            document.querySelectorAll('#modalMethodDetails [data-method-panel]').forEach(panel => {
                if (panel.getAttribute('data-method-panel') === val) {
                    panel.classList.remove('hidden');
                } else {
                    panel.classList.add('hidden');
                }
            });
        }
    </script>
</body>
</html>
