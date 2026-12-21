<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Pendaftaran Klien - Officer IzinYou</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .text-corporate { color: #0f172a; }
        .bg-corporate { background-color: #0f172a; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col lg:flex-row overflow-x-hidden">

    @include('officer.partials.sidebar')

    <main class="flex-1 min-w-0 min-h-screen flex flex-col bg-slate-50/60">
        <header class="min-h-16 lg:h-18 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shrink-0 sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleOfficerSidebar()" class="lg:hidden p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div>
                    <h2 class="text-base sm:text-lg font-bold text-corporate">Validasi Pendaftaran Akun Klien</h2>
                    <p class="text-xs text-slate-500 hidden sm:block">Periksa, setujui, atau tolak pendaftaran akun pelanggan PRasta Solusi Indonesia.</p>
                </div>
            </div>
            <a href="{{ route('officer.dashboard') }}" class="px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                <span>Kembali</span>
            </a>
        </header>

        @include('officer.partials.alerts')

        <div class="flex-1 p-4 sm:p-6 space-y-6">
            {{-- Ringkasan Status --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pendaftar</p>
                    <p class="text-2xl font-extrabold text-corporate mt-1">{{ $statusCounts['all'] ?? 0 }}</p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-amber-200/80 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Pending</p>
                    <p class="text-2xl font-extrabold text-amber-700 mt-1">{{ $statusCounts['pending_verification'] ?? 0 }}</p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-emerald-200/80 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Approved</p>
                    <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $statusCounts['approved'] ?? 0 }}</p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-rose-200/80 shadow-sm">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-rose-600">Rejected</p>
                    <p class="text-2xl font-extrabold text-rose-700 mt-1">{{ $statusCounts['rejected'] ?? 0 }}</p>
                </div>
            </div>

            {{-- Filter & Pencarian --}}
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-sm space-y-4">
                <form method="GET" action="{{ route('officer.clients.verifications') }}" class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-1">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        <input type="text" name="q" value="{{ $search ?? '' }}"
                               placeholder="Cari nama perusahaan, nama PIC, email, atau nomor WhatsApp..."
                               class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:outline-none">
                    </div>
                    <select name="status" class="px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:outline-none">
                        <option value="all" {{ ($statusFilter ?? 'all') === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="pending_verification" {{ ($statusFilter ?? '') === 'pending_verification' ? 'selected' : '' }}>Pending Verification</option>
                        <option value="approved" {{ ($statusFilter ?? '') === 'approved' ? 'selected' : '' }}>Approved / Terverifikasi</option>
                        <option value="rejected" {{ ($statusFilter ?? '') === 'rejected' ? 'selected' : '' }}>Rejected / Ditolak</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-corporate hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition">
                        Filter Data
                    </button>
                    @if(($search ?? '') !== '' || ($statusFilter ?? 'all') !== 'all')
                        <a href="{{ route('officer.clients.verifications') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold text-center transition">
                            Reset
                        </a>
                    @endif
                </form>

                {{-- Tabel Pendaftar --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/70 border-b border-slate-100 text-xs font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-2.5 px-4">Nama PIC &amp; Perusahaan</th>
                                <th class="py-2.5 px-4">Email &amp; WhatsApp</th>
                                <th class="py-2.5 px-4">Tanggal Registrasi</th>
                                <th class="py-2.5 px-4">Status</th>
                                <th class="py-2.5 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse($clients as $c)
                                @php $status = $c->getNormalizedAccountStatus(); @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="py-3 px-4">
                                        <p class="font-bold text-corporate text-xs">{{ $c->name }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $c->company_name ?? '-' }}</p>
                                    </td>
                                    <td class="py-3 px-4 text-xs">
                                        <p class="font-semibold text-slate-700">{{ $c->email }}</p>
                                        <p class="font-mono text-[11px] text-slate-500">{{ $c->phone ?? '-' }}</p>
                                    </td>
                                    <td class="py-3 px-4 text-xs text-slate-500">
                                        {{ $c->created_at?->format('d M Y, H:i') }} WIB
                                    </td>
                                    <td class="py-3 px-4">
                                        @if($status === 'approved')
                                            <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Terverifikasi
                                            </span>
                                        @elseif($status === 'rejected')
                                            <span class="inline-flex items-center gap-1 bg-rose-50 text-rose-700 border border-rose-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> Ditolak
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 bg-amber-50 text-amber-700 border border-amber-200 px-2.5 py-0.5 rounded-full text-xs font-bold">
                                                <i data-lucide="clock" class="w-3.5 h-3.5"></i> Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                                        <button type="button"
                                                onclick="openDetailModal({{ json_encode([
                                                    'name' => $c->name,
                                                    'company' => $c->company_name ?? '-',
                                                    'email' => $c->email,
                                                    'phone' => $c->phone ?? '-',
                                                    'registered_at' => $c->created_at?->format('d M Y, H:i') . ' WIB',
                                                    'status' => $c->getAccountStatusLabel(),
                                                    'verified_at' => $c->verified_at ? $c->verified_at->format('d M Y, H:i') . ' WIB' : '-',
                                                    'verifier' => $c->verifier?->name ?? '-',
                                                    'rejection_reason' => $c->rejection_reason ?? '',
                                                ]) }})"
                                                class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold inline-flex items-center gap-1 transition">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            <span>Detail</span>
                                        </button>

                                        @if($status !== 'approved')
                                            <form action="{{ route('officer.clients.approve', $c->id) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold inline-flex items-center gap-1 shadow-sm transition">
                                                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                                    <span>Setujui Akun</span>
                                                </button>
                                            </form>
                                        @endif

                                        @if($status !== 'rejected')
                                            <button type="button"
                                                    onclick="openRejectModal('{{ route('officer.clients.reject', $c->id) }}', {{ json_encode($c->name) }})"
                                                    class="px-3 py-1.5 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold inline-flex items-center gap-1 shadow-sm transition">
                                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                <span>Tolak Pendaftaran</span>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-xs text-slate-400">Belum ada data pendaftar yang sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(method_exists($clients, 'links'))
                    <div class="pt-2">{{ $clients->links() }}</div>
                @endif
            </div>

            {{-- Riwayat Aktivitas Verifikasi --}}
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-bold text-corporate flex items-center gap-2">
                        <i data-lucide="history" class="w-4 h-4 text-blue-600"></i>
                        <span>Riwayat Aktivitas Verifikasi</span>
                    </h3>
                    <span class="text-[11px] text-slate-400">25 aktivitas terbaru</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50/70 border-b border-slate-100 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-2 px-3">Waktu</th>
                                <th class="py-2 px-3">Calon Pelanggan</th>
                                <th class="py-2 px-3">Aksi</th>
                                <th class="py-2 px-3">Petugas</th>
                                <th class="py-2 px-3">Keterangan / Alasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($verificationLogs ?? [] as $log)
                                <tr>
                                    <td class="py-2.5 px-3 text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y, H:i') }} WIB</td>
                                    <td class="py-2.5 px-3">
                                        <span class="font-bold text-slate-800">{{ $log->client?->name ?? '-' }}</span>
                                        <span class="block text-[11px] text-slate-400">{{ $log->client?->company_name ?? '-' }}</span>
                                    </td>
                                    <td class="py-2.5 px-3 font-semibold">{{ $log->actionLabel() }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ $log->actor?->name ?? 'Sistem / Pendaftar' }}</td>
                                    <td class="py-2.5 px-3 text-slate-600">{{ $log->reason ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-slate-400">Belum ada riwayat aktivitas verifikasi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    {{-- Modal Detail Pengguna --}}
    <div id="detailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-corporate">Detail Data Pendaftar</h3>
                <button type="button" onclick="closeDetailModal()" class="text-slate-400 hover:text-slate-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="space-y-2.5 text-xs" id="detailContent"></div>
            <div class="mt-5 text-right">
                <button type="button" onclick="closeDetailModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Tolak Pendaftaran --}}
    <div id="rejectModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-100">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-corporate">Tolak Pendaftaran Akun</h3>
                <button type="button" onclick="closeRejectModal()" class="text-slate-400 hover:text-slate-700 p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <p class="text-xs text-slate-500 mb-3">Calon pelanggan: <strong id="rejectClientName" class="text-slate-800"></strong></p>
            <form id="rejectForm" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="rejectionReason" class="block text-xs font-bold text-slate-700 mb-1">Alasan Penolakan <span class="text-rose-500">*</span></label>
                    <textarea id="rejectionReason" name="rejection_reason" rows="3" required minlength="5" maxlength="1000"
                              placeholder="Tuliskan alasan penolakan dengan jelas..."
                              class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-500 focus:outline-none"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeRejectModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white rounded-xl text-xs font-bold shadow-sm">
                        Konfirmasi Penolakan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (c) {
                return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
            });
        }

        function openDetailModal(data) {
            const rows = [
                ['Nama PIC', data.name],
                ['Perusahaan', data.company],
                ['Email Kantor', data.email],
                ['Nomor WhatsApp', data.phone],
                ['Tanggal Registrasi', data.registered_at],
                ['Status Verifikasi', data.status],
                ['Diverifikasi Oleh', data.verifier],
                ['Waktu Verifikasi', data.verified_at || '-'],
            ];
            if (data.rejection_reason) {
                rows.push(['Alasan Penolakan', data.rejection_reason]);
            }
            document.getElementById('detailContent').innerHTML = rows.map(([k, v]) => `
                <div class="flex justify-between gap-3 py-1.5 border-b border-slate-100 last:border-0">
                    <span class="text-slate-500 shrink-0">${escapeHtml(k)}</span>
                    <span class="font-semibold text-slate-800 text-right">${escapeHtml(v)}</span>
                </div>
            `).join('');
            const modal = document.getElementById('detailModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDetailModal() {
            const modal = document.getElementById('detailModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openRejectModal(actionUrl, name) {
            document.getElementById('rejectForm').action = actionUrl;
            document.getElementById('rejectClientName').textContent = name;
            document.getElementById('rejectionReason').value = '';
            const modal = document.getElementById('rejectModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeRejectModal() {
            const modal = document.getElementById('rejectModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</body>
</html>
