<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Layanan Perizinan & Sertifikasi - IzinYou Admin</title>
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
        <header class="h-16 lg:h-18 bg-white border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 shrink-0 sticky top-0 z-20">
            <div>
                <div class="flex items-center gap-2 text-[11px] text-slate-400 mb-0.5">
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-corporate">Dashboard</a>
                    <span>/</span>
                    <span class="text-sky-600 font-semibold">Master Layanan</span>
                </div>
                <h2 class="text-base sm:text-lg font-bold text-corporate">Master Layanan Perizinan</h2>
            </div>
            
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.services.create') }}" class="flex items-center gap-1.5 px-3.5 py-2 bg-sky-600 hover:bg-sky-500 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-md shadow-sky-600/20 transition-all">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    Tambah Layanan
                </a>
            </div>
        </header>

        <!-- Content -->
        <div class="flex-1 p-4 sm:p-6 space-y-4">

            {{-- Alert Success --}}
            @if(session('success'))
                <div class="flex items-center gap-2.5 bg-sky-50 border border-sky-200 text-sky-800 px-4 py-3 rounded-xl shadow-sm text-xs font-medium">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-sky-600 shrink-0"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            {{-- Alert Error --}}
            @if(session('error'))
                <div class="flex items-center gap-2.5 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl shadow-sm text-xs font-medium">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            <!-- Filter & Search Toolbar -->
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-col lg:flex-row items-center justify-between gap-3">
                <form action="{{ route('admin.services.index') }}" method="GET" class="w-full flex-1 flex flex-col sm:flex-row items-center gap-2.5">
                    
                    <!-- Search Input -->
                    <div class="relative flex-1 w-full sm:max-w-md">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 transform -translate-y-1/2"></i>
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ request('search') }}" 
                            placeholder="Cari nama layanan atau persyaratan..." 
                            class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-sky-500 focus:bg-white transition-all"
                        >
                    </div>

                    <!-- Category Filter Dropdown -->
                    <div class="w-full sm:w-52">
                        <select name="category_id" class="w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-sky-500 focus:bg-white transition-all">
                            <option value="">Semua Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filter Action -->
                    <div class="flex items-center gap-2 self-start sm:self-auto">
                        <button type="submit" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold rounded-lg transition-colors">
                            Terapkan
                        </button>
                        @if(request('search') || request('category_id'))
                            <a href="{{ route('admin.services.index') }}" class="px-2 py-1 text-xs font-semibold text-slate-500 hover:text-slate-800">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                <div class="text-xs text-slate-500 font-medium shrink-0">
                    Total: <strong class="text-corporate">{{ $services->total() }}</strong> Layanan
                </div>
            </div>

            <!-- Services Data Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                        <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th scope="col" class="py-2.5 px-4 w-12">No</th>
                                <th scope="col" class="py-2.5 px-4">Nama Layanan</th>
                                <th scope="col" class="py-2.5 px-4">Kategori</th>
                                <th scope="col" class="py-2.5 px-4">Estimasi Waktu</th>
                                <th scope="col" class="py-2.5 px-4">Estimasi Biaya</th>
                                <th scope="col" class="py-2.5 px-4">Dokumen Persyaratan</th>
                                <th scope="col" class="py-2.5 px-4 text-right w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($services as $index => $srv)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-2.5 px-4 font-semibold text-slate-400">
                                    {{ $services->firstItem() + $index }}
                                </td>
                                <td class="py-2.5 px-4 max-w-xs">
                                    <div class="font-bold text-corporate text-xs sm:text-sm leading-snug">{{ $srv->name }}</div>
                                    <div class="font-mono text-[10px] text-slate-400 mt-0.5 truncate">{{ $srv->slug }}</div>
                                </td>
                                <td class="py-2.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-100">
                                        <i data-lucide="tag" class="w-3 h-3"></i>
                                        {{ $srv->category ? $srv->category->name : 'Umum' }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-1 text-xs font-semibold text-slate-700">
                                        <i data-lucide="clock" class="w-3.5 h-3.5 text-sky-600"></i>
                                        {{ $srv->timeline_estimation ?: ($srv->estimation_time ?: '-') }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-4 whitespace-nowrap font-bold text-sky-700 text-xs sm:text-sm">
                                    {{ $srv->formatted_price }}
                                </td>
                                <td class="py-2.5 px-4 max-w-xs">
                                    <div class="text-xs text-slate-500 line-clamp-2" title="{{ $srv->requirements_info ?: $srv->requirements_summary }}">
                                        {{ $srv->requirements_info ?: ($srv->requirements_summary ?: 'Belum ada rincian dokumen.') }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-4 text-right space-x-1 whitespace-nowrap">
                                    <a href="{{ route('admin.services.edit', $srv->id) }}" class="inline-flex items-center p-1.5 rounded-lg text-slate-600 hover:text-sky-600 hover:bg-sky-50 transition-colors" title="Edit Layanan">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </a>
                                    
                                    <form action="{{ route('admin.services.destroy', $srv->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus layanan {{ $srv->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center p-1.5 rounded-lg text-slate-600 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus Layanan">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center">
                                        <i data-lucide="award" class="w-12 h-12 text-slate-300 mb-3"></i>
                                        <p class="font-medium text-slate-600">Belum ada layanan perizinan yang ditemukan.</p>
                                        <p class="text-xs text-slate-400 mt-1">Gunakan tombol "Tambah Layanan" untuk mendaftarkan layanan baru.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($services->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $services->links() }}
                </div>
                @endif
            </div>

        </div>
    </main>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
