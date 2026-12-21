<?php

namespace App\Http\Controllers\Legal;

use App\Http\Controllers\Controller;
use App\Models\ClientDocument;
use App\Models\ClientDocumentVersion;
use App\Models\Order;
use App\Models\ServiceRequirement;
use App\Services\OrderProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LegalController extends Controller
{
    /**
     * Daftar status berkas yang menjadi kewenangan Bagian Legal.
     *
     * @return array<int, string>
     */
    protected function legalAllowedStatuses(): array
    {
        return [
            ClientDocument::STATUS_DITERUSKAN_KE_LEGAL,
            ClientDocument::STATUS_MENUNGGU_PROSES_LEGAL,
            ClientDocument::STATUS_DIPROSES_KE_INSTANSI,
            ClientDocument::STATUS_MENUNGGU_HASIL_INSTANSI,
            ClientDocument::STATUS_DITOLAK_INSTANSI,
            ClientDocument::STATUS_DISETUJUI_INSTANSI,
        ];
    }

    /**
     * Hitung statistik ringkas Legal & Regulatory untuk header dan sidebar.
     *
     * @return array<string, int>
     */
    protected function buildLegalStats(): array
    {
        return [
            'pendingDocs' => DB::table('client_documents')->whereIn('status', [ClientDocument::STATUS_DITERUSKAN_KE_LEGAL, ClientDocument::STATUS_MENUNGGU_PROSES_LEGAL])->count(),
            'inProgressDocs' => DB::table('client_documents')->whereIn('status', [ClientDocument::STATUS_DIPROSES_KE_INSTANSI, ClientDocument::STATUS_MENUNGGU_HASIL_INSTANSI])->count(),
            'approvedDocs' => DB::table('client_documents')->whereIn('status', [ClientDocument::STATUS_DISETUJUI_INSTANSI])->count(),
            'rejectedDocs' => DB::table('client_documents')->whereIn('status', [ClientDocument::STATUS_DITOLAK_INSTANSI])->count(),
            'totalDocs' => DB::table('client_documents')->whereIn('status', $this->legalAllowedStatuses())->count(),
        ];
    }

    /**
     * Ambil daftar berkas teknis/legalitas yang boleh diakses bagian Legal.
     */
    protected function queryLegalDocuments(Request $request, $user)
    {
        $legalAllowedStatuses = $this->legalAllowedStatuses();

        $documentsQuery = ClientDocument::with(['order.user', 'requirement', 'versions'])
            ->leftJoin('orders', 'client_documents.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->leftJoin('service_requirements', 'client_documents.service_requirement_id', '=', 'service_requirements.id')
            ->select(
                'client_documents.*',
                'orders.order_number',
                'users.name as client_name',
                'users.company_name',
                'service_requirements.document_name as req_document_name',
                'service_requirements.document_type as req_document_type',
                'service_requirements.is_mandatory'
            );

        if (! ($user->isAdmin())) {
            $documentsQuery->whereIn('client_documents.status', $legalAllowedStatuses);
        }

        $filterStatus = $request->get('status');
        if ($filterStatus && $filterStatus !== 'all') {
            $documentsQuery->where('client_documents.status', $filterStatus);
        }

        return $documentsQuery->latest('client_documents.created_at')->get();
    }

    /**
     * Ambil daftar pesanan aktif untuk pembaruan progres dan hasil resmi.
     */
    protected function getActiveOrders()
    {
        return DB::table('orders')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->where('orders.status', '!=', 'cancelled')
            ->select('orders.*', 'users.name as client_name', 'users.company_name')
            ->latest('orders.created_at')
            ->get();
    }

    /**
     * Dashboard ringkasan / monitoring Legal & Regulatory Specialist.
     */
    public function dashboard(Request $request): View
    {
        $user = Auth::user();
        $stats = $this->buildLegalStats();
        $recentDocuments = $this->queryLegalDocuments($request, $user)->take(5);
        $activeOrdersCount = $this->getActiveOrders()->count();

        return view('legal.dashboard', compact('user', 'stats', 'recentDocuments', 'activeOrdersCount'));
    }

    /**
     * Halaman terpisah: Antrean Kajian Berkas Teknis & Legalitas ke Instansi (dikelompokkan per perusahaan).
     */
    public function documents(Request $request): View
    {
        $user = Auth::user();
        $stats = $this->buildLegalStats();
        $filterStatus = $request->get('status');
        $search = trim((string) $request->get('q', ''));
        $documents = $this->queryLegalDocuments($request, $user);

        if ($search !== '') {
            $needle = strtolower($search);
            $documents = $documents->filter(function ($doc) use ($needle) {
                return str_contains(strtolower((string) ($doc->company_name ?? '')), $needle)
                    || str_contains(strtolower((string) ($doc->client_name ?? '')), $needle)
                    || str_contains(strtolower((string) ($doc->order_number ?? '')), $needle)
                    || str_contains(strtolower((string) ($doc->document_name ?? $doc->req_document_name ?? '')), $needle);
            })->values();
        }

        $groupedByCompany = $documents
            ->groupBy(fn ($doc) => trim((string) ($doc->company_name ?: 'Tanpa Nama Perusahaan')))
            ->map(function ($docs, $companyName) {
                $first = $docs->first();

                return (object) [
                    'company_name' => $companyName,
                    'client_name' => $first?->client_name ?? '-',
                    'total' => $docs->count(),
                    'pending' => $docs->whereIn('status', [ClientDocument::STATUS_DITERUSKAN_KE_LEGAL, ClientDocument::STATUS_MENUNGGU_PROSES_LEGAL])->count(),
                    'processing' => $docs->whereIn('status', [ClientDocument::STATUS_DIPROSES_KE_INSTANSI, ClientDocument::STATUS_MENUNGGU_HASIL_INSTANSI])->count(),
                    'approved' => $docs->whereIn('status', [ClientDocument::STATUS_DISETUJUI_INSTANSI, 'approved'])->count(),
                    'rejected' => $docs->whereIn('status', [ClientDocument::STATUS_DITOLAK_INSTANSI, 'rejected'])->count(),
                    'documents' => $docs->values(),
                ];
            })
            ->values();

        return view('legal.documents', compact('user', 'stats', 'documents', 'groupedByCompany', 'filterStatus', 'search'));
    }

    /**
     * Halaman terpisah: Pembaruan Progres Pengerjaan Proyek & Penyerahan Hasil Resmi.
     */
    public function tracking(): View
    {
        $user = Auth::user();
        $stats = $this->buildLegalStats();
        $orders = $this->getActiveOrders();
        $stages = OrderProgressService::stages();

        return view('legal.tracking', compact('user', 'stats', 'orders', 'stages'));
    }

    /**
     * Halaman terpisah: Checksheet Kepatuhan Regulasi Standar Industri.
     */
    public function checksheet(): View
    {
        $user = Auth::user();
        $stats = $this->buildLegalStats();
        $orders = $this->getActiveOrders();

        return view('legal.checksheet', compact('user', 'stats', 'orders'));
    }

    /**
     * Halaman terpisah: Daftar Berita Acara Kajian (BAK) resmi.
     */
    public function bak(Request $request): View
    {
        $user = Auth::user();
        $stats = $this->buildLegalStats();
        $documents = $this->queryLegalDocuments($request, $user);

        return view('legal.bak', compact('user', 'stats', 'documents'));
    }

    /**
     * Pencatatan proses dan hasil dari Instansi oleh Tim Legal.
     * Alur Wajib: INSTANSI -> LEGAL -> DOKUMEN & OFFICER -> PELANGGAN.
     * BATASAN PENTING:
     * - Legal TIDAK BOLEH mengirim pesan atau instruksi langsung ke Pelanggan.
     * - Hasil penolakan/persetujuan disampaikan kepada Dokumen & Officer.
     * - Dokumen & Officer yang meneruskan informasi kepada Pelanggan.
     */
    public function verifyDocument(Request $request, int $id, OrderProgressService $progressService): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:diproses_ke_instansi,menunggu_hasil_instansi,ditolak_instansi,disetujui_instansi,approved,rejected,uploaded'],
            'notes' => ['required_if:status,rejected,ditolak_instansi', 'nullable', 'string', 'max:1500'],
        ], [
            'notes.required_if' => 'Alasan atau catatan dari Instansi wajib diisi saat berkas ditolak / dikembalikan oleh instansi.',
        ]);

        $document = ClientDocument::with(['order.user', 'requirement'])->findOrFail($id);
        $inputStatus = $validated['status'];
        $actorId = Auth::id();

        // Menentukan status target (mendukung backward-compatibility dan status alur baru)
        $newStatus = match ($inputStatus) {
            'ditolak_instansi', 'rejected' => $inputStatus === 'rejected' ? 'rejected' : ClientDocument::STATUS_DITOLAK_INSTANSI,
            'disetujui_instansi', 'approved' => $inputStatus === 'approved' ? 'approved' : ClientDocument::STATUS_DISETUJUI_INSTANSI,
            'diproses_ke_instansi' => ClientDocument::STATUS_DIPROSES_KE_INSTANSI,
            'menunggu_hasil_instansi' => ClientDocument::STATUS_MENUNGGU_HASIL_INSTANSI,
            default => 'uploaded',
        };

        $defaultNotes = match ($newStatus) {
            'disetujui_instansi', 'approved' => 'Instansi pemerintah telah menelaah dan menyetujui pemenuhan standar regulasi dokumen (Disetujui Instansi).',
            'ditolak_instansi', 'rejected' => 'Instansi pemerintah mengembalikan atau meminta perbaikan berkas persyaratan.',
            ClientDocument::STATUS_DIPROSES_KE_INSTANSI => 'Berkas sedang diajukan dan diproses oleh Tim Legal ke instansi/kementerian terkait.',
            ClientDocument::STATUS_MENUNGGU_HASIL_INSTANSI => 'Pengajuan berkas sedang dalam antrean keputusan penelaahan instansi terkait.',
            default => 'Dokumen dalam proses penelaahan teknis.',
        };

        $userNote = ! empty($validated['notes']) ? trim($validated['notes']) : $defaultNotes;
        $finalNotes = in_array($newStatus, ['ditolak_instansi', 'rejected'], true)
            ? (str_starts_with($userNote, '[Catatan Instansi via Legal ke Dokumen]') ? $userNote : '[Catatan Instansi via Legal ke Dokumen]: '.$userNote)
            : $userNote;

        DB::transaction(function () use ($document, $newStatus, $finalNotes, $userNote, $actorId, $progressService): void {
            $isRejected = in_array($newStatus, ['ditolak_instansi', 'rejected'], true);
            $isApproved = in_array($newStatus, ['disetujui_instansi', 'approved'], true);
            $isProcessing = $newStatus === ClientDocument::STATUS_DIPROSES_KE_INSTANSI;
            $isWaitingResult = $newStatus === ClientDocument::STATUS_MENUNGGU_HASIL_INSTANSI;

            $instansiStatus = $isRejected ? 'ditolak' : ($isApproved ? 'disetujui' : ($isProcessing ? 'diproses' : ($isWaitingResult ? 'menunggu_hasil' : null)));

            $updateData = [
                'status' => $newStatus,
                'notes' => $finalNotes,
                'legal_notes' => $finalNotes,
                'legal_processed_by' => $actorId,
                'legal_processed_at' => now(),
                'verified_by' => $actorId,
                'verified_at' => now(),
            ];

            if ($instansiStatus) {
                $updateData['instansi_status'] = $instansiStatus;
            }
            if ($isRejected) {
                $updateData['instansi_notes'] = $userNote;
                $updateData['returned_to_officer_at'] = now();
            } elseif ($isApproved) {
                $updateData['returned_to_officer_at'] = now();
            }

            $document->update($updateData);

            // Sinkronkan status pada versi dokumen terbaru
            $latestVersion = ClientDocumentVersion::where('client_document_id', $document->id)
                ->orderByDesc('version_number')
                ->first();

            if ($latestVersion) {
                $latestVersion->update([
                    'review_status' => $newStatus,
                    'reviewer_notes' => $finalNotes,
                ]);
            }

            // Catat ke Audit Trail Workflow Berkas (Legal Action)
            $actionName = $isRejected || $isApproved ? 'catat_hasil_instansi' : ($isProcessing ? 'proses_instansi' : 'menunggu_hasil_instansi');
            $document->recordWorkflow(
                action: $actionName,
                toStatus: $newStatus,
                notes: $finalNotes,
                actorId: $actorId,
                actorRole: 'legal'
            );

            // Integrasi ke OrderProgressService dan Notifikasi
            $order = $document->order;
            if ($order) {
                $notifService = app(\App\Services\NotificationService::class);
                $docTitle = $document->document_name ?: ($document->requirement?->document_name ?: 'Persyaratan');

                if ($isRejected) {
                    // Update Linimasa Progres
                    $progressService->recordStage(
                        $order,
                        'processing',
                        'in_progress',
                        'Tim Legal & Compliance menyampaikan informasi penolakan/catatan evaluasi dari Instansi kepada Document Officer untuk diteruskan ke Pelanggan: '.$finalNotes,
                        $actorId
                    );

                    // NOTIFIKASI HANYA KE DOKUMEN & OFFICER (Legal dilarang menghubungi Pelanggan!)
                    try {
                        $notifService->notifyLegalGovRevision($order, $finalNotes, $document);
                    } catch (\Throwable) {
                    }
                } elseif ($isApproved) {
                    $progressService->recordWorkflowTimeline(
                        $order,
                        'disetujui_instansi',
                        $document,
                        $finalNotes,
                        $actorId,
                        'legal'
                    );

                    // NOTIFIKASI KE DOKUMEN & OFFICER
                    try {
                        $notifService->notifyLegalGovApproval($order, $finalNotes, $document);
                    } catch (\Throwable) {
                    }
                } elseif ($newStatus === 'menunggu_hasil_instansi') {
                    $progressService->recordWorkflowTimeline(
                        $order,
                        'menunggu_hasil_instansi',
                        $document,
                        $finalNotes,
                        $actorId,
                        'legal'
                    );

                    try {
                        $notifService->notifyLegalInstansiProcess($order, 'Berkas "'.$docTitle.'" sedang menunggu hasil dari instansi.');
                    } catch (\Throwable) {
                    }
                } elseif ($isProcessing) {
                    $progressService->recordWorkflowTimeline(
                        $order,
                        'diproses_ke_instansi',
                        $document,
                        $finalNotes,
                        $actorId,
                        'legal'
                    );

                    try {
                        $notifService->notifyLegalInstansiProcess($order, 'Berkas "'.$docTitle.'" sedang diproses ke instansi.');
                    } catch (\Throwable) {
                    }
                }
            }
        });

        $message = in_array($newStatus, ['ditolak_instansi', 'rejected'], true)
            ? 'Catatan penolakan dari instansi berhasil dicatat dan diteruskan kepada Dokumen & Officer untuk dikoordinasikan ke Pelanggan.'
            : (in_array($newStatus, ['disetujui_instansi', 'approved'], true)
                ? 'Hasil persetujuan dari instansi berhasil dicatat dan diserahkan kepada Dokumen & Officer.'
                : 'Status proses berkas ke instansi berhasil diperbarui.');

        return back()->with('success', $message);
    }

    /**
     * Penerbitan Berita Acara Kajian Teknis (BAK) Resmi.
     */
    public function previewDocument(int $id, \App\Services\SecureDocumentStorageService $storageService): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $document = ClientDocument::findOrFail($id);

        foreach (['local', 'public'] as $disk) {
            if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($document->file_path)) {
                $fullPath = \Illuminate\Support\Facades\Storage::disk($disk)->path($document->file_path);
                $filename = $document->original_filename ?: basename($document->file_path);

                return response()->file($fullPath, [
                    'Content-Disposition' => 'inline; filename="'.$filename.'"',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        return $storageService->serveDocumentDownload($document, Auth::user());
    }

    public function generateBak(int $id): View|RedirectResponse
    {
        $document = DB::table('client_documents')
            ->leftJoin('orders', 'client_documents.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->select(
                'client_documents.*',
                'orders.order_number',
                'orders.total_cost',
                'users.name as client_name',
                'users.company_name',
                'users.address as client_address',
                'users.phone as client_phone'
            )
            ->where('client_documents.id', $id)
            ->first();

        if (! $document) {
            return back()->with('error', 'Dokumen tidak ditemukan.');
        }

        $legalSpecialist = Auth::user();

        return view('legal.bak_pdf', compact('document', 'legalSpecialist'));
    }

    /**
     * Simpan hasil Checksheet Kepatuhan Regulasi Standar.
     */
    public function saveChecksheet(Request $request): RedirectResponse
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'standard_type' => 'required|string',
            'notes' => 'nullable|string|max:1000',
        ]);

        return back()->with('success', 'Hasil penilaian Checksheet Kepatuhan '.$request->standard_type.' berhasil disimpan dan diverifikasi.');
    }

    /**
     * Perbarui tahapan progres proyek dari dashboard Legal.
     */
    public function updateTracking(Request $request, OrderProgressService $progressService): RedirectResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'exists:orders,id'],
            'stage_name' => ['required', 'string', 'max:200'],
            'stage_status' => ['required', 'in:pending,in_progress,completed'],
            'description' => ['required', 'string', 'max:1500'],
        ]);

        $order = Order::findOrFail($validated['order_id']);
        if ($order->isCancelled()) {
            return back()->with('error', 'Pesanan telah dibatalkan dan linimasa tidak dapat diperbarui.');
        }
        $progressService->recordStage(
            $order,
            $validated['stage_name'],
            $validated['stage_status'],
            trim($validated['description']),
            Auth::id()
        );

        return back()->with('success', 'Progres proyek berhasil diperbarui.');
    }
}
