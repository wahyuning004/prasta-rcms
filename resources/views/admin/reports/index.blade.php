<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pusat Ekspor Laporan - IzinYou Admin</title>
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
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-sky-500 selection:text-white min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    <!-- Sidebar Navigation -->
    @include('admin.partials.sidebar')

    <!-- Main Content Area -->
    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/50">
        
        <!-- Top Header Bar -->
        <header class="h-20 bg-white border-b border-slate-200 flex items-center justify-between px-8 shrink-0 sticky top-0 z-20">
            <div>
                <div class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-corporate">Dashboard</a>
                    <span>/</span>
                    <span class="text-sky-600 font-semibold">Pusat Laporan</span>
                </div>
                <h2 class="text-xl font-bold text-corporate">Ekspor Rekapitulasi Data Keuangan &amp; Laporan Mutu</h2>
            </div>
            
            <div class="flex items-center gap-2">
                <span class="text-xs text-slate-400 font-medium">Format Tersedia:</span>
                <span class="bg-rose-100 text-rose-700 font-bold text-xs px-2.5 py-1 rounded-lg">PDF</span>
                <span class="bg-sky-100 text-sky-700 font-bold text-xs px-2.5 py-1 rounded-lg">Excel (CSV)</span>
            </div>
        </header>

        <!-- Scrollable Content -->
        <div class="flex-1 p-8">

            <!-- 1. Export Action Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                
                <!-- Card 1: Rekapitulasi Proyek & Transaksi Utama -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-100 shadow-sm relative overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-indigo-100 text-indigo-700 flex items-center justify-center">
                                <i data-lucide="layers" class="w-6 h-6"></i>
                            </div>
                            <span class="text-xs font-bold text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full border border-indigo-100">
                                Rekap Eksekutif
                            </span>
                        </div>

                        <h3 class="text-base font-bold text-corporate mb-2">Laporan Rekapitulasi Proyek &amp; Transaksi</h3>
                        <p class="text-xs text-slate-500 leading-relaxed mb-4">
                            Laporan komprehensif berisi seluruh data pengajuan perizinan, data klien, jenis layanan, tahapan progres, estimasi nilai proyek, dan status pembayaran.
                        </p>

                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 mb-6 space-y-2 text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span>Total Projek Masuk:</span>
                                <strong class="text-corporate font-bold">{{ $stats['totalOrders'] }} Pesanan</strong>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Estimasi Nilai Projek:</span>
                                <strong class="text-indigo-600 font-bold">Rp {{ number_format($stats['totalRevenue'], 0, ',', '.') }}</strong>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Status Selesai:</span>
                                <strong class="text-emerald-600 font-bold">{{ $stats['completedOrders'] }} Berhasil</strong>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-4 border-t border-slate-100">
                        <a href="{{ route('admin.reports.projects.pdf') }}" target="_blank" class="flex items-center justify-center gap-1.5 py-2.5 px-3 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition-all">
                            <i data-lucide="file-text" class="w-4 h-4"></i>
                            Ekspor PDF
                        </a>
                        <a href="{{ route('admin.reports.projects.excel') }}" class="flex items-center justify-center gap-1.5 py-2.5 px-3 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-bold shadow-md transition-all">
                            <i data-lucide="sheet" class="w-4 h-4"></i>
                            Ekspor Excel
                        </a>
                    </div>
                </div>

                <!-- Card 2: Rekapitulasi Keuangan -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-100 shadow-sm relative overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-sky-100 text-sky-700 flex items-center justify-center">
                                <i data-lucide="wallet" class="w-6 h-6"></i>
                            </div>
                            <span class="text-xs font-bold text-sky-600 bg-sky-50 px-3 py-1 rounded-full border border-sky-100">
                                Mutasi Keuangan
                            </span>
                        </div>

                        <h3 class="text-base font-bold text-corporate mb-2">Rekapitulasi Mutasi Keuangan &amp; Transaksi</h3>
                        <p class="text-xs text-slate-500 leading-relaxed mb-4">
                            Laporan resmi berisi seluruh riwayat pemesanan layanan perizinan, mutasi dana masuk, verifikasi bukti transfer, dan status pembayaran dari setiap klien mitra.
                        </p>

                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 mb-6 space-y-2 text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span>Akumulasi Transaksi:</span>
                                <strong class="text-corporate font-bold">Rp {{ number_format($stats['totalRevenue'], 0, ',', '.') }}</strong>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Total Transaksi:</span>
                                <strong class="text-corporate font-bold">{{ $stats['totalOrders'] }} Pesanan</strong>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Status Transaksi Sukses:</span>
                                <strong class="text-sky-600 font-bold">{{ $stats['completedOrders'] }} Berhasil</strong>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-4 border-t border-slate-100">
                        <a href="{{ route('admin.reports.finance.pdf') }}" target="_blank" class="flex items-center justify-center gap-1.5 py-2.5 px-3 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition-all">
                            <i data-lucide="file-text" class="w-4 h-4"></i>
                            Ekspor PDF
                        </a>
                        <a href="{{ route('admin.reports.finance.excel') }}" class="flex items-center justify-center gap-1.5 py-2.5 px-3 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-bold shadow-md transition-all">
                            <i data-lucide="sheet" class="w-4 h-4"></i>
                            Ekspor Excel
                        </a>
                    </div>
                </div>

                <!-- Card 3: Laporan Mutu & Kepatuhan Standar -->
                <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-100 shadow-sm relative overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-blue-100 text-blue-700 flex items-center justify-center">
                                <i data-lucide="shield-check" class="w-6 h-6"></i>
                            </div>
                            <span class="text-xs font-bold text-blue-600 bg-blue-50 px-3 py-1 rounded-full border border-blue-100">
                                Standar Audit KAK
                            </span>
                        </div>

                        <h3 class="text-base font-bold text-corporate mb-2">Laporan Mutu Layanan &amp; Kepatuhan Regulasi</h3>
                        <p class="text-xs text-slate-500 leading-relaxed mb-4">
                            Laporan analisis pengendalian mutu proses perizinan (SOP Kemenkes, BPOM, Sertifikasi Halal BPJPH, CDOB), evaluasi revisi dokumen teknis, dan kepuasan mitra.
                        </p>

                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 mb-6 space-y-2 text-xs">
                            <div class="flex justify-between text-slate-600">
                                <span>Dokumen Teruji Valid:</span>
                                <strong class="text-blue-600 font-bold">{{ $stats['approvedDocs'] }} dari {{ $stats['totalDocs'] }} Berkas</strong>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Skor Kepuasan Klien:</span>
                                <strong class="text-amber-500 font-bold flex items-center gap-1">
                                    <i data-lucide="star" class="w-3.5 h-3.5 fill-current"></i> {{ $stats['avgRating'] }} / 5.0
                                </strong>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Pemenuhan SLA:</span>
                                <strong class="text-sky-600 font-bold">98.4% Tepat Waktu</strong>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-4 border-t border-slate-100">
                        <a href="{{ route('admin.reports.quality.pdf') }}" target="_blank" class="flex items-center justify-center gap-1.5 py-2.5 px-3 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition-all">
                            <i data-lucide="file-text" class="w-4 h-4"></i>
                            Ekspor PDF
                        </a>
                        <a href="{{ route('admin.reports.quality.excel') }}" class="flex items-center justify-center gap-1.5 py-2.5 px-3 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-bold shadow-md transition-all">
                            <i data-lucide="sheet" class="w-4 h-4"></i>
                            Ekspor Excel
                        </a>
                    </div>
                </div>

            </div>

            <!-- 2. Preview Table Transaksi Terkini -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-corporate text-base">Pratinjau Data Transaksi Mutasi Keuangan</h3>
                        <p class="text-xs text-slate-400">Data live dari sistem manajemen perizinan IzinYou</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/70 border-b border-slate-100 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-4 px-6">No. Pesanan</th>
                                <th class="py-4 px-6">Klien / Perusahaan</th>
                                <th class="py-4 px-6">Metode</th>
                                <th class="py-4 px-6">Total Nominal</th>
                                <th class="py-4 px-6">Status Projek</th>
                                <th class="py-4 px-6">Status Bayar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($transactions as $trx)
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-4 px-6 font-mono text-xs font-bold text-corporate">
                                        {{ $trx->order_number }}
                                        <p class="text-[11px] text-slate-400 font-sans font-normal">{{ date('d M Y, H:i', strtotime($trx->created_at)) }}</p>
                                    </td>
                                    <td class="py-4 px-6">
                                        <p class="font-bold text-corporate text-xs">{{ $trx->client_name }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $trx->company_name ?? '-' }}</p>
                                    </td>
                                    <td class="py-4 px-6 text-xs text-slate-600">
                                        {{ $trx->payment_method ?? 'Transfer Bank' }}
                                    </td>
                                    <td class="py-4 px-6 font-bold text-corporate text-xs">
                                        Rp {{ number_format($trx->total_cost, 0, ',', '.') }}
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold
                                            @if($trx->order_status === 'completed') bg-sky-50 text-sky-700 border border-sky-200
                                            @elseif($trx->order_status === 'processing') bg-blue-50 text-blue-700 border border-blue-200
                                            @else bg-amber-50 text-amber-700 border border-amber-200
                                            @endif">
                                            {{ ucfirst($trx->order_status) }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-6">
                                        @if($trx->payment_status === 'success')
                                            <span class="text-xs font-bold text-sky-600 flex items-center gap-1">
                                                <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Terverifikasi
                                            </span>
                                        @else
                                            <span class="text-xs font-medium text-amber-600 flex items-center gap-1">
                                                <i data-lucide="clock" class="w-3.5 h-3.5"></i> Menunggu Verifikasi
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-slate-400 text-sm">
                                        Belum ada data transaksi yang tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
