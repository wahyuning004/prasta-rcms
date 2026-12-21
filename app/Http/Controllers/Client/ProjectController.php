<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ClientDocument;
use App\Models\DocumentWorkflowLog;
use App\Models\Order;
use App\Services\OrderProgressService;
use App\Services\ServiceRequirementSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProjectController extends Controller
{
    /**
     * Halaman daftar seluruh proyek / pesanan layanan milik pelanggan.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $tab = $request->query('tab', 'all');

        $query = Order::with(['service.category', 'invoice', 'latestPayment', 'trackings', 'documents.requirement', 'serviceResult.issuer'])
            ->where('user_id', $user->id)
            ->latest();

        if ($tab === 'active') {
            $query->whereIn('status', ['pending', 'processing']);
        } elseif ($tab === 'completed') {
            $query->where('status', 'completed');
        } elseif ($tab === 'cancelled') {
            $query->where('status', 'cancelled');
        }

        $orders = $query->paginate(10)->withQueryString();

        // Hitung statistik proyek untuk tab / kartu ringkasan
        $allUserOrders = Order::with(['documents'])
            ->where('user_id', $user->id)
            ->get();

        $stats = [
            'total' => $allUserOrders->count(),
            'active' => $allUserOrders->whereIn('status', ['pending', 'processing'])->count(),
            'completed' => $allUserOrders->where('status', 'completed')->count(),
            'cancelled' => $allUserOrders->where('status', 'cancelled')->count(),
            'docsNeedingRevision' => $allUserOrders->flatMap->documents->where('status', 'rejected')->count(),
            'docsPendingReview' => $allUserOrders->flatMap->documents->where('status', 'uploaded')->count(),
        ];

        return view('klien.projects.index', compact('user', 'orders', 'stats', 'tab'));
    }

    /**
     * Halaman detail pengelolaan proyek, tracking 1-6 lengkap, dan kelola dokumen.
     */
    public function show(
        Order $order,
        ServiceRequirementSyncService $requirementSync,
        OrderProgressService $progressService
    ): View {
        abort_if($order->user_id !== Auth::id(), 403, 'Anda tidak memiliki akses ke proyek ini.');

        $order->load([
            'service.category',
            'items.service',
            'promo',
            'invoice',
            'latestPayment',
            'trackings.updater',
            'trackings.document',
            'documents.versions.uploader',
            'documents.requirement',
            'review',
            'serviceResult.issuer',
        ]);

        $service = $order->resolvedService();
        $requirements = $service ? $requirementSync->ensureForService($service) : collect();
        $docsByRequirement = $order->documents->keyBy('service_requirement_id');

        $mandatoryRequirements = $requirements->where('is_mandatory', true)->values();
        $optionalRequirements = $requirements->where('is_mandatory', false)->values();

        $timeline = $progressService->buildTimeline($order);
        $paymentMeta = $order->paymentStatusMeta();

        // Ringkasan status dokumen proyek ini (terpisah: belum diperiksa, lolos pemeriksaan, tahap legal, perlu revisi)
        $docStats = [
            'total' => $order->documents->count(),
            'approved' => $order->documents->whereIn('status', [ClientDocument::STATUS_APPROVED, ClientDocument::STATUS_VALID])->count(),
            'in_legal' => $order->documents->filter(fn (ClientDocument $d) => $d->isInLegalStage())->count(),
            'pending' => $order->documents->whereIn('status', [ClientDocument::STATUS_UPLOADED, 'pending', ClientDocument::STATUS_MENUNGGU_PEMERIKSAAN, ClientDocument::STATUS_SEDANG_DIPERIKSA])->count(),
            'rejected' => $order->documents->whereIn('status', [ClientDocument::STATUS_REJECTED, ClientDocument::STATUS_PERLU_REVISI, ClientDocument::STATUS_TIDAK_VALID])->count(),
        ];

        return view('klien.projects.show', [
            'user' => Auth::user(),
            'order' => $order,
            'service' => $service,
            'requirements' => $requirements,
            'mandatoryRequirements' => $mandatoryRequirements,
            'optionalRequirements' => $optionalRequirements,
            'docsByRequirement' => $docsByRequirement,
            'timeline' => $timeline,
            'paymentMeta' => $paymentMeta,
            'docStats' => $docStats,
            'serviceResult' => $order->serviceResult,
        ]);
    }

    /**
     * Halaman khusus Riwayat Pembaruan Proyek (linimasa lengkap dan rapi).
     */
    public function timeline(Order $order, OrderProgressService $progressService): View
    {
        abort_if($order->user_id !== Auth::id(), 403, 'Anda tidak memiliki akses ke proyek ini.');

        $order->load([
            'service.category',
            'latestPayment',
            'trackings.updater',
            'trackings.document',
            'serviceResult.issuer',
        ]);

        $trackings = $order->trackings()
            ->with(['updater', 'document'])
            ->orderByDesc('date_recorded')
            ->orderByDesc('id')
            ->get();

        $docLogs = DocumentWorkflowLog::with(['document', 'actor'])
            ->where('order_id', $order->id)
            ->latest()
            ->get();

        $timeline = $progressService->buildTimeline($order);

        return view('klien.projects.timeline', [
            'user' => Auth::user(),
            'order' => $order,
            'service' => $order->resolvedService(),
            'trackings' => $trackings,
            'docLogs' => $docLogs,
            'timeline' => $timeline,
            'serviceResult' => $order->serviceResult,
        ]);
    }

    /**
     * Pintasan navigasi ke tab / anchor dokumen pada detail proyek.
     */
    public function documents(Order $order): RedirectResponse
    {
        abort_if($order->user_id !== Auth::id(), 403, 'Anda tidak memiliki akses ke proyek ini.');

        return redirect()->route('klien.projects.show', $order->id . '#dokumen');
    }

    /**
     * Halaman detail lengkap spesifik untuk satu dokumen persyaratan.
     */
    public function showDocument(Order $order, ClientDocument $document): View
    {
        abort_if($order->user_id !== Auth::id(), 403, 'Anda tidak memiliki akses ke proyek ini.');
        abort_if($document->order_id !== $order->id, 404, 'Dokumen tidak ditemukan pada proyek ini.');

        $document->load(['requirement', 'versions.uploader', 'workflowLogs.actor']);
        $service = $order->resolvedService();

        return view('klien.projects.document_show', [
            'user' => Auth::user(),
            'order' => $order,
            'document' => $document,
            'requirement' => $document->requirement,
            'service' => $service,
        ]);
    }
}
