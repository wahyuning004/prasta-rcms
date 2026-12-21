<div class="p-4 sm:p-5 rounded-2xl border {{ $doc && $doc->status === 'rejected' ? 'border-rose-300 bg-rose-50/30' : ($doc && $doc->status === 'approved' ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200 bg-slate-50/60') }}">
    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
        <div class="space-y-1.5 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-bold text-corporate text-sm">{{ $req->document_name }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                    {{ $req->document_type ?? 'Persyaratan Teknis' }}
                </span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $req->is_mandatory ? 'bg-rose-100 text-rose-700' : 'bg-slate-200 text-slate-600' }}">
                    {{ $req->is_mandatory ? 'Wajib' : 'Opsional' }}
                </span>
            </div>
            @if($req->description)
                <p class="text-xs text-slate-500">{{ $req->description }}</p>
            @endif

            @if($doc)
                @php $custMeta = $doc->customerStatusMeta(); @endphp
                <div class="pt-2 flex flex-wrap items-center gap-3 text-xs">
                    <span class="px-2.5 py-1 rounded-full font-bold text-[11px] border {{ $custMeta['badge'] }}">
                        {{ $custMeta['label'] }}
                    </span>
                    <span class="font-mono font-bold text-sky-700">Versi v{{ $doc->version }}</span>
                    <span class="text-slate-600 font-medium">{{ $doc->original_filename ?: basename($doc->file_path) }} ({{ $doc->file_size ?: '-' }})</span>
                    <span class="text-slate-400">Diunggah: {{ $doc->updated_at->format('d M Y, H:i') }}</span>
                    <a href="{{ route('documents.current.download', ['document' => $doc->id, 'mode' => 'inline']) }}" target="_blank" rel="noopener noreferrer" class="text-sky-600 font-bold hover:underline flex items-center gap-1">
                        <i data-lucide="eye" class="w-3.5 h-3.5"></i> Lihat Dokumen
                    </a>
                </div>

                @if($doc->notes || $doc->revision_note)
                    <div class="mt-2 p-3 rounded-xl text-xs {{ in_array($doc->status, ['rejected', 'perlu_revisi']) ? 'bg-rose-100/70 text-rose-900 border border-rose-200' : 'bg-white text-slate-700 border border-slate-200' }}">
                        <strong>Catatan dari {{ $custMeta['note_from'] }}:</strong>
                        {{ $custMeta['note'] }}
                    </div>
                @endif
            @else
                <p class="text-xs text-amber-700 font-semibold pt-1">Belum ada dokumen yang diunggah.</p>
            @endif
        </div>

        @if(! $order->isCancelled() && $order->isPaymentVerified())
            <!-- Form Upload / Upload Versi Baru -->
            <form action="{{ route('klien.projects.documents.upload', $order->id) }}" method="POST" enctype="multipart/form-data" class="w-full lg:w-80 bg-white p-3.5 rounded-xl border border-slate-200 space-y-2.5 shrink-0">
                @csrf
                <input type="hidden" name="service_requirement_id" value="{{ $req->id }}">
                <input type="hidden" name="redirect_to" value="{{ route('klien.projects.show', $order->id) }}#dokumen">

                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">
                        {{ $doc ? 'Unggah Versi Terbaru (v' . ($doc->version + 1) . ')' : 'Pilih Berkas Dokumen' }}
                    </label>
                    <input type="file" name="document_file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                           class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-sky-50 file:text-sky-700">
                </div>

                <div>
                    <input type="text" name="revision_note"
                           {{ $doc && in_array($doc->status, ['rejected', 'perlu_revisi']) ? 'required' : '' }}
                           placeholder="{{ $doc ? 'Keterangan revisi (wajib jika diminta revisi)' : 'Keterangan dokumen (opsional)' }}"
                           class="w-full px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-sky-500">
                </div>

                <button type="submit" class="w-full py-2 px-3 bg-corporate hover:bg-slate-800 text-white rounded-lg text-xs font-bold flex items-center justify-center gap-1.5 transition">
                    <i data-lucide="upload-cloud" class="w-3.5 h-3.5 text-sky-400"></i>
                    <span>{{ $doc ? 'Unggah Versi Baru' : 'Unggah Dokumen' }}</span>
                </button>
            </form>
        @else
            <div class="w-full lg:w-80 bg-slate-50 p-4 rounded-xl border border-dashed border-slate-200 text-center shrink-0">
                <span class="text-xs text-slate-400 italic">
                    {{ $order->isCancelled() ? 'Unggah berkas dinonaktifkan (Pesanan Dibatalkan)' : 'Unggah berkas terkunci (Menunggu Validasi Pembayaran)' }}
                </span>
            </div>
        @endif
    </div>

    <!-- Riwayat Revisi Dokumen (File Versioning) -->
    @if($doc && $doc->versions->isNotEmpty())
        <div class="mt-4 pt-3 border-t border-slate-200/80">
            <button type="button" onclick="document.getElementById('versions-{{ $doc->id }}').classList.toggle('hidden')"
                    class="text-xs font-bold text-sky-700 hover:text-sky-800 flex items-center gap-1.5">
                <i data-lucide="history" class="w-3.5 h-3.5"></i>
                <span>Riwayat Revisi Dokumen ({{ $doc->versions->count() }} Versi Tersimpan)</span>
            </button>

            <div id="versions-{{ $doc->id }}" class="mt-2.5 space-y-2">
                @foreach($doc->versions as $ver)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-white px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono font-bold px-2 py-0.5 rounded bg-slate-900 text-white text-[10px]">v{{ $ver->version_number }}</span>
                                <span class="font-semibold text-corporate">{{ $ver->original_filename }}</span>
                                <span class="text-slate-400">({{ $ver->file_size ?: '-' }})</span>
                                @if($ver->version_number === $doc->version)
                                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Versi Terbaru</span>
                                @else
                                    <span class="text-[10px] font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">Versi Sebelumnya</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-slate-500">
                                Diunggah: {{ $ver->created_at->format('d M Y, H:i') }} &bull; Keterangan: {{ $ver->revision_notes ?: '-' }}
                            </p>
                            @if($ver->reviewer_notes)
                                <p class="text-[11px] text-rose-700">Catatan Petugas: {{ $ver->reviewer_notes }}</p>
                            @endif
                        </div>
                        <a href="{{ route('documents.version.download', ['version' => $ver->id, 'mode' => 'inline']) }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold rounded-lg text-[11px] flex items-center gap-1 shrink-0 self-start sm:self-center">
                            <i data-lucide="eye" class="w-3.5 h-3.5"></i> Lihat v{{ $ver->version_number }}
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
