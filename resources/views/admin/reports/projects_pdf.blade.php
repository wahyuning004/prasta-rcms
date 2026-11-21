<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi Proyek &amp; Transaksi - IZINYOU</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 20px;
            line-height: 1.4;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
            text-transform: uppercase;
        }
        .subtitle {
            font-size: 11px;
            color: #64748b;
            margin: 2px 0 0 0;
        }
        .meta-box {
            margin-bottom: 20px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px 16px;
            border-radius: 6px;
        }
        .meta-table {
            width: 100%;
        }
        .meta-table td {
            font-size: 11px;
            padding: 3px 0;
        }
        .kpi-grid {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        .kpi-cell {
            display: table-cell;
            width: 25%;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 10px;
            border-radius: 4px;
            text-align: center;
        }
        .kpi-val {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 4px;
        }
        .kpi-lbl {
            font-size: 9px;
            text-transform: uppercase;
            font-weight: bold;
            color: #64748b;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .data-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 6px;
            border: 1px solid #0f172a;
            text-align: left;
        }
        .data-table td {
            padding: 7px 6px;
            border: 1px solid #cbd5e1;
            font-size: 10px;
        }
        .data-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
        }
        .badge-success { background: #dcfce7; color: #15803d; }
        .badge-warning { background: #fef3c7; color: #b45309; }
        .badge-info { background: #e0f2fe; color: #0369a1; }
        .badge-danger { background: #ffe4e6; color: #be123c; }
        .print-btn-bar {
            margin-bottom: 20px;
            padding: 10px;
            background: #e2e8f0;
            border-radius: 6px;
            text-align: right;
        }
        .btn-print {
            background: #0284c7;
            color: #fff;
            border: none;
            padding: 8px 16px;
            font-weight: bold;
            font-size: 12px;
            border-radius: 4px;
            cursor: pointer;
        }
        @media print {
            .print-btn-bar { display: none; }
            body { margin: 0; }
        }
    </style>
</head>
<body>

    <div class="print-btn-bar">
        <button class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <!-- Kop Dokumen Resmi Perusahaan -->
    <table class="header-table">
        <tr>
            <td style="width: 70px; vertical-align: middle;">
                <img src="{{ asset('images/logo-symbol-transparent.png') }}" alt="Logo" style="width: 55px; height: auto;">
            </td>
            <td style="vertical-align: middle;">
                <h1 class="title">CV PRASTA SOLUSI INDONESIA</h1>
                <p class="subtitle">Platform Perizinan &amp; Sertifikasi Terpadu (IZINYOU.COM)</p>
                <p class="subtitle">Gedung Wisma Perizinan Lt. 3, Jakarta Selatan &bull; Email: info@izinyou.com &bull; Telp: (021) 7890-1234</p>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <span style="font-size: 10px; font-weight: bold; color: #64748b; text-transform: uppercase;">Laporan Eksekutif Direktur</span><br>
                <span style="font-size: 11px; font-weight: bold; color: #0284c7;">PENGENDALIAN OPERASIONAL &amp; PROYEK</span>
            </td>
        </tr>
    </table>

    <div class="meta-box">
        <table class="meta-table">
            <tr>
                <td style="width: 18%;"><strong>Jenis Laporan:</strong></td>
                <td style="width: 32%;">Rekapitulasi Pengajuan, Proyek &amp; Transaksi</td>
                <td style="width: 18%;"><strong>Tanggal Dicetak:</strong></td>
                <td style="width: 32%;">{{ date('d F Y, H:i:s') }} WIB</td>
            </tr>
            <tr>
                <td><strong>Otoritas Akses:</strong></td>
                <td>Direktur Utama / Administrator Utama</td>
                <td><strong>Total Pengajuan:</strong></td>
                <td><strong>{{ $stats['totalOrders'] }} Pesanan Terdaftar</strong></td>
            </tr>
        </table>
    </div>

    <!-- Ringkasan KPI -->
    <div class="kpi-grid">
        <div class="kpi-cell" style="border-right: none;">
            <div class="kpi-lbl">Total Nilai Proyek</div>
            <div class="kpi-val" style="color: #0284c7;">Rp {{ number_format($stats['totalRevenue'], 0, ',', '.') }}</div>
        </div>
        <div class="kpi-cell" style="border-right: none;">
            <div class="kpi-lbl">Proyek Selesai</div>
            <div class="kpi-val" style="color: #15803d;">{{ $stats['completedOrders'] }} Proyek</div>
        </div>
        <div class="kpi-cell" style="border-right: none;">
            <div class="kpi-lbl">Sedang Diproses</div>
            <div class="kpi-val" style="color: #b45309;">{{ $stats['processingOrders'] }} Proyek</div>
        </div>
        <div class="kpi-cell">
            <div class="kpi-lbl">Menunggu Pembayaran</div>
            <div class="kpi-val" style="color: #64748b;">{{ $stats['pendingOrders'] }} Proyek</div>
        </div>
    </div>

    <!-- Tabel Data Proyek -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">No.</th>
                <th style="width: 13%;">No. Pesanan</th>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 18%;">Klien &amp; Perusahaan</th>
                <th style="width: 17%;">Layanan Perizinan</th>
                <th style="width: 13%;">Tahap Progres</th>
                <th style="width: 13%;" class="text-right">Nilai Proyek (IDR)</th>
                <th style="width: 12%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @php $grandTotal = 0; @endphp
            @forelse($orders as $index => $order)
                @php $grandTotal += (float) $order->total_cost; @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td><strong>{{ $order->order_number }}</strong></td>
                    <td>{{ date('d/m/Y H:i', strtotime($order->created_at)) }}</td>
                    <td>
                        <strong>{{ $order->client_name }}</strong>
                        @if(!empty($order->company_name))
                            <br><span style="color: #64748b; font-size: 9px;">{{ $order->company_name }}</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $order->service_name ?: 'Layanan Perizinan' }}</strong>
                        <br><span style="color: #64748b; font-size: 9px;">{{ $order->category_name ?: 'Umum' }}</span>
                    </td>
                    <td>
                        {{ $order->current_stage ?: 'Tahap Awal' }}
                        <br><span style="color: #0284c7; font-weight: bold; font-size: 9px;">{{ $order->progress_percentage ?: 0 }}% Selesai</span>
                    </td>
                    <td class="text-right" style="font-weight: bold;">
                        Rp {{ number_format($order->total_cost, 0, ',', '.') }}
                    </td>
                    <td class="text-center">
                        @if($order->status === 'completed')
                            <span class="badge badge-success">Selesai</span>
                        @elseif($order->status === 'processing' || $order->status === 'verified')
                            <span class="badge badge-info">Dalam Proses</span>
                        @elseif($order->status === 'cancelled')
                            <span class="badge badge-danger">Dibatalkan</span>
                        @else
                            <span class="badge badge-warning">Menunggu</span>
                        @endif
                        @if($order->payment_status === 'success')
                            <br><span style="font-size: 8.5px; color: #15803d; font-weight: bold;">(Lunas)</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px; color: #94a3b8;">
                        Tidak ada data proyek atau pengajuan yang tersedia.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background-color: #f1f5f9; font-weight: bold;">
                <td colspan="6" class="text-right" style="padding: 8px;">TOTAL AKUMULASI NILAI PROYEK:</td>
                <td class="text-right" style="padding: 8px; color: #0284c7; font-size: 11px;">
                    Rp {{ number_format($grandTotal, 0, ',', '.') }}
                </td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <!-- Tanda Tangan Pengesahan -->
    <table style="width: 100%; margin-top: 40px; page-break-inside: avoid;">
        <tr>
            <td style="width: 50%; text-align: left; vertical-align: top;">
                <p style="margin: 0; color: #64748b; font-size: 10px;">Catatan Validasi Sistem:</p>
                <p style="margin: 3px 0 0 0; font-size: 9.5px; color: #94a3b8; line-height: 1.4;">
                    Data ini diekspor langsung secara terkomputerisasi dari database operasional IZINYOU.<br>
                    Perubahan data proyek, tahapan pengerjaan, dan transaksi keuangan diaudit secara real-time.
                </p>
            </td>
            <td style="width: 50%; text-align: right; vertical-align: top;">
                <p style="margin: 0; font-size: 10px;">Jakarta Selatan, {{ date('d F Y') }}</p>
                <p style="margin: 2px 0 0 0; font-weight: bold;">CV PRASTA SOLUSI INDONESIA</p>
                <div style="height: 55px;"></div>
                <p style="margin: 0; font-weight: bold; text-decoration: underline;">DIREKTUR UTAMA</p>
                <p style="margin: 2px 0 0 0; font-size: 9px; color: #64748b;">Administrator Eksekutif RCMS</p>
            </td>
        </tr>
    </table>

</body>
</html>
