<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi &amp; Pembayaran - {{ $order->order_number }} - IzinYou</title>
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
        <!-- Top Header -->
        <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-8 shrink-0 sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleKlienSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <!-- Breadcrumb -->
                    <div class="flex items-center gap-1.5 text-xs text-slate-400 mb-0.5">
                        <a href="{{ route('klien.dashboard') }}" class="hover:text-corporate">Dashboard</a>
                        <span>&bull;</span>
                        <a href="{{ route('klien.orders.index') }}" class="hover:text-corporate">Pesanan &amp; Pembayaran</a>
                        <span>&bull;</span>
                        <span class="text-sky-600 font-mono font-bold">{{ $order->order_number }}</span>
                    </div>
                    <h2 class="text-base sm:text-xl font-bold text-corporate">Detail Transaksi &amp; Pembayaran</h2>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('klien.orders.index') }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Kembali</span>
                </a>
                <a href="{{ route('klien.projects.show', $order->id) }}" class="px-3.5 py-2 bg-sky-600 hover:bg-sky-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shadow-sm transition">
                    <i data-lucide="folder-kanban" class="w-4 h-4"></i>
                    <span>Kelola Proyek &amp; Dokumen</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
        </header>

        @include('klien.partials.alerts')

        <div class="flex-1 p-4 sm:p-8">
            <div class="max-w-6xl mx-auto space-y-6">

                <!-- Notifikasi Hasil Layanan Resmi (Jika Ada) -->
                @if($order->hasIssuedServiceResult() && $serviceResult)
                    <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-emerald-50 via-teal-50 to-sky-50 border border-emerald-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                <i data-lucide="award" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <span class="px-2.5 py-0.5 bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase tracking-wider rounded-md border border-emerald-200">
                                    Hasil Layanan Resmi Diterbitkan
                                </span>
                                <h4 class="text-sm sm:text-base font-bold text-corporate mt-1">
                                    {{ $serviceResult->result_title ?? 'Dokumen Resmi' }}
                                </h4>
                                <p class="text-xs text-slate-600">
                                    @if($serviceResult->result_number)
                                        No. SK: <strong class="font-mono text-corporate">{{ $serviceResult->result_number }}</strong> &bull;
                                    @endif
                                    Diterbitkan pada {{ $serviceResult->issued_at?->format('d M Y, H:i') ?? '-' }} WIB
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('klien.orders.results.download', ['order' => $order->id, 'result' => $serviceResult->id, 'mode' => 'inline']) }}" target="_blank" class="px-3.5 py-1.5 bg-white border border-slate-200 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-50 transition">
                                Lihat Hasil
                            </a>
                            <a href="{{ route('klien.orders.results.download', ['order' => $order->id, 'result' => $serviceResult->id]) }}" class="px-3.5 py-1.5 bg-emerald-600 text-white rounded-xl text-xs font-bold hover:bg-emerald-500 transition flex items-center gap-1">
                                <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                <span>Unduh Hasil</span>
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Bridge Banner ke Halaman Proyek & Dokumen -->
                <div class="p-4 sm:p-5 rounded-3xl bg-gradient-to-r from-sky-50 via-indigo-50 to-slate-50 border border-sky-200 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-sky-600 text-white flex items-center justify-center shrink-0 mt-0.5">
                            <i data-lucide="folder-kanban" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-0.5">
                                <h4 class="text-sm sm:text-base font-bold text-corporate">Pengelolaan Proyek &amp; Berkas Persyaratan</h4>
                                <span class="px-2 py-0.5 bg-sky-100 text-sky-800 text-[10px] font-bold rounded-md font-mono">{{ (int) ($order->progress_percentage ?? 15) }}%</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-0.5">
                                Tahap pengerjaan saat ini: <strong class="text-sky-700">{{ $order->current_stage ?? 'Pesanan Diterima' }}</strong>
                                @if($order->trackings->isNotEmpty())
                                    &bull; <span class="text-slate-500">{{ $order->trackings->sortByDesc('id')->first()->description }}</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('klien.projects.show', $order->id) }}" class="px-4 py-2 bg-corporate hover:bg-slate-800 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 shrink-0 transition shadow-xs">
                        <span>Buka Proyek &amp; Dokumen</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 text-sky-400"></i>
                    </a>
                </div>

                <!-- Linimasa Otomatis Perkembangan Berkas (Ringkas) -->
                @if($order->trackings->isNotEmpty())
                    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-sm">
                        <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100">
                            <h3 class="font-bold text-corporate text-sm flex items-center gap-2">
                                <i data-lucide="history" class="w-4 h-4 text-sky-600"></i>
                                Linimasa Otomatis Perkembangan Berkas
                            </h3>
                            <button type="button" onclick="openUpdatesModal()" class="text-xs text-sky-600 font-bold hover:underline">
                                Buka Seluruh Linimasa Proyek &rarr;
                            </button>
                        </div>
                        <div class="space-y-1.5 text-xs">
                            @foreach($order->trackings as $track)
                                <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                    <span class="font-bold text-corporate">{{ $track->stage_name }}</span>
                                    <span class="text-[11px] text-slate-400">{{ \Carbon\Carbon::parse($track->date_recorded)->format('d M Y, H:i') }} WIB</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- 1. Grid Dua Kolom: Rincian Pesanan & Form Pembayaran -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

                    <!-- Kolom Kiri: Rincian Tagihan & Invoice -->
                    <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm space-y-5">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h3 class="font-bold text-corporate text-base flex items-center gap-2">
                                <i data-lucide="receipt" class="w-5 h-5 text-sky-600"></i>
                                Rincian Pesanan &amp; Biaya
                            </h3>
                            <span class="font-mono text-xs font-bold bg-slate-900 text-white px-2.5 py-1 rounded-lg">{{ $order->order_number }}</span>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div>
                                <span class="text-slate-400 block text-[11px]">Nama Layanan</span>
                                <h4 class="font-bold text-corporate text-sm mt-0.5">{{ $service?->name ?? 'Layanan Perizinan' }}</h4>
                                <span class="text-slate-500 text-[11px]">{{ $service?->category?->name ?? 'Regulasi' }}</span>
                            </div>

                            <div class="flex justify-between items-center py-2 border-t border-slate-100">
                                <span class="text-slate-500">Tanggal Pengajuan:</span>
                                <strong class="text-slate-700">{{ $order->created_at->format('d F Y, H:i') }} WIB</strong>
                            </div>

                            <div class="flex justify-between items-center py-2 border-t border-slate-100">
                                <span class="text-slate-500">Harga Paket Layanan:</span>
                                <span class="font-mono font-bold text-slate-800">Rp {{ number_format((float) ($service?->price ?? $order->total_cost), 0, ',', '.') }}</span>
                            </div>

                            @if((float) $order->discount_amount > 0)
                                <div class="flex justify-between items-center py-2 border-t border-slate-100 text-emerald-600">
                                    <span>Potongan Voucher ({{ $order->promo_code }}):</span>
                                    <span class="font-mono font-bold">- Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}</span>
                                </div>
                            @endif

                            <div class="pt-2.5 border-t border-slate-100 flex justify-between items-center text-sm font-black text-corporate">
                                <span>Total Tagihan:</span>
                                <span class="text-sky-700 text-lg">Rp {{ number_format((float) $order->total_cost, 0, ',', '.') }}</span>
                            </div>

                            <div class="flex justify-between items-center py-2 border-t border-slate-100">
                                <span class="text-slate-500">Status Pembayaran:</span>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold
                                    @if($paymentMeta['badge'] === 'emerald') bg-emerald-50 text-emerald-700 border border-emerald-200
                                    @elseif($paymentMeta['badge'] === 'rose') bg-rose-50 text-rose-700 border border-rose-200
                                    @elseif($paymentMeta['badge'] === 'sky') bg-sky-50 text-sky-700 border border-sky-200
                                    @else bg-amber-50 text-amber-700 border border-amber-200 @endif">
                                    {{ $paymentMeta['label'] }}
                                </span>
                            </div>

                            @if($invoice)
                                <div class="pt-2 border-t border-slate-100">
                                    <span class="text-[11px] text-slate-400 block mb-1.5">Dokumen Tagihan Resmi:</span>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('klien.orders.invoice', $order->id) }}" class="flex-1 py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-corporate font-bold text-xs flex items-center justify-center gap-1.5 transition">
                                            <i data-lucide="file-text" class="w-3.5 h-3.5 text-sky-600"></i>
                                            <span>Lihat Invoice</span>
                                        </a>
                                        <a href="{{ route('klien.orders.invoice.pdf', $order->id) }}" class="py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs flex items-center justify-center gap-1.5 border border-rose-200 transition">
                                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                            <span>Unduh PDF</span>
                                        </a>
                                    </div>
                                </div>
                            @endif

                            @if($order->canBeCancelled())
                                <div class="pt-3 border-t border-slate-100">
                                    <button type="button"
                                            data-action="{{ route('klien.orders.cancel', $order->id) }}"
                                            data-order-number="{{ $order->order_number }}"
                                            data-service-name="{{ $service?->name ?? 'Layanan' }}"
                                            onclick="openCancelOrderModal(this)"
                                            class="w-full py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-xs flex items-center justify-center gap-1.5 transition">
                                        <i data-lucide="x-circle" class="w-3.5 h-3.5"></i>
                                        <span>Batalkan Pesanan Ini</span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Kolom Kanan: Pembayaran & Unggah Bukti Pembayaran -->
                    <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-sm" id="pembayaran">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                            <h3 class="font-bold text-corporate text-base flex items-center gap-2">
                                <i data-lucide="credit-card" class="w-5 h-5 text-sky-600"></i>
                                Pembayaran &amp; Konfirmasi Transfer
                            </h3>
                            <span class="text-xs font-bold {{ $order->isCancelled() ? 'text-rose-600' : 'text-slate-500' }}">
                                Status: {{ $order->statusLabel() }}
                            </span>
                        </div>

                        @php
                            $latestPayment = $order->latestPayment;
                            $selectedMethod = old('payment_method', 'Transfer Bank Mandiri');
                            if (! array_key_exists($selectedMethod, $paymentMethods)) {
                                $selectedMethod = 'Transfer Bank Mandiri';
                            }
                        @endphp

                        @if($order->isCancelled())
                            <div class="mb-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-900 space-y-1.5">
                                <div class="flex items-center gap-2 font-bold text-rose-900">
                                    <i data-lucide="ban" class="w-4 h-4 text-rose-600"></i>
                                    <span>Pesanan Telah Dibatalkan</span>
                                </div>
                                <p>{{ $order->cancellationReason() ?: 'Pesanan ini telah dibatalkan oleh pelanggan dan tetap tersimpan sebagai riwayat transaksi.' }}</p>
                            </div>
                        @elseif($latestPayment && $latestPayment->status === 'failed')
                            <div class="mb-4 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-800 space-y-1">
                                <div class="flex items-center gap-2 font-bold text-rose-900">
                                    <i data-lucide="x-circle" class="w-4 h-4 text-rose-600"></i>
                                    <span>Bukti Pembayaran Ditolak</span>
                                </div>
                                <p><strong>Alasan Penolakan:</strong> {{ $latestPayment->rejection_reason ?: 'Bukti transfer tidak sesuai. Silakan unggah ulang bukti yang valid.' }}</p>
                                <p class="text-[11px] text-rose-700">Anda dapat mengunggah ulang bukti pembayaran yang benar menggunakan formulir di bawah ini.</p>
                            </div>
                        @elseif($latestPayment && $latestPayment->status === 'waiting_confirmation')
                            <div class="mb-4 p-4 rounded-2xl bg-sky-50 border border-sky-200 text-xs text-sky-900 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold flex items-center gap-1.5">
                                        <i data-lucide="clock" class="w-4 h-4 text-sky-600"></i>
                                        Menunggu Verifikasi Petugas Finance
                                    </span>
                                    <a href="{{ route('payments.proof', $latestPayment->id) }}" target="_blank" class="px-3 py-1 bg-white border border-sky-300 rounded-lg text-sky-700 font-bold hover:bg-sky-100 transition">
                                        Lihat Bukti Diunggah
                                    </a>
                                </div>
                                <p>Metode: <strong>{{ $latestPayment->payment_method }}</strong> (a.n. {{ $latestPayment->sender_name }}) &bull; Nominal: <strong>Rp {{ number_format((float) $latestPayment->amount, 0, ',', '.') }}</strong></p>
                            </div>
                        @elseif($latestPayment && $latestPayment->status === 'success')
                            <div class="mb-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold flex items-center gap-1.5">
                                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                                        Pembayaran Berhasil Diverifikasi (Lunas)
                                    </span>
                                    @if($latestPayment->payment_proof)
                                        <a href="{{ route('payments.proof', $latestPayment->id) }}" target="_blank" class="px-3 py-1 bg-white border border-emerald-300 rounded-lg text-emerald-700 font-bold hover:bg-emerald-100 transition">
                                            Lihat Bukti
                                        </a>
                                    @endif
                                </div>
                                <p>Diverifikasi pada {{ $latestPayment->verified_at?->format('d M Y, H:i') ?? $latestPayment->updated_at->format('d M Y, H:i') }} WIB &bull; Rp {{ number_format((float) $latestPayment->amount, 0, ',', '.') }}</p>
                            </div>
                        @endif

                        @if(! $order->isCancelled() && (! $latestPayment || $latestPayment->status === 'failed'))
                            <form action="{{ route('klien.orders.payment.store', $order->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                                @csrf
                                <div>
                                    <label for="paymentMethodSelect" class="block text-xs font-bold text-slate-700 mb-1">Metode Pembayaran *</label>
                                    <select id="paymentMethodSelect" name="payment_method" required onchange="updatePaymentMethodDetails()"
                                            class="w-full px-3.5 py-2.5 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-sky-500">
                                        @foreach($paymentMethods as $methodKey => $methodInfo)
                                            <option value="{{ $methodKey }}" @selected($selectedMethod === $methodKey)>{{ $methodKey }}</option>
                                        @endforeach
                                    </select>
                                    @error('payment_method')<p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>@enderror
                                </div>

                                <!-- Detail Tujuan Pembayaran Dinamis sesuai Metode Terpilih -->
                                <div id="paymentMethodDetails" class="space-y-3">
                                    @foreach($paymentMethods as $methodKey => $methodInfo)
                                        @if($methodInfo['type'] === 'bank')
                                            <div data-payment-panel="{{ $methodKey }}"
                                                 class="p-4 rounded-2xl bg-sky-50/70 border border-sky-200 text-xs space-y-2 {{ $selectedMethod === $methodKey ? '' : 'hidden' }}">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-bold text-sky-900">{{ $methodInfo['bank_name'] }} ({{ $methodInfo['branch'] }})</span>
                                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-sky-700 border border-sky-200">Rekening Resmi</span>
                                                </div>
                                                <div class="flex flex-wrap items-center justify-between gap-2 bg-white px-3.5 py-2.5 rounded-xl border border-sky-100">
                                                    <div>
                                                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Nomor Rekening Tujuan</span>
                                                        <strong class="font-mono text-sm sm:text-base font-black text-corporate">{{ $methodInfo['account_number'] }}</strong>
                                                    </div>
                                                    <button type="button" onclick="copyPaymentAccount('{{ $methodInfo['account_number'] }}')"
                                                            class="px-3 py-1.5 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold text-[11px] transition">
                                                        Salin Rekening
                                                    </button>
                                                </div>
                                                <p class="text-slate-600">Atas Nama Pemilik Rekening: <strong class="text-corporate">{{ $methodInfo['account_holder'] }}</strong></p>
                                            </div>
                                        @else
                                            <div data-payment-panel="{{ $methodKey }}"
                                                 class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs {{ $selectedMethod === $methodKey ? '' : 'hidden' }}">
                                                <div class="flex flex-col sm:flex-row items-center gap-4">
                                                    <div class="w-36 shrink-0 bg-white p-2 rounded-2xl border border-slate-200 shadow-sm text-center">
                                                        <img src="{{ asset($methodInfo['qr_image']) }}" alt="QRIS {{ $methodInfo['merchant_name'] }}" class="w-full h-auto rounded-lg">
                                                    </div>
                                                    <div class="flex-1 space-y-2 text-center sm:text-left">
                                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">QRIS Nasional (M-Banking &amp; E-Wallet)</span>
                                                        <div>
                                                            <p class="text-[11px] text-slate-500">Nama Merchant</p>
                                                            <p class="font-extrabold text-corporate text-sm">{{ $methodInfo['merchant_name'] }}</p>
                                                        </div>
                                                        <div class="flex flex-wrap justify-center sm:justify-start gap-x-4 gap-y-1 text-[11px] text-slate-600">
                                                            <span>NMID: <strong class="font-mono text-corporate">{{ $methodInfo['nmid'] }}</strong></span>
                                                            <span>Nominal: <strong class="text-sky-700">Rp {{ number_format((float) $order->total_cost, 0, ',', '.') }}</strong></span>
                                                        </div>
                                                        <p class="text-[11px] text-slate-500 leading-relaxed">
                                                            Pindai QRIS menggunakan BCA Mobile, Livin' Mandiri, BNI Mobile, GoPay, OVO, atau DANA, lalu unggah bukti transaksi berhasil di bawah ini.
                                                        </p>
                                                        <button type="button" onclick="document.getElementById('qrisPreviewModal').classList.remove('hidden')"
                                                                class="px-3.5 py-2 bg-corporate hover:bg-slate-800 text-white rounded-xl text-[11px] font-bold inline-flex items-center gap-1.5 transition shadow-sm">
                                                            <i data-lucide="zoom-in" class="w-3.5 h-3.5"></i>
                                                            <span>Lihat QRIS Lebih Jelas</span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div>
                                        <label id="senderNameLabel" class="block text-xs font-bold text-slate-700 mb-1">Nama Pemilik Rekening / Pengirim *</label>
                                        <input id="senderNameInput" type="text" name="sender_name" value="{{ old('sender_name', $user->name) }}" required placeholder="Nama sesuai bukti pembayaran" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-sky-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Pembayaran (Rp) *</label>
                                        <input type="number" name="amount" value="{{ old('amount', (int) $order->total_cost) }}" min="{{ (int) $order->total_cost }}" required class="w-full px-3.5 py-2.5 text-xs font-bold bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-sky-500">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">File Bukti Pembayaran (JPG, PNG, PDF, Maks. 5 MB) *</label>
                                        <input type="file" name="payment_proof" required accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 border border-slate-200 rounded-xl bg-slate-50 p-1">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan / Referensi Transaksi (Opsional)</label>
                                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Nomor referensi / jam pembayaran" class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-sky-500">
                                    </div>
                                </div>

                                <button type="submit" class="px-5 py-2.5 bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs rounded-xl shadow-md flex items-center gap-2 transition">
                                    <i data-lucide="upload" class="w-4 h-4"></i>
                                    <span>{{ $latestPayment && $latestPayment->status === 'failed' ? 'Unggah Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}</span>
                                </button>
                            </form>
                        @endif

                        @if($order->paymentLogs->isNotEmpty())
                            <div class="mt-5 pt-4 border-t border-slate-100">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Riwayat Status Pembayaran:</p>
                                <div class="space-y-1.5 text-xs">
                                    @foreach($order->paymentLogs as $log)
                                        <div class="flex items-center justify-between gap-2 text-slate-600 bg-slate-50 px-3 py-2 rounded-xl">
                                            <span><strong>{{ strtoupper($log->status) }}</strong> — {{ $log->notes }}</span>
                                            <span class="text-[11px] text-slate-400 shrink-0">{{ $log->created_at->format('d M Y H:i') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </main>

    <!-- Modal Pratinjau QRIS -->
    @if(isset($paymentMethods['QRIS Nasional']))
        @php $qrisData = $paymentMethods['QRIS Nasional']; @endphp
        <div id="qrisPreviewModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-slate-100 text-center relative">
                <button type="button" onclick="document.getElementById('qrisPreviewModal').classList.add('hidden')" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
                <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="qr-code" class="w-6 h-6"></i>
                </div>
                <h3 class="text-base font-bold text-corporate mb-0.5">{{ $qrisData['merchant_name'] }}</h3>
                <p class="text-xs text-slate-500 mb-4">NMID: <span class="font-mono font-bold">{{ $qrisData['nmid'] }}</span></p>
                <div class="bg-slate-50 p-3 rounded-2xl border border-slate-200 mb-4">
                    <img src="{{ asset($qrisData['qr_image']) }}" alt="QRIS {{ $qrisData['merchant_name'] }}" class="w-full h-auto rounded-xl">
                </div>
                <p class="text-xs text-slate-600 mb-4">
                    Total: <strong class="text-sky-700 text-sm">Rp {{ number_format((float) $order->total_cost, 0, ',', '.') }}</strong>
                </p>
                <button type="button" onclick="document.getElementById('qrisPreviewModal').classList.add('hidden')" class="w-full py-2.5 bg-corporate hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition">
                    Tutup
                </button>
            </div>
        </div>
    @endif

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

    <script>
        lucide.createIcons();

        function updatePaymentMethodDetails() {
            const select = document.getElementById('paymentMethodSelect');
            if (!select) return;
            const chosen = select.value;
            document.querySelectorAll('[data-payment-panel]').forEach(el => {
                if (el.getAttribute('data-payment-panel') === chosen) {
                    el.classList.remove('hidden');
                } else {
                    el.classList.add('hidden');
                }
            });
        }

        function copyPaymentAccount(accNumber) {
            navigator.clipboard.writeText(accNumber).then(() => {
                alert('Nomor rekening ' + accNumber + ' berhasil disalin.');
            }).catch(() => {
                prompt('Salin nomor rekening:', accNumber);
            });
        }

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
    </script>

    <!-- Modal Riwayat Pembaruan & Aktivitas -->
    @include('klien.partials.updates-modal', ['trackings' => $order->trackings, 'order' => $order])
</body>
</html>
