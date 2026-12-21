<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Concerns\ManagesUserProfile;
use App\Http\Controllers\Controller;
use App\Models\ClientDocument;
use App\Models\ClientDocumentVersion;
use App\Models\ClientVerificationLog;
use App\Models\Order;
use App\Models\PasswordResetRequest;
use App\Models\ServiceRequirement;
use App\Models\User;
use App\Services\DocumentAuthenticityService;
use App\Services\OrderProgressService;
use App\Services\ProjectReportExcelService;
use App\Services\ProjectReportPdfService;
use App\Services\SecureDocumentStorageService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OfficerController extends Controller
{
    use ManagesUserProfile;

    /**
     * Dasbor Operasional Utama Document & Licensing Officer.
     * Fokus pada:
     * 1. Pemantauan antrean pemeriksaan kelengkapan dokumen persyaratan izin & sertifikasi.
     * 2. Pemantauan tenggat waktu pengerjaan proyek (SLA deadlines & target timelines).
     */
    public function dashboard(Request $request): View
    {
        $user = Auth::user();
        $stats = $this->buildOfficerStats();

        // 1. Antrean Pemeriksaan Kelengkapan Dokumen (Prioritas: uploaded / baru, disaring berdasarkan request)
        $docFilterStatus = $request->get('doc_status', 'all');
        $docSearch = trim((string) $request->get('doc_q', ''));

        $documentsQuery = ClientDocument::with(['order.user', 'order.service', 'requirement', 'versions'])
            ->leftJoin('orders', 'client_documents.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->leftJoin('service_requirements', 'client_documents.service_requirement_id', '=', 'service_requirements.id')
            ->select(
                'client_documents.*',
                'orders.order_number',
                'orders.status as order_status',
                'orders.current_stage as order_stage',
                'users.name as client_name',
                'users.company_name',
                'users.phone as client_phone',
                'service_requirements.document_name as req_document_name',
                'service_requirements.document_type as req_document_type',
                'service_requirements.is_mandatory'
            );

        if ($docFilterStatus && $docFilterStatus !== 'all') {
            $documentsQuery->where('client_documents.status', $docFilterStatus);
        }

        if ($docSearch !== '') {
            $documentsQuery->where(function (Builder $q) use ($docSearch): void {
                $q->where('orders.order_number', 'like', "%{$docSearch}%")
                    ->orWhere('users.name', 'like', "%{$docSearch}%")
                    ->orWhere('users.company_name', 'like', "%{$docSearch}%")
                    ->orWhere('client_documents.document_name', 'like', "%{$docSearch}%")
                    ->orWhere('service_requirements.document_name', 'like', "%{$docSearch}%");
            });
        }

        $documents = $documentsQuery->latest('client_documents.updated_at')->take(15)->get();

        // Audit keaslian berkas & integritas tanda tangan digital/stempel untuk setiap dokumen
        $authenticityService = app(DocumentAuthenticityService::class);
        $documents->transform(function ($doc) use ($authenticityService) {
            $doc->authenticity = $authenticityService->analyze($doc);

            return $doc;
        });

        // 2. Pemantauan Tenggat Waktu Pengerjaan Proyek (Active projects with SLA calculations)
        $projectFilterDeadline = $request->get('deadline_status', 'all');
        $projectSearch = trim((string) $request->get('project_q', ''));

        $allOrders = Order::with(['user', 'service', 'items.service', 'documents.requirement', 'trackings', 'latestPayment', 'serviceResult'])
            ->latest('created_at')
            ->get();

        $monitoredProjects = $this->transformProjectsWithDeadline($allOrders);

        // Filter berdasarkan batas waktu (SLA deadline)
        if ($projectFilterDeadline && $projectFilterDeadline !== 'all') {
            $monitoredProjects = $monitoredProjects->filter(function ($proj) use ($projectFilterDeadline) {
                return $proj->deadline_code === $projectFilterDeadline;
            });
        }

        // Filter pencarian teks projek
        if ($projectSearch !== '') {
            $keyword = strtolower($projectSearch);
            $monitoredProjects = $monitoredProjects->filter(function ($proj) use ($keyword) {
                return str_contains(strtolower($proj->order_number ?? ''), $keyword)
                    || str_contains(strtolower($proj->user?->name ?? ''), $keyword)
                    || str_contains(strtolower($proj->user?->company_name ?? ''), $keyword)
                    || str_contains(strtolower($proj->service_name ?? ''), $keyword);
            });
        }

        $stages = OrderProgressService::stages();

        // Antrean Klien untuk Pemeriksaan Dokumen (Alur Baru Pengelompokan Klien)
        $clientQueue = $this->buildClientDocumentSummaries($docFilterStatus, $docSearch)->take(10);

        return view('officer.dashboard', compact(
            'user',
            'stats',
            'documents',
            'clientQueue',
            'monitoredProjects',
            'docFilterStatus',
            'docSearch',
            'projectFilterDeadline',
            'projectSearch',
            'stages'
        ));
    }

    /**
     * Halaman Utama: Daftar Klien Pemeriksaan Kelengkapan Dokumen.
     * Menampilkan daftar klien yang memiliki berkas untuk diperiksa sebelum masuk ke periksa berkas.
     */
    public function documents(Request $request): View
    {
        $user = Auth::user();
        $stats = $this->buildOfficerStats();

        $docFilterStatus = $request->get('status', 'all');
        $docSearch = trim((string) $request->get('q', ''));
        $viewMode = $request->get('view', 'clients'); // 'clients' (default alur pengelompokan) vs 'all_documents'

        // 1. Ringkasan Klien (Pengelompokan berdasarkan identitas klien & perusahaan)
        $allClients = $this->buildClientDocumentSummaries();
        $filteredClients = $this->buildClientDocumentSummaries($docFilterStatus, $docSearch);

        $clientMetricStats = [
            'totalClients' => $allClients->count(),
            'pendingClients' => $allClients->where('status_key', 'pending')->count(),
            'inProgressClients' => $allClients->where('status_key', 'in_progress')->count(),
            'rejectedClients' => $allClients->where('status_key', 'rejected')->count(),
            'completedClients' => $allClients->where('status_key', 'completed')->count(),
        ];

        $page = (int) $request->get('page', 1);
        $perPage = 10;
        $clients = new LengthAwarePaginator(
            $filteredClients->forPage($page, $perPage)->values(),
            $filteredClients->count(),
            $perPage,
            $page,
            ['path' => route('officer.documents'), 'query' => $request->query()]
        );

        // 2. Data Dokumen Keseluruhan (untuk tab tampilan arsip / kompatibilitas fitur awal)
        $documentsQuery = ClientDocument::with(['order.user', 'order.service', 'requirement', 'versions'])
            ->leftJoin('orders', 'client_documents.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->leftJoin('service_requirements', 'client_documents.service_requirement_id', '=', 'service_requirements.id')
            ->select(
                'client_documents.*',
                'orders.order_number',
                'orders.status as order_status',
                'orders.current_stage as order_stage',
                'users.name as client_name',
                'users.company_name',
                'users.phone as client_phone',
                'service_requirements.document_name as req_document_name',
                'service_requirements.document_type as req_document_type',
                'service_requirements.is_mandatory'
            );

        if ($docFilterStatus && $docFilterStatus !== 'all') {
            $documentsQuery->where('client_documents.status', $docFilterStatus);
        }

        if ($docSearch !== '') {
            $documentsQuery->where(function (Builder $q) use ($docSearch): void {
                $q->where('orders.order_number', 'like', "%{$docSearch}%")
                    ->orWhere('users.name', 'like', "%{$docSearch}%")
                    ->orWhere('users.company_name', 'like', "%{$docSearch}%")
                    ->orWhere('client_documents.document_name', 'like', "%{$docSearch}%")
                    ->orWhere('service_requirements.document_name', 'like', "%{$docSearch}%");
            });
        }

        $documents = $documentsQuery->latest('client_documents.updated_at')->paginate(20)->withQueryString();

        $authenticityService = app(DocumentAuthenticityService::class);
        $documents->getCollection()->transform(function ($doc) use ($authenticityService) {
            $doc->authenticity = $authenticityService->analyze($doc);

            return $doc;
        });

        return view('officer.documents', compact(
            'user',
            'stats',
            'clients',
            'clientMetricStats',
            'documents',
            'docFilterStatus',
            'docSearch',
            'viewMode'
        ));
    }

    /**
     * Halaman Pemeriksaan Dokumen Khusus Klien Terpilih.
     * Hanya menampilkan seluruh berkas milik klien ini (terisolasi dari klien lain).
     */
    public function clientDocuments(Request $request, int|string $clientId): View
    {
        $user = Auth::user();
        $stats = $this->buildOfficerStats();

        $client = User::with(['orders.service', 'orders.documents.requirement'])->findOrFail($clientId);

        // Ambil filter khusus halaman klien
        $docFilterStatus = $request->get('status', 'all');
        $docFilterOrder = $request->get('order_id', 'all');
        $docSearch = trim((string) $request->get('q', ''));

        // Query dokumen khusus milik klien ini (terisolasi 100%)
        $documentsQuery = ClientDocument::with(['order.user', 'order.service', 'requirement', 'versions.uploader', 'uploader'])
            ->whereHas('order', function (Builder $q) use ($client): void {
                $q->where('user_id', $client->id);
            });

        if ($docFilterOrder && $docFilterOrder !== 'all') {
            $documentsQuery->where('order_id', $docFilterOrder);
        }

        if ($docFilterStatus && $docFilterStatus !== 'all') {
            $documentsQuery->where('status', $docFilterStatus);
        }

        if ($docSearch !== '') {
            $documentsQuery->where(function (Builder $q) use ($docSearch): void {
                $q->where('document_name', 'like', "%{$docSearch}%")
                    ->orWhereHas('requirement', function (Builder $rq) use ($docSearch): void {
                        $rq->where('document_name', 'like', "%{$docSearch}%");
                    })
                    ->orWhere('original_filename', 'like', "%{$docSearch}%");
            });
        }

        $documents = $documentsQuery->latest('updated_at')->get();

        // Audit keaslian berkas untuk setiap dokumen klien
        $authenticityService = app(DocumentAuthenticityService::class);
        $documents->transform(function ($doc) use ($authenticityService) {
            $doc->authenticity = $authenticityService->analyze($doc);

            return $doc;
        });

        // Hitung statistik berkas khusus klien ini
        $allClientDocs = ClientDocument::whereHas('order', fn ($q) => $q->where('user_id', $client->id))->get();
        $clientStats = [
            'total' => $allClientDocs->count(),
            'pending' => $allClientDocs->where('status', 'uploaded')->count(),
            'approved' => $allClientDocs->where('status', 'approved')->count(),
            'rejected' => $allClientDocs->where('status', 'rejected')->count(),
        ];

        if ($clientStats['rejected'] > 0) {
            $clientInspectionStatus = [
                'code' => 'rejected',
                'label' => 'Perlu Revisi',
                'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
                'dot' => 'bg-rose-500',
            ];
        } elseif ($clientStats['total'] > 0 && $clientStats['approved'] === $clientStats['total']) {
            $clientInspectionStatus = [
                'code' => 'completed',
                'label' => 'Selesai',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'dot' => 'bg-emerald-500',
            ];
        } elseif ($clientStats['approved'] > 0 && $clientStats['pending'] > 0) {
            $clientInspectionStatus = [
                'code' => 'in_progress',
                'label' => 'Sedang Diperiksa',
                'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
                'dot' => 'bg-sky-500',
            ];
        } else {
            $clientInspectionStatus = [
                'code' => 'pending',
                'label' => 'Menunggu Pemeriksaan',
                'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                'dot' => 'bg-amber-500',
            ];
        }

        $nextClient = $this->findNextClientForInspection((int) $client->id);
        $clientOrders = $client->orders()->with('service')->latest('created_at')->get();

        return view('officer.client_documents', compact(
            'user',
            'stats',
            'client',
            'documents',
            'clientStats',
            'clientInspectionStatus',
            'nextClient',
            'clientOrders',
            'docFilterStatus',
            'docFilterOrder',
            'docSearch'
        ));
    }

    /**
     * Halaman Detail Peninjauan & Audit Keaslian Berkas Persyaratan.
     */
    public function showDocument(int $id, DocumentAuthenticityService $authenticityService, SecureDocumentStorageService $storageService): View
    {
        $user = Auth::user();
        $stats = $this->buildOfficerStats();

        $document = ClientDocument::with(['order.user', 'order.service', 'requirement', 'versions.uploader', 'uploader'])
            ->findOrFail($id);

        $storageService->authorize($user, $document);

        $document->authenticity = $authenticityService->analyze($document);

        // Analisis setiap versi riwayat berkas
        foreach ($document->versions as $ver) {
            $ver->authenticity = $authenticityService->analyzeVersion($ver);
        }

        return view('officer.document_show', compact('user', 'stats', 'document'));
    }

    /**
     * Endpoint API JSON untuk modul peninjauan keaslian berkas pada modal popup.
     */
    public function auditDocumentJson(int $id, DocumentAuthenticityService $authenticityService, SecureDocumentStorageService $storageService): JsonResponse
    {
        $document = ClientDocument::with(['order.user', 'requirement'])->findOrFail($id);
        $storageService->authorize(Auth::user(), $document);
        $analysis = $authenticityService->analyze($document);

        return response()->json([
            'success' => true,
            'document' => [
                'id' => $document->id,
                'order_number' => $document->order?->order_number,
                'client_name' => $document->order?->user?->name,
                'company_name' => $document->order?->user?->company_name,
                'service_name' => $document->order?->resolvedService()?->name,
                'document_name' => $document->document_name ?: ($document->requirement?->document_name ?: 'Dokumen Persyaratan'),
                'document_type' => $document->document_type ?: ($document->requirement?->document_type ?: 'Berkas Teknis'),
                'is_mandatory' => (bool) ($document->requirement?->is_mandatory ?? true),
                'version' => $document->version ?? 1,
                'status' => $document->status,
                'notes' => $document->notes,
                'download_url' => route('officer.documents.download', $document->id),
                'review_url' => route('officer.documents.show', $document->id),
            ],
            'audit' => $analysis,
        ]);
    }

    /**
     * Halaman Penuh: Pemantauan Tenggat Waktu & Linimasa Pengerjaan Seluruh Proyek (SLA Tracker).
     */
    public function projects(Request $request): View
    {
        $user = Auth::user();
        $stats = $this->buildOfficerStats();

        $projectFilterDeadline = $request->get('status', 'all');
        $projectSearch = trim((string) $request->get('q', ''));

        $allOrders = Order::with(['user', 'service', 'items.service', 'documents.requirement', 'trackings', 'latestPayment', 'serviceResult'])
            ->latest('created_at')
            ->get();

        $monitoredProjects = $this->transformProjectsWithDeadline($allOrders);

        if ($projectFilterDeadline && $projectFilterDeadline !== 'all') {
            $monitoredProjects = $monitoredProjects->filter(function ($proj) use ($projectFilterDeadline) {
                return $proj->deadline_code === $projectFilterDeadline;
            });
        }

        if ($projectSearch !== '') {
            $keyword = strtolower($projectSearch);
            $monitoredProjects = $monitoredProjects->filter(function ($proj) use ($keyword) {
                return str_contains(strtolower($proj->order_number ?? ''), $keyword)
                    || str_contains(strtolower($proj->user?->name ?? ''), $keyword)
                    || str_contains(strtolower($proj->user?->company_name ?? ''), $keyword)
                    || str_contains(strtolower($proj->service_name ?? ''), $keyword);
            });
        }

        $stages = OrderProgressService::stages();

        return view('officer.projects', compact(
            'user',
            'stats',
            'monitoredProjects',
            'projectFilterDeadline',
            'projectSearch',
            'stages'
        ));
    }

    /**
     * Ekspor Laporan Rekapitulasi Status Pengerjaan Proyek ke format Excel (.xlsx).
     */
    public function exportProjectsExcel(Request $request, ProjectReportExcelService $excelService): Response
    {
        $data = $this->getFilteredProjectsForExport($request);
        $filename = 'Rekapitulasi_Status_Projek_'.date('Ymd_His').'.xlsx';
        $xlsxBinary = $excelService->exportProjects($data['projects'], $data['meta']);

        return response($xlsxBinary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Ekspor Laporan Rekapitulasi Status Pengerjaan Proyek ke format PDF (.pdf).
     */
    public function exportProjectsPdf(Request $request, ProjectReportPdfService $pdfService): Response
    {
        $data = $this->getFilteredProjectsForExport($request);
        $filename = 'Rekapitulasi_Status_Projek_'.date('Ymd_His').'.pdf';
        $pdfBinary = $pdfService->exportProjects($data['projects'], $data['meta']);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Helper: Ambil dan filter data projek untuk ekspor laporan rekapitulasi.
     *
     * @return array{projects: Collection, meta: array}
     */
    protected function getFilteredProjectsForExport(Request $request): array
    {
        $projectFilterDeadline = $request->get('status', $request->get('deadline_status', 'all'));
        $projectSearch = trim((string) $request->get('q', $request->get('project_q', '')));

        $allOrders = Order::with(['user', 'service', 'items.service', 'documents.requirement', 'trackings.updater', 'latestPayment'])
            ->latest('created_at')
            ->get();

        $monitoredProjects = $this->transformProjectsWithDeadline($allOrders);

        if ($projectFilterDeadline && $projectFilterDeadline !== 'all') {
            $monitoredProjects = $monitoredProjects->filter(function ($proj) use ($projectFilterDeadline) {
                return $proj->deadline_code === $projectFilterDeadline;
            });
        }

        if ($projectSearch !== '') {
            $keyword = strtolower($projectSearch);
            $monitoredProjects = $monitoredProjects->filter(function ($proj) use ($keyword) {
                return str_contains(strtolower($proj->order_number ?? ''), $keyword)
                    || str_contains(strtolower($proj->user?->name ?? ''), $keyword)
                    || str_contains(strtolower($proj->user?->company_name ?? ''), $keyword)
                    || str_contains(strtolower($proj->service_name ?? ''), $keyword);
            });
        }

        $filterLabels = [
            'all' => 'Semua Status SLA',
            'critical' => 'Mendekati Batas (<= 3 Hari)',
            'overdue' => 'Lewat Tenggat (Overdue)',
            'on_track' => 'Sesuai Jadwal (On-Track)',
            'completed' => 'Selesai',
        ];

        $filterLabel = $filterLabels[$projectFilterDeadline] ?? 'Semua Status SLA';
        if ($projectSearch !== '') {
            $filterLabel .= " (Kata Kunci: \"{$projectSearch}\")";
        }

        return [
            'projects' => $monitoredProjects,
            'meta' => [
                'officerName' => Auth::user()->name ?? 'Document & Licensing Officer',
                'filterLabel' => $filterLabel,
            ],
        ];
    }

    /**
     * Unduh berkas dokumen persyaratan aktif secara aman dari penyimpanan non-publik.
     */
    public function downloadDocument(int $id, SecureDocumentStorageService $storageService): BinaryFileResponse
    {
        $document = ClientDocument::with('order')->findOrFail($id);
        $asAttachment = request()->query('mode') !== 'inline';

        return $storageService->serveDocumentDownload($document, Auth::user(), $asAttachment);
    }

    /**
     * Lihat atau unduh versi riwayat berkas persyaratan secara aman dari penyimpanan non-publik.
     * Versi lama hanya dapat dilihat (inline preview) untuk perbandingan, tidak dapat diunduh ulang.
     */
    public function downloadVersion(int $id, int $versionId, SecureDocumentStorageService $storageService): BinaryFileResponse
    {
        $document = ClientDocument::with('order')->findOrFail($id);
        $version = ClientDocumentVersion::where('client_document_id', $document->id)->findOrFail($versionId);

        $isInline = request()->query('mode') === 'inline';
        $isOldVersion = (int) $version->version_number < (int) ($document->version ?? 1);

        if ($isOldVersion && ! $isInline) {
            abort(403, 'Dokumen versi lama hanya dapat dilihat untuk perbandingan, tidak dapat diunduh ulang.');
        }

        return $storageService->serveVersionDownload($version, Auth::user(), ! $isInline);
    }

    /**
     * Verifikasi kelengkapan berkas dokumen persyaratan oleh Document & Licensing Officer.
     * Status yang didukung:
     * - Menunggu Pemeriksaan (uploaded / menunggu_pemeriksaan)
     * - Sedang Diperiksa (sedang_diperiksa)
     * - Perlu Revisi (rejected / perlu_revisi)
     * - Tidak Valid (tidak_valid)
     * - Lengkap / Valid (approved / valid)
     * Sinkronkan riwayat audit trail, versi dokumen, tahapan linimasa, dan notifikasi ke Pelanggan.
     */
    public function verifyDocument(Request $request, int $id, OrderProgressService $progressService): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,valid,rejected,perlu_revisi,sedang_diperiksa,tidak_valid,uploaded,menunggu_pemeriksaan'],
            'notes' => ['required_if:status,rejected,perlu_revisi,tidak_valid', 'nullable', 'string', 'max:1000'],
        ], [
            'notes.required_if' => 'Alasan atau catatan perbaikan wajib diisi ketika dokumen berstatus Perlu Revisi atau Tidak Valid.',
        ]);

        $document = ClientDocument::with(['order.user', 'requirement'])->findOrFail($id);
        $inputStatus = $validated['status'];
        $actorId = Auth::id();

        // Normalisasi status ke standar
        $newStatus = match ($inputStatus) {
            'valid', 'approved' => 'approved',
            'perlu_revisi', 'rejected' => 'rejected',
            'sedang_diperiksa' => 'sedang_diperiksa',
            'tidak_valid' => 'tidak_valid',
            default => 'uploaded',
        };

        $defaultNotes = match ($newStatus) {
            'approved' => 'Dokumen persyaratan telah diverifikasi lengkap, valid, dan memenuhi standar regulasi perizinan oleh Dokumen & Officer.',
            'rejected' => 'Dokumen persyaratan belum lengkap / membutuhkan perbaikan format sesuai instruksi Dokumen & Officer.',
            'sedang_diperiksa' => 'Dokumen sedang diteliti kelengkapannya oleh tim Dokumen & Officer.',
            'tidak_valid' => 'Dokumen tidak memenuhi persyaratan dan dinyatakan tidak valid oleh Dokumen & Officer.',
            default => 'Dokumen berada dalam antrean pemeriksaan Dokumen & Officer.',
        };

        $finalNotes = ! empty($validated['notes']) ? trim($validated['notes']) : $defaultNotes;

        DB::transaction(function () use ($document, $newStatus, $finalNotes, $actorId, $progressService): void {
            $oldStatus = $document->status;

            $document->update([
                'status' => $newStatus,
                'notes' => $finalNotes,
                'officer_notes' => $finalNotes,
                'verified_by' => $actorId,
                'verified_at' => now(),
            ]);

            // Sinkronkan status pada versi berkas terbaru
            $latestVersion = ClientDocumentVersion::where('client_document_id', $document->id)
                ->orderByDesc('version_number')
                ->first();

            if ($latestVersion) {
                $latestVersion->update([
                    'review_status' => $newStatus,
                    'reviewer_notes' => $finalNotes,
                ]);
            }

            // Catat ke Audit Trail Workflow Berkas
            $actionName = match ($newStatus) {
                'approved' => 'validasi',
                'rejected' => 'minta_revisi',
                'sedang_diperiksa' => 'mulai_periksa',
                'tidak_valid' => 'tidak_valid',
                default => 'periksa',
            };

            $document->recordWorkflow(
                action: $actionName,
                toStatus: $newStatus,
                notes: $finalNotes,
                actorId: $actorId,
                actorRole: 'officer'
            );

            // Integrasi ke OrderProgressService dan Notifikasi
            $order = $document->order;
            if ($order) {
                $notifService = app(\App\Services\NotificationService::class);
                $docTitle = $document->document_name ?: ($document->requirement?->document_name ?: 'Persyaratan');

                if ($newStatus === 'rejected') {
                    $progressService->recordWorkflowTimeline(
                        $order,
                        'perlu_revisi',
                        $document,
                        $finalNotes,
                        $actorId,
                        'officer'
                    );

                    // Notifikasi ke Pelanggan: Dokumen Memerlukan Revisi
                    try {
                        $notifService->notifyDocumentRevision($document, $finalNotes);
                    } catch (\Throwable) {
                    }
                } elseif ($newStatus === 'tidak_valid') {
                    $progressService->recordWorkflowTimeline(
                        $order,
                        'perlu_revisi',
                        $document,
                        $finalNotes,
                        $actorId,
                        'officer'
                    );

                    try {
                        $notifService->notifyDocumentInvalid($document, $finalNotes);
                    } catch (\Throwable) {
                    }
                } elseif ($newStatus === 'sedang_diperiksa') {
                    $progressService->recordWorkflowTimeline(
                        $order,
                        'sedang_diperiksa',
                        $document,
                        $finalNotes,
                        $actorId,
                        'officer'
                    );

                    try {
                        $notifService->notifyDocumentUnderReview($document);
                    } catch (\Throwable) {
                    }
                } elseif ($newStatus === 'approved') {
                    $progressService->recordWorkflowTimeline(
                        $order,
                        'berkas_valid',
                        $document,
                        $finalNotes,
                        $actorId,
                        'officer'
                    );

                    // Notifikasi ke Pelanggan: Dokumen Berhasil Divalidasi oleh Dokumen & Officer
                    try {
                        $notifService->notifyDocumentApproved($document);
                    } catch (\Throwable) {
                    }

                    $service = $order->resolvedService();
                    $mandatoryIds = $service
                        ? ServiceRequirement::where('service_id', $service->id)->where('is_mandatory', true)->pluck('id')
                        : collect();

                    if ($mandatoryIds->isNotEmpty()) {
                        $approvedCount = ClientDocument::where('order_id', $order->id)
                            ->whereIn('service_requirement_id', $mandatoryIds)
                            ->whereIn('status', ['approved', 'valid', 'diteruskan_ke_legal', 'disetujui_instansi'])
                            ->count();

                        if ($approvedCount >= $mandatoryIds->count()) {
                            $progressService->recordStage(
                                $order,
                                'document_review',
                                'completed',
                                'Seluruh dokumen persyaratan wajib telah diverifikasi lengkap dan valid oleh Document & Licensing Officer.',
                                $actorId
                            );

                            // Notifikasi ke Legal & Compliance: Berkas Lengkap Siap Diteruskan
                            try {
                                $notifService->notifyAllDocumentsApproved($order);
                            } catch (\Throwable) {
                            }
                        }
                    }
                }
            }
        });

        return back()->with('success', "Status pemeriksaan dokumen \"{$document->document_name}\" berhasil diperbarui.");
    }

    /**
     * DOKUMEN & OFFICER -> LEGAL:
     * Teruskan berkas yang sudah divalidasi kepada Bagian Legal.
     * Hanya berkas yang berstatus Lolos Validasi yang boleh diteruskan! (Aturan 2)
     */
    public function forwardToLegal(Request $request, int $id, OrderProgressService $progressService): RedirectResponse
    {
        $document = ClientDocument::with(['order.user', 'requirement'])->findOrFail($id);

        if (! $document->canBeForwardedToLegal()) {
            return back()->with('error', "Dokumen \"{$document->document_name}\" belum dapat diteruskan ke Legal. Hanya berkas yang sudah lolos validasi Dokumen & Officer yang boleh diteruskan.");
        }

        $actorId = Auth::id();
        $notes = trim((string) $request->input('notes', 'Berkas telah lengkap divalidasi dan diteruskan ke Tim Legal untuk diproses ke instansi terkait.'));

        DB::transaction(function () use ($document, $notes, $actorId, $progressService): void {
            $document->update([
                'status' => ClientDocument::STATUS_DITERUSKAN_KE_LEGAL,
                'forwarded_to_legal_at' => now(),
                'forwarded_to_legal_by' => $actorId,
                'officer_notes' => $notes,
            ]);

            // Audit Trail
            $document->recordWorkflow(
                action: 'teruskan_ke_legal',
                toStatus: ClientDocument::STATUS_DITERUSKAN_KE_LEGAL,
                notes: $notes,
                actorId: $actorId,
                actorRole: 'officer'
            );

            $order = $document->order;
            if ($order) {
                $progressService->recordWorkflowTimeline(
                    $order,
                    'diteruskan_ke_legal',
                    $document,
                    $notes,
                    $actorId,
                    'officer'
                );

                $notifService = app(\App\Services\NotificationService::class);

                // Notifikasi ke Legal: Ada Berkas Valid yang Diteruskan
                try {
                    $notifService->notifyDocumentForwardedToLegal($document);
                } catch (\Throwable) {
                }

                // Notifikasi ke Pelanggan: Dokumen Diteruskan ke Proses Legal
                try {
                    $notifService->notifyDocumentForwardedToLegalClient($document);
                } catch (\Throwable) {
                }
            }
        });

        return back()->with('success', "Berkas \"{$document->document_name}\" berhasil diteruskan ke Tim Legal untuk diproses ke instansi.");
    }

    /**
     * DOKUMEN & OFFICER -> LEGAL (BATCH PER ORDER):
     * Teruskan seluruh berkas pesanan yang sudah divalidasi kepada Tim Legal.
     */
    public function forwardAllToLegal(Request $request, int $orderId, OrderProgressService $progressService): RedirectResponse
    {
        $order = Order::with(['documents.requirement', 'user'])->findOrFail($orderId);
        $validDocs = $order->documents->filter(fn ($doc) => $doc->canBeForwardedToLegal());

        if ($validDocs->isEmpty()) {
            return back()->with('error', 'Tidak ada berkas berstatus Lolos Validasi yang dapat diteruskan ke Tim Legal.');
        }

        $actorId = Auth::id();
        $notes = trim((string) $request->input('notes', 'Seluruh berkas persyaratan pesanan telah divalidasi lengkap dan diteruskan ke Tim Legal.'));

        DB::transaction(function () use ($order, $validDocs, $notes, $actorId, $progressService): void {
            foreach ($validDocs as $doc) {
                $doc->update([
                    'status' => ClientDocument::STATUS_DITERUSKAN_KE_LEGAL,
                    'forwarded_to_legal_at' => now(),
                    'forwarded_to_legal_by' => $actorId,
                    'officer_notes' => $notes,
                ]);

                $doc->recordWorkflow(
                    action: 'teruskan_ke_legal',
                    toStatus: ClientDocument::STATUS_DITERUSKAN_KE_LEGAL,
                    notes: $notes,
                    actorId: $actorId,
                    actorRole: 'officer'
                );
            }

            $progressService->recordWorkflowTimeline(
                $order,
                'diteruskan_ke_legal',
                $validDocs->first(),
                $notes,
                $actorId,
                'officer'
            );

            $notifService = app(\App\Services\NotificationService::class);

            // Notifikasi ke Tim Legal
            try {
                $notifService->notifyAllDocumentsApproved($order);
            } catch (\Throwable) {
            }

            // Notifikasi ke Pelanggan
            if ($validDocs->first()) {
                try {
                    $notifService->notifyDocumentForwardedToLegalClient($validDocs->first());
                } catch (\Throwable) {
                }
            }
        });

        return back()->with('success', "Sebanyak {$validDocs->count()} berkas pesanan {$order->order_number} berhasil diteruskan ke Tim Legal.");
    }

    /**
     * INSTANSI -> LEGAL -> DOKUMEN & OFFICER -> PELANGGAN:
     * Tindak lanjut penolakan/catatan instansi dari Legal:
     * Dokumen & Officer yang menyampaikan instruksi revisi/penolakan kepada Pelanggan.
     * Legal TIDAK BOLEH menghubungi Pelanggan langsung! (Aturan 4 & 6)
     */
    public function forwardInstansiRejectionToClient(Request $request, int $id, OrderProgressService $progressService): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['required', 'string', 'max:1500'],
        ], [
            'notes.required' => 'Catatan instruksi perbaikan untuk Pelanggan wajib diisi.',
        ]);

        $document = ClientDocument::with(['order.user', 'requirement'])->findOrFail($id);

        if ($document->status !== ClientDocument::STATUS_DITOLAK_INSTANSI && $document->status !== 'rejected') {
            return back()->with('error', 'Aksi ini hanya dapat dilakukan pada dokumen yang memiliki catatan penolakan dari instansi.');
        }

        $actorId = Auth::id();
        $officerNote = trim($validated['notes']);
        $combinedNotes = "Instruksi Perbaikan dari Dokumen & Officer: {$officerNote}";

        DB::transaction(function () use ($document, $officerNote, $combinedNotes, $actorId, $progressService): void {
            $document->update([
                'status' => 'rejected', // Masuk tahap Perlu Revisi untuk Pelanggan
                'revision_note' => $officerNote,
                'notes' => $combinedNotes,
                'communicated_to_client_at' => now(),
            ]);

            // Sinkronkan versi terbaru
            $latestVersion = ClientDocumentVersion::where('client_document_id', $document->id)
                ->orderByDesc('version_number')
                ->first();

            if ($latestVersion) {
                $latestVersion->update([
                    'review_status' => 'rejected',
                    'reviewer_notes' => $combinedNotes,
                ]);
            }

            // Audit Trail
            $document->recordWorkflow(
                action: 'teruskan_ke_klien',
                toStatus: 'rejected',
                notes: $combinedNotes,
                actorId: $actorId,
                actorRole: 'officer'
            );

            $order = $document->order;
            if ($order) {
                $docTitle = $document->document_name ?: ($document->requirement?->document_name ?: 'Persyaratan');
                $progressService->recordWorkflowTimeline(
                    $order,
                    'ditolak_instansi',
                    $document,
                    $officerNote,
                    $actorId,
                    'officer'
                );

                // Dokumen & Officer yang mengirim notifikasi revisi ke Pelanggan
                try {
                    app(\App\Services\NotificationService::class)->notifyDocumentRevision($document, $officerNote);
                } catch (\Throwable) {
                }
            }
        });

        return back()->with('success', "Instruksi perbaikan dokumen berhasil disampaikan kepada Pelanggan oleh Dokumen & Officer.");
    }

    /**
     * Endpoint API JSON untuk melihat rincian linimasa, riwayat tahapan pengerjaan, dan estimasi SLA proyek.
     */
    public function projectTimelineJson(int $id, OrderProgressService $progressService): JsonResponse
    {
        $order = Order::with(['user', 'service', 'trackings.updater', 'documents.requirement', 'latestPayment'])
            ->findOrFail($id);

        if ($order->isCancelled()) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan ini telah dibatalkan dan linimasa tidak dapat diakses.',
            ], 403);
        }

        $timeline = $progressService->buildTimeline($order);
        $transformed = $this->transformProjectsWithDeadline(collect([$order]))->first();

        $trackingHistory = $order->trackings->sortByDesc('id')->map(function ($track) {
            return [
                'id' => $track->id,
                'stage_name' => $track->stage_name,
                'status' => $track->status,
                'status_label' => match ($track->status) {
                    'completed' => 'Selesai',
                    'in_progress' => 'Dalam Proses',
                    default => 'Menunggu',
                },
                'progress_percentage' => $track->progress_percentage,
                'description' => $track->description,
                'date_recorded' => $track->date_recorded ? Carbon::parse($track->date_recorded)->translatedFormat('d M Y, H:i').' WIB' : '-',
                'updated_by_name' => $track->updater?->name ?? 'Document & Licensing Officer',
            ];
        })->values();

        return response()->json([
            'success' => true,
            'project' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'client_name' => $order->user?->name,
                'company_name' => $order->user?->company_name ?? '-',
                'service_name' => $transformed->service_name,
                'current_stage' => $order->current_stage ?? 'Pesanan Diterima',
                'progress_percentage' => (int) ($order->progress_percentage ?? 15),
                'order_status' => $order->status,
                'start_date' => $transformed->start_date->format('d/m/Y'),
                'deadline_date' => $transformed->deadline_date->format('d/m/Y'),
                'timeline_text' => $transformed->timeline_text,
                'estimated_days' => $transformed->estimated_days,
                'remaining_days' => $transformed->remaining_days,
                'deadline_code' => $transformed->deadline_code,
                'deadline_label' => $transformed->deadline_label,
                'deadline_badge' => $transformed->deadline_badge,
                'sla_percent' => $transformed->sla_percent,
                'is_completed' => $transformed->is_completed,
            ],
            'timeline' => $timeline,
            'tracking_history' => $trackingHistory,
        ]);
    }

    /**
     * Perbarui tahapan progres pengerjaan proyek dari dashboard Officer.
     */
    public function updateProjectStage(Request $request, int $id, OrderProgressService $progressService): RedirectResponse
    {
        $validated = $request->validate([
            'stage_name' => ['required', 'string', 'max:200'],
            'stage_status' => ['required', 'in:pending,in_progress,completed'],
            'description' => ['required', 'string', 'max:1500'],
        ]);

        $order = Order::findOrFail($id);
        if ($order->isCancelled()) {
            return back()->with('error', "Pesanan {$order->order_number} telah dibatalkan dan tahapan linimasa tidak dapat diperbarui.");
        }
        $progressService->recordStage(
            $order,
            $validated['stage_name'],
            $validated['stage_status'],
            trim($validated['description']),
            Auth::id()
        );

        return back()->with('success', "Progres pengerjaan projek {$order->order_number} berhasil diperbarui.");
    }

    /**
     * Halaman Profil Staf Document & Licensing Officer.
     */
    public function profile(Request $request): View
    {
        $user = Auth::user();
        $stats = $this->buildOfficerStats();

        return view('officer.profile', compact('user', 'stats'));
    }

    /**
     * Perbarui data profil akun staf Document & Licensing Officer.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $this->normalizeBaseProfileInputs($request);
        $user = $request->user();

        $validated = $request->validate([
            'name' => $this->profileNameRules(true),
            'email' => $this->profileEmailRules($user->id),
            'phone' => $this->profilePhoneRules($user->id),
            'pic_position' => ['nullable', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
        ], $this->baseProfileMessages());

        // Jaga keamanan hierarki role staf
        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $this->normalizePhoneToLocal($validated['phone']),
            'pic_position' => $validated['pic_position'] ?? $user->pic_position,
            'company_name' => $validated['company_name'] ?? $user->company_name,
            'address' => $validated['address'] ?? $user->address,
        ])->save();

        return redirect()->route('officer.profile.edit')
            ->with('success', 'Data profil Document & Licensing Officer berhasil diperbarui.');
    }

    /**
     * Perbarui kata sandi akun Document & Licensing Officer.
     */
    public function updateProfilePassword(Request $request): RedirectResponse
    {
        return $this->performPasswordUpdate($request, 'officer.profile.edit');
    }

    /**
     * Hitung statistik ringkas konsisten untuk badge sidebar Officer di seluruh halaman.
     *
     * @return array<string, int|float>
     */
    public static function getSidebarStats(): array
    {
        return (new self)->buildOfficerStats();
    }

    /**
     * Menghitung metrik operasional khusus antrean dokumen & tenggat waktu proyek.
     *
     * @return array<string, int|float>
     */
    protected function buildOfficerStats(): array
    {
        $totalDocs = DB::table('client_documents')->count();
        $pendingDocs = DB::table('client_documents')->where('status', 'uploaded')->count();
        $approvedDocs = DB::table('client_documents')->where('status', 'approved')->count();
        $rejectedDocs = DB::table('client_documents')->where('status', 'rejected')->count();

        $orders = Order::with(['service', 'latestPayment'])->latest('created_at')->get();
        $transformed = $this->transformProjectsWithDeadline($orders);

        $activeProjects = $transformed->where('is_completed', false)->count();
        $criticalProjects = $transformed->where('is_completed', false)->where('deadline_code', 'critical')->count();
        $overdueProjects = $transformed->where('is_completed', false)->where('deadline_code', 'overdue')->count();
        $onTrackProjects = $transformed->where('is_completed', false)->where('deadline_code', 'on_track')->count();
        $completedProjects = $transformed->where('is_completed', true)->count();

        return [
            'totalDocs' => $totalDocs,
            'pendingDocs' => $pendingDocs,
            'approvedDocs' => $approvedDocs,
            'rejectedDocs' => $rejectedDocs,
            'activeProjects' => $activeProjects,
            'criticalProjects' => $criticalProjects,
            'overdueProjects' => $overdueProjects,
            'onTrackProjects' => $onTrackProjects,
            'completedProjects' => $completedProjects,
        ];
    }

    /**
     * Memperkaya model Order dengan kalkulasi tenggat waktu SLA, estimasi hari,
     * status keterlambatan, dan indikator kelengkapan berkas dokumen.
     *
     * @param  Collection<int, Order>  $orders
     * @return Collection<int, Order>
     */
    protected function transformProjectsWithDeadline(Collection $orders): Collection
    {
        return $orders->map(function (Order $order) {
            $service = $order->resolvedService();
            $order->service_resolved = $service;
            $order->service_name = $service?->name ?? 'Layanan Perizinan';

            $timelineStr = $service?->timeline_estimation ?: ($service?->estimation_time ?: '30 Hari Kerja');
            $order->timeline_text = $timelineStr;

            $estimatedDays = $this->parseEstimatedDays($timelineStr);
            $order->estimated_days = $estimatedDays;

            // Tanggal acuan mulai pengerjaan
            $startDate = $order->latestPayment?->verified_at
                ? Carbon::parse($order->latestPayment->verified_at)
                : Carbon::parse($order->created_at);
            $order->start_date = $startDate;

            $targetDeadline = $startDate->copy()->addDays($estimatedDays);
            $order->deadline_date = $targetDeadline;

            $isCompleted = $order->status === 'completed' || (int) $order->progress_percentage === 100;
            $order->is_completed = $isCompleted;

            $now = Carbon::now();
            $daysElapsed = max(0, $startDate->diffInDays($now));
            $remainingDays = (int) $now->diffInDays($targetDeadline, false);

            $order->days_elapsed = $daysElapsed;
            $order->remaining_days = $remainingDays;

            // Persentase durasi SLA yang terpakai
            $slaPercent = $estimatedDays > 0 ? (int) min(100, max(0, round(($daysElapsed / $estimatedDays) * 100))) : 0;
            $order->sla_percent = $slaPercent;

            // Klasifikasi Status Tenggat Waktu (SLA Deadline Code)
            if ($isCompleted) {
                $order->deadline_code = 'completed';
                $order->deadline_label = 'Selesai';
                $order->deadline_badge = 'bg-emerald-500/10 text-emerald-600 border border-emerald-500/20';
                $order->deadline_status_desc = 'Pengerjaan izin / sertifikasi telah selesai seluruhnya.';
            } elseif ($remainingDays < 0) {
                $order->deadline_code = 'overdue';
                $order->deadline_label = 'Lewat Tenggat ('.abs($remainingDays).' Hari)';
                $order->deadline_badge = 'bg-rose-500/15 text-rose-600 border border-rose-500/30 animate-pulse font-bold';
                $order->deadline_status_desc = 'Proyek telah melewati estimasi SLA maksimal!';
            } elseif ($remainingDays <= 3) {
                $order->deadline_code = 'critical';
                $order->deadline_label = 'Mendekati Batas ('.$remainingDays.' Hari)';
                $order->deadline_badge = 'bg-amber-500/15 text-amber-600 border border-amber-500/30 font-bold';
                $order->deadline_status_desc = 'Sisa waktu kritis, segera selesaikan verifikasi dan koordinasi!';
            } else {
                $order->deadline_code = 'on_track';
                $order->deadline_label = 'Sesuai Jadwal ('.$remainingDays.' Hari)';
                $order->deadline_badge = 'bg-sky-500/10 text-sky-600 border border-sky-500/20';
                $order->deadline_status_desc = 'Pengerjaan berjalan normal sesuai estimasi waktu.';
            }

            // Analisis kelengkapan dokumen pesanan
            $mandatoryTotal = $service ? ServiceRequirement::where('service_id', $service->id)->where('is_mandatory', true)->count() : 0;
            $approvedDocsCount = $order->documents->where('status', 'approved')->count();
            $uploadedDocsCount = $order->documents->count();

            $order->mandatory_docs_total = $mandatoryTotal;
            $order->approved_docs_count = $approvedDocsCount;
            $order->uploaded_docs_count = $uploadedDocsCount;

            $isDocsComplete = $mandatoryTotal > 0 ? ($approvedDocsCount >= $mandatoryTotal) : ($uploadedDocsCount > 0);
            $order->is_docs_complete = $isDocsComplete;

            return $order;
        });
    }

    /**
     * Parsing durasi string estimasi waktu ke jumlah hari kerja numerik.
     */
    protected function parseEstimatedDays(?string $estimation): int
    {
        if (empty($estimation)) {
            return 30;
        }

        $str = strtolower(trim($estimation));

        if (preg_match('/(\d+)\s*-\s*(\d+)\s*(?:bulan|month)/i', $str, $matches)) {
            return (int) $matches[2] * 30;
        }

        if (preg_match('/(\d+)\s*(?:bulan|month)/i', $str, $matches)) {
            return (int) $matches[1] * 30;
        }

        if (preg_match('/(\d+)\s*-\s*(\d+)\s*(?:minggu|week)/i', $str, $matches)) {
            return (int) $matches[2] * 7;
        }

        if (preg_match('/(\d+)\s*(?:minggu|week)/i', $str, $matches)) {
            return (int) $matches[1] * 7;
        }

        if (preg_match('/(\d+)\s*-\s*(\d+)\s*(?:hari|hr|day|days)/i', $str, $matches)) {
            return (int) $matches[2];
        }

        if (preg_match('/(\d+)\s*(?:hari|hr|day|days)/i', $str, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match('/(\d+)/', $str, $matches)) {
            return (int) $matches[1];
        }

        return 30;
    }

    /**
     * Membangun ringkasan daftar klien beserta status pemeriksaan berkas dokumen.
     * Pengelompokan berdasarkan identitas klien dan nama perusahaan (e.g. Didik Kusuma – INDOGO).
     *
     * @return Collection<int, array<string, mixed>>
     */
    protected function buildClientDocumentSummaries(?string $statusFilter = 'all', string $search = ''): Collection
    {
        // Ambil seluruh klien yang memiliki pesanan dan berkas persyaratan
        $clients = User::whereHas('orders.documents')
            ->with([
                'orders' => function ($q) {
                    $q->with([
                        'service',
                        'documents' => function ($docQ) {
                            $docQ->with(['requirement', 'versions'])->latest('updated_at');
                        },
                    ])->latest('created_at');
                },
            ])
            ->get();

        $summaries = $clients->map(function (User $client) {
            $orders = $client->orders;
            $allDocs = $orders->flatMap(fn ($order) => $order->documents);

            $totalDocs = $allDocs->count();
            $pendingDocs = $allDocs->where('status', 'uploaded')->count();
            $approvedDocs = $allDocs->where('status', 'approved')->count();
            $rejectedDocs = $allDocs->where('status', 'rejected')->count();

            // Klasifikasi Status Pemeriksaan Klien (4 status sesuai kebutuhan pengguna):
            // 1. Perlu Revisi: jika ada berkas yang ditolak/perlu diperbaiki
            // 2. Selesai: jika semua berkas telah lengkap & disetujui
            // 3. Sedang Diperiksa: jika sebagian berkas telah disetujui dan sebagian masih menunggu
            // 4. Menunggu Pemeriksaan: jika berkas baru diunggah & belum ada yang diperiksa
            if ($rejectedDocs > 0) {
                $statusKey = 'rejected';
                $statusLabel = 'Perlu Revisi';
                $statusBadge = 'bg-rose-50 text-rose-700 border-rose-200';
                $statusDot = 'bg-rose-500';
                $priority = 1;
            } elseif ($totalDocs > 0 && $approvedDocs === $totalDocs) {
                $statusKey = 'completed';
                $statusLabel = 'Selesai';
                $statusBadge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                $statusDot = 'bg-emerald-500';
                $priority = 4;
            } elseif ($approvedDocs > 0 && $pendingDocs > 0) {
                $statusKey = 'in_progress';
                $statusLabel = 'Sedang Diperiksa';
                $statusBadge = 'bg-sky-50 text-sky-700 border-sky-200';
                $statusDot = 'bg-sky-500';
                $priority = 2;
            } else {
                $statusKey = 'pending';
                $statusLabel = 'Menunggu Pemeriksaan';
                $statusBadge = 'bg-amber-50 text-amber-700 border-amber-200';
                $statusDot = 'bg-amber-500';
                $priority = 1;
            }

            $companyName = ! empty($client->company_name) ? trim($client->company_name) : '-';
            $displayName = $companyName !== '-'
                ? "{$client->name} – {$companyName}"
                : $client->name;

            $latestDocTime = $allDocs->max('updated_at') ?? $allDocs->max('created_at') ?? $client->updated_at;

            $orderSummaries = $orders->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'service_name' => $order->resolvedService()?->name ?? 'Layanan Perizinan',
                    'stage' => $order->current_stage ?? 'Pemeriksaan Dokumen',
                    'docs_count' => $order->documents->count(),
                ];
            });

            $topDocName = $allDocs->first()?->document_name
                ?: ($allDocs->first()?->requirement?->document_name ?: '');

            return [
                'id' => $client->id,
                'name' => $client->name,
                'company_name' => $companyName,
                'display_name' => $displayName,
                'email' => $client->email,
                'phone' => $client->phone ?? '-',
                'pic_position' => $client->pic_position ?? '-',
                'nib' => $client->nib ?? '-',
                'npwp' => $client->npwp ?? '-',
                'orders' => $orderSummaries,
                'orders_count' => $orders->count(),
                'total_docs' => $totalDocs,
                'pending_docs' => $pendingDocs,
                'approved_docs' => $approvedDocs,
                'rejected_docs' => $rejectedDocs,
                'top_doc_name' => $topDocName,
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'status_badge' => $statusBadge,
                'status_dot' => $statusDot,
                'priority' => $priority,
                'latest_activity' => $latestDocTime,
                'review_url' => route('officer.documents.client', $client->id),
            ];
        });

        // Filter berdasarkan status
        if ($statusFilter && $statusFilter !== 'all') {
            $summaries = $summaries->filter(function ($item) use ($statusFilter) {
                if (in_array($statusFilter, ['uploaded', 'pending', 'waiting'], true)) {
                    return in_array($item['status_key'], ['pending', 'in_progress'], true);
                }
                if (in_array($statusFilter, ['rejected', 'revision'], true)) {
                    return $item['status_key'] === 'rejected';
                }
                if (in_array($statusFilter, ['approved', 'completed', 'finished'], true)) {
                    return $item['status_key'] === 'completed';
                }
                if ($statusFilter === 'in_progress') {
                    return $item['status_key'] === 'in_progress';
                }

                return $item['status_key'] === $statusFilter;
            });
        }

        // Filter pencarian
        if ($search !== '') {
            $keyword = strtolower($search);
            $summaries = $summaries->filter(function ($item) use ($keyword) {
                if (str_contains(strtolower($item['name']), $keyword)
                    || str_contains(strtolower($item['company_name']), $keyword)
                    || str_contains(strtolower($item['email']), $keyword)
                    || str_contains(strtolower($item['phone']), $keyword)) {
                    return true;
                }

                foreach ($item['orders'] as $ord) {
                    if (str_contains(strtolower($ord['order_number'] ?? ''), $keyword)
                        || str_contains(strtolower($ord['service_name'] ?? ''), $keyword)) {
                        return true;
                    }
                }

                return false;
            });
        }

        // Urutkan: prioritas yang perlu ditindak (Perlu Revisi & Menunggu Pemeriksaan) di atas, lalu berdasarkan aktivitas terbaru
        return $summaries->sortBy([
            ['priority', 'asc'],
            ['latest_activity', 'desc'],
        ])->values();
    }

    /**
     * Mencari klien berikutnya yang masih memiliki berkas dokumen menunggu pemeriksaan.
     *
     * @return array<string, mixed>|null
     */
    protected function findNextClientForInspection(int $currentClientId): ?array
    {
        $all = $this->buildClientDocumentSummaries();

        // Cari klien lain yang memiliki dokumen pending dan bukan klien saat ini
        $next = $all->first(function ($c) use ($currentClientId) {
            return $c['id'] !== $currentClientId && $c['pending_docs'] > 0;
        });

        if (! $next) {
            // Jika tidak ada yang pending, cari yang berstatus perlu revisi atau sedang diperiksa
            $next = $all->first(function ($c) use ($currentClientId) {
                return $c['id'] !== $currentClientId && $c['status_key'] !== 'completed';
            });
        }

        return $next;
    }

    /**
     * Halaman Verifikasi Pendaftaran Akun Klien Baru (Document & Licensing Officer).
     */
    public function clientVerifications(Request $request): View
    {
        $user = $request->user();
        $stats = $this->buildOfficerStats();
        $stats['pendingClientVerifications'] = User::whereIn('role', ['klien', 'klient', 'client'])
            ->where('account_status', User::STATUS_PENDING_VERIFICATION)
            ->count();
        $stats['pendingPasswordResets'] = PasswordResetRequest::where('status', PasswordResetRequest::STATUS_PENDING)->count();

        $statusFilter = trim((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('q', ''));

        $baseQuery = User::whereIn('role', ['klien', 'klient', 'client']);

        $statusCounts = [
            'all' => (clone $baseQuery)->count(),
            'pending_verification' => (clone $baseQuery)->where('account_status', User::STATUS_PENDING_VERIFICATION)->count(),
            'approved' => (clone $baseQuery)->where('account_status', User::STATUS_APPROVED)->count(),
            'rejected' => (clone $baseQuery)->where('account_status', User::STATUS_REJECTED)->count(),
        ];

        $clientsQuery = (clone $baseQuery)->with('verifier');

        if (in_array($statusFilter, [User::STATUS_PENDING_VERIFICATION, User::STATUS_APPROVED, User::STATUS_REJECTED], true)) {
            $clientsQuery->where('account_status', $statusFilter);
        }

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $clientsQuery->where(function (Builder $q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('company_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        $clients = $clientsQuery
            ->orderByRaw("CASE WHEN account_status = 'pending_verification' THEN 0 WHEN account_status = 'rejected' THEN 1 ELSE 2 END")
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $verificationLogs = ClientVerificationLog::with(['client', 'actor'])
            ->latest('created_at')
            ->limit(25)
            ->get();

        return view('officer.client_verifications', compact(
            'user',
            'stats',
            'clients',
            'statusFilter',
            'search',
            'statusCounts',
            'verificationLogs'
        ));
    }

    /**
     * Setujui pendaftaran akun klien baru & kirim notifikasi WhatsApp.
     */
    public function approveClientAccount(Request $request, int $id): RedirectResponse
    {
        $client = User::whereIn('role', ['klien', 'klient', 'client'])->findOrFail($id);
        $previousStatus = $client->getNormalizedAccountStatus();

        $client->forceFill([
            'account_status' => User::STATUS_APPROVED,
            'is_staff_verified' => true,
            'email_verified_at' => $client->email_verified_at ?? now(),
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
            'rejection_reason' => null,
        ])->save();

        ClientVerificationLog::create([
            'client_user_id' => $client->id,
            'actor_user_id' => $request->user()->id,
            'action' => 'approved',
            'previous_status' => $previousStatus,
            'new_status' => User::STATUS_APPROVED,
            'reason' => 'Akun disetujui oleh petugas dokumen & officer.',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);

        if ($client->phone) {
            WhatsAppService::sendMessage(
                $client->phone,
                "Halo *{$client->name}*,\n\nAkun *PRasta Solusi Indonesia (IzinYou)* Anda telah *diverifikasi dan disetujui* oleh petugas dokumen kami!\n\nSilakan login kembali menggunakan nomor WhatsApp dan password Anda untuk mengakses Dashboard Pelanggan.\n\nTerima kasih."
            );
        }

        return back()->with('success', "Akun {$client->name} berhasil disetujui dan notifikasi WhatsApp telah dikirim.");
    }

    /**
     * Tolak pendaftaran akun klien baru dengan alasan wajib & kirim notifikasi WhatsApp.
     */
    public function rejectClientAccount(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 1000 karakter.',
        ]);

        $client = User::whereIn('role', ['klien', 'klient', 'client'])->findOrFail($id);
        $previousStatus = $client->getNormalizedAccountStatus();
        $reason = trim($validated['rejection_reason']);

        $client->forceFill([
            'account_status' => User::STATUS_REJECTED,
            'is_staff_verified' => false,
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
            'rejection_reason' => $reason,
        ])->save();

        ClientVerificationLog::create([
            'client_user_id' => $client->id,
            'actor_user_id' => $request->user()->id,
            'action' => 'rejected',
            'previous_status' => $previousStatus,
            'new_status' => User::STATUS_REJECTED,
            'reason' => $reason,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);

        if ($client->phone) {
            WhatsAppService::sendMessage(
                $client->phone,
                "Halo *{$client->name}*,\n\nMohon maaf, pendaftaran akun *PRasta Solusi Indonesia (IzinYou)* Anda belum dapat disetujui dengan alasan:\n\"{$reason}\"\n\nSilakan login untuk melihat detail penolakan dan memperbaiki data pendaftaran Anda.\n\nTerima kasih."
            );
        }

        return back()->with('success', "Pendaftaran akun {$client->name} telah ditolak beserta alasan penolakan.");
    }

    /**
     * Halaman Daftar Permintaan Lupa Password (Nomor WA) untuk Petugas Dokumen & Officer.
     */
    public function passwordResetRequests(Request $request): View
    {
        $user = $request->user();
        $stats = $this->buildOfficerStats();
        $stats['pendingClientVerifications'] = User::whereIn('role', ['klien', 'klient', 'client'])
            ->where('account_status', User::STATUS_PENDING_VERIFICATION)
            ->count();
        $stats['pendingPasswordResets'] = PasswordResetRequest::where('status', PasswordResetRequest::STATUS_PENDING)->count();

        $statusFilter = trim((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('q', ''));

        $baseQuery = PasswordResetRequest::query();

        $statusCounts = [
            'all' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', PasswordResetRequest::STATUS_PENDING)->count(),
            'link_sent' => (clone $baseQuery)->where('status', PasswordResetRequest::STATUS_LINK_SENT)->count(),
            'completed' => (clone $baseQuery)->where('status', PasswordResetRequest::STATUS_COMPLETED)->count(),
            'rejected' => (clone $baseQuery)->where('status', PasswordResetRequest::STATUS_REJECTED)->count(),
        ];

        $requestsQuery = PasswordResetRequest::with(['user', 'handler']);

        if (in_array($statusFilter, [
            PasswordResetRequest::STATUS_PENDING,
            PasswordResetRequest::STATUS_LINK_SENT,
            PasswordResetRequest::STATUS_COMPLETED,
            PasswordResetRequest::STATUS_REJECTED,
        ], true)) {
            $requestsQuery->where('status', $statusFilter);
        }

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $requestsQuery->where(function (Builder $q) use ($like): void {
                $q->where('phone', 'like', $like)
                    ->orWhereHas('user', function (Builder $uq) use ($like): void {
                        $uq->where('name', 'like', $like)
                            ->orWhere('company_name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    });
            });
        }

        $resetRequests = $requestsQuery
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'link_sent' THEN 1 ELSE 2 END")
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('officer.password_resets', compact(
            'user',
            'stats',
            'resetRequests',
            'statusFilter',
            'search',
            'statusCounts'
        ));
    }

    /**
     * Generate link reset password aman (berlaku 24 jam) & kirimkan ke WhatsApp pengguna.
     */
    public function sendPasswordResetLink(Request $request, int $id): RedirectResponse
    {
        $resetRequest = PasswordResetRequest::with('user')->findOrFail($id);

        if (! $resetRequest->user) {
            return back()->with('error', 'Nomor WhatsApp pada permintaan ini tidak terhubung dengan akun terdaftar mana pun.');
        }

        $token = Str::random(64);
        $expiresAt = now()->addHours(24);

        $resetRequest->forceFill([
            'token' => $token,
            'status' => PasswordResetRequest::STATUS_LINK_SENT,
            'handled_by' => $request->user()->id,
            'sent_at' => now(),
            'expires_at' => $expiresAt,
            'note' => 'Link perubahan password telah dibuat dan dikirim via WhatsApp.',
        ])->save();

        $resetUrl = route('password.reset.form', ['token' => $token]);
        $clientName = $resetRequest->user->name;
        $waMessage = "Halo *{$clientName}*,\n\n"
            ."Petugas Dokumen *PRasta Solusi Indonesia (IzinYou)* telah memproses permintaan lupa password Anda.\n\n"
            ."Silakan buka tautan berikut untuk membuat password baru (berlaku 24 jam):\n"
            ."{$resetUrl}\n\n"
            ."Jika Anda tidak merasa meminta reset password, abaikan pesan ini.\n\nTerima kasih.";

        WhatsAppService::sendMessage($resetRequest->phone, $waMessage);

        $waPhone = WhatsAppService::formatPhoneNumber($resetRequest->phone);
        $waMeUrl = 'https://wa.me/'.$waPhone.'?text='.rawurlencode($waMessage);

        return back()
            ->with('success', "Link perubahan password untuk {$clientName} ({$resetRequest->phone}) berhasil dibuat dan dikirim.")
            ->with('wa_reset_link', $resetUrl)
            ->with('wa_me_url', $waMeUrl)
            ->with('wa_target_name', $clientName);
    }

    /**
     * Tolak permintaan reset password dengan catatan opsional.
     */
    public function rejectPasswordResetRequest(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $resetRequest = PasswordResetRequest::findOrFail($id);
        $resetRequest->forceFill([
            'token' => null,
            'status' => PasswordResetRequest::STATUS_REJECTED,
            'handled_by' => $request->user()->id,
            'note' => ! empty($validated['note']) ? trim($validated['note']) : 'Permintaan reset password ditolak oleh petugas.',
        ])->save();

        return back()->with('success', "Permintaan reset password untuk nomor {$resetRequest->phone} telah ditolak.");
    }
}
