<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Kategori Layanan - IzinYou Admin</title>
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
                    <span class="text-sky-600 font-semibold">Kategori Layanan</span>
                </div>
                <h2 class="text-base sm:text-lg font-bold text-corporate">Master Kategori Layanan</h2>
            </div>
            
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.categories.create') }}" class="flex items-center gap-1.5 px-3.5 py-2 bg-sky-600 hover:bg-sky-500 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-md shadow-sky-600/20 transition-all">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    Tambah Kategori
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
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-col md:flex-row items-center justify-between gap-3">
                <form action="{{ route('admin.categories.index') }}" method="GET" class="w-full md:w-auto flex-1 flex items-center gap-2.5">
                    <div class="relative flex-1 max-w-md">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 transform -translate-y-1/2"></i>
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ request('search') }}" 
                            placeholder="Cari nama kategori atau deskripsi..." 
                            class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-sky-500 focus:bg-white transition-all"
                        >
                    </div>
                    <button type="submit" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold rounded-lg transition-colors">
                        Filter
                    </button>
                    @if(request('search'))
                        <a href="{{ route('admin.categories.index') }}" class="px-2 py-1 text-xs font-semibold text-slate-500 hover:text-slate-800">
                            Reset
                        </a>
                    @endif
                </form>

                <div class="text-xs text-slate-500 font-medium">
                    Total: <strong class="text-corporate">{{ $categories->total() }}</strong> Kategori
                </div>
            </div>

            <!-- Categories Data Table -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                        <thead class="bg-slate-50 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th scope="col" class="py-2.5 px-4 w-12">No</th>
                                <th scope="col" class="py-2.5 px-4">Nama Kategori</th>
                                <th scope="col" class="py-2.5 px-4">Slug URL</th>
                                <th scope="col" class="py-2.5 px-4">Deskripsi</th>
                                <th scope="col" class="py-2.5 px-4 text-center">Layanan</th>
                                <th scope="col" class="py-2.5 px-4 text-right w-28">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($categories as $index => $cat)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-2.5 px-4 font-semibold text-slate-400">
                                    {{ $categories->firstItem() + $index }}
                                </td>
                                <td class="py-2.5 px-4">
                                    <div class="font-bold text-corporate text-xs sm:text-sm">{{ $cat->name }}</div>
                                </td>
                                <td class="py-2.5 px-4 font-mono text-[11px] text-slate-500">
                                    <span class="bg-slate-100 px-2 py-0.5 rounded">{{ $cat->slug }}</span>
                                </td>
                                <td class="py-2.5 px-4 text-xs text-slate-500 max-w-xs truncate">
                                    {{ $cat->description ?: '-' }}
                                </td>
                                <td class="py-2.5 px-4 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-100">
                                        <i data-lucide="layers" class="w-3 h-3"></i>
                                        {{ $cat->services_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-4 text-right space-x-1 whitespace-nowrap">
                                    <a href="{{ route('admin.categories.edit', $cat->id) }}" class="inline-flex items-center p-1.5 rounded-lg text-slate-600 hover:text-sky-600 hover:bg-sky-50 transition-colors" title="Edit Kategori">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </a>
                                    
                                    <form action="{{ route('admin.categories.destroy', $cat->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori {{ $cat->name }}? Seluruh layanan dalam kategori ini juga akan terhapus.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center p-1.5 rounded-lg text-slate-600 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus Kategori">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center">
                                        <i data-lucide="tags" class="w-12 h-12 text-slate-300 mb-3"></i>
                                        <p class="font-medium text-slate-600">Belum ada kategori layanan.</p>
                                        <p class="text-xs text-slate-400 mt-1">Silakan klik tombol "Tambah Kategori" untuk membuat kategori perizinan baru.</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($categories->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $categories->links() }}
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
