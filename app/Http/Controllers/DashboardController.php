<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ClientDocument;
use App\Models\FreeConsultation;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Services\OrderProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Redirect general /dashboard to specific role dashboard.
     */
    public function index(): RedirectResponse
    {
        $user = Auth::user();

        if ($user->isKlien() && ! $user->isAccountApproved()) {
            $isRejected = $user->isAccountRejected();
            $userId = $user->id;
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            if ($isRejected) {
                request()->session()->put('rejected_user_id', $userId);

                return redirect()->route('verification.rejected');
            }

            request()->session()->put('pending_verification_user_id', $userId);

            return redirect()->route('verification.pending');
        }

        return redirect()->route($user->getDashboardRoute());
    }

    /**
     * Dashboard untuk Administrator / Direktur Utama (RCMS).
     */
    public function adminDashboard(Request $request): View
    {
        $user = Auth::user();
        $searchQuery = trim((string) $request->get('q', ''));

        // 1. STATISTIK RINGKASAN REAL-TIME DARI DATABASE
        $totalOrders = Order::count();
        $activeOrders = Order::whereIn('status', ['pending', 'processing', 'verified'])->count();
        $completedOrders = Order::where('status', 'completed')->count();

        $totalClients = User::where('role', 'klien')->count();
        $verifiedClients = User::where('role', 'klien')->whereNotNull('email_verified_at')->count();
        $companyClients = User::where('role', 'klien')->whereNotNull('company_name')->where('company_name', '!=', '')->count();

        $pendingDocs = ClientDocument::whereIn('status', ['uploaded', 'pending'])->count();
        $pendingConsultations = FreeConsultation::whereIn('status', ['pending', 'open'])->count();
        $totalPendingReview = $pendingDocs + $pendingConsultations;

        $totalProjectValue = (float) Order::where('status', '!=', 'cancelled')->sum('total_cost');
        $completedProjectValue = (float) Order::where('status', 'completed')->sum('total_cost');
        $activeProjectValue = (float) Order::whereIn('status', ['processing', 'verified'])->sum('total_cost');
        $totalRevenue = (float) Order::whereIn('status', ['processing', 'completed', 'verified'])->sum('total_cost');

        $stats = [
            'totalOrders' => $totalOrders,
            'activeOrders' => $activeOrders,
            'completedOrders' => $completedOrders,
            'totalClients' => $totalClients,
            'verifiedClients' => $verifiedClients,
            'companyClients' => $companyClients,
            'pendingDocs' => $pendingDocs,
            'pendingConsultations' => $pendingConsultations,
            'totalPendingReview' => $totalPendingReview,
            'totalProjectValue' => $totalProjectValue,
            'completedProjectValue' => $completedProjectValue,
            'activeProjectValue' => $activeProjectValue,
            'totalRevenue' => $totalRevenue,
            'totalServices' => Service::count(),
            'totalCategories' => Category::count(),
            'totalStaff' => User::whereIn('role', ['marketing', 'legal', 'finance', 'officer', 'konsultan', 'petugas'])->count(),
        ];

        // 2. DATA LAYANAN POPULER / DISTRIBUSI KATEGORI SECARA AKTUAL
        $categoryDist = DB::table('categories')
            ->leftJoin('services', 'categories.id', '=', 'services.category_id')
            ->leftJoin('orders', 'services.id', '=', 'orders.service_id')
            ->select(
                'categories.id',
                'categories.name',
                DB::raw('COUNT(orders.id) as orders_count')
            )
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('orders_count')
            ->get();

        $chartLabels = [];
        $chartValues = [];
        $popularCategories = [];
        $palette = ['#10b981', '#3b82f6', '#d4af37', '#8b5cf6', '#ec4899', '#f97316', '#06b6d4', '#64748b'];

        $grandOrdersForChart = $categoryDist->sum('orders_count');
        foreach ($categoryDist as $idx => $item) {
            $percentage = $grandOrdersForChart > 0 ? (int) round(($item->orders_count / $grandOrdersForChart) * 100) : 0;
            $color = $palette[$idx % count($palette)];

            $chartLabels[] = $item->name;
            $chartValues[] = (int) $item->orders_count;
            $popularCategories[] = (object) [
                'name' => $item->name,
                'count' => (int) $item->orders_count,
                'percentage' => $percentage,
                'color' => $color,
            ];
        }

        // 3. PESANAN TERBARU REAL DARI DATABASE
        $recentOrders = Order::with(['user', 'service.category', 'latestPayment'])
            ->latest('created_at')
            ->take(10)
            ->get();

        // 4. NOTIFIKASI AKTUAL ADMIN DARI DATABASE
        $notifications = [];

        if ($pendingDocs > 0) {
            $notifications[] = [
                'id' => 'doc-review',
                'title' => "{$pendingDocs} Dokumen Menunggu Review",
                'description' => 'Berkas persyaratan klien baru diunggah dan membutuhkan verifikasi.',
                'time' => 'Operasional',
                'icon' => 'file-check',
                'color' => 'amber',
                'link' => route('officer.documents'),
            ];
        }

        $pendingPaymentsCount = DB::table('payments')->whereIn('status', ['waiting_confirmation', 'pending'])->count();
        if ($pendingPaymentsCount > 0) {
            $notifications[] = [
                'id' => 'payment-verify',
                'title' => "{$pendingPaymentsCount} Transaksi Menunggu Konfirmasi",
                'description' => 'Bukti transfer pembayaran baru perlu diverifikasi tim Finance.',
                'time' => 'Keuangan',
                'icon' => 'credit-card',
                'color' => 'emerald',
                'link' => route('finance.payments'),
            ];
        }

        if ($pendingConsultations > 0) {
            $notifications[] = [
                'id' => 'consultation-reply',
                'title' => "{$pendingConsultations} Konsultasi Menunggu Respons",
                'description' => 'Pertanyaan konsultasi klien baru masuk dan menunggu tanggapan tim Marketing.',
                'time' => 'Layanan Klien',
                'icon' => 'message-square',
                'color' => 'blue',
                'link' => route('marketing.tickets'),
            ];
        }

        $newOrdersCount = Order::where('created_at', '>=', now()->subDays(3))->count();
        if ($newOrdersCount > 0) {
            $notifications[] = [
                'id' => 'new-orders',
                'title' => "{$newOrdersCount} Pengajuan Proyek Baru",
                'description' => 'Pesanan baru masuk dalam 3 hari terakhir.',
                'time' => 'Proyek',
                'icon' => 'activity',
                'color' => 'sky',
                'link' => '#pesanan',
            ];
        }

        // 5. PENCARIAN REAL-TIME KLIEN, NOMOR PESANAN, & LAYANAN
        $searchResults = null;
        if (! empty($searchQuery)) {
            $searchResults = [
                'query' => $searchQuery,
                'orders' => Order::with(['user', 'service.category', 'latestPayment'])
                    ->where('order_number', 'like', "%{$searchQuery}%")
                    ->orWhereHas('user', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%")
                            ->orWhere('company_name', 'like', "%{$searchQuery}%");
                    })
                    ->orWhereHas('service', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%");
                    })
                    ->latest('created_at')
                    ->take(15)
                    ->get(),
                'clients' => User::where('role', 'klien')
                    ->where(function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%")
                            ->orWhere('email', 'like', "%{$searchQuery}%")
                            ->orWhere('company_name', 'like', "%{$searchQuery}%")
                            ->orWhere('phone', 'like', "%{$searchQuery}%");
                    })
                    ->withCount('orders')
                    ->take(10)
                    ->get(),
                'services' => Service::with('category')
                    ->where('name', 'like', "%{$searchQuery}%")
                    ->orWhere('description', 'like', "%{$searchQuery}%")
                    ->orWhereHas('category', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', "%{$searchQuery}%");
                    })
                    ->take(10)
                    ->get(),
            ];
        }

        // 6. DATA SECTION OPERASIONAL UNTUK ANCHOR LINKS (#klien, #dokumen, #tracking, #transaksi)
        $clientsList = User::where('role', 'klien')->withCount('orders')->latest('created_at')->take(10)->get();
        $pendingDocsList = ClientDocument::with(['order.user', 'order.service'])
            ->whereIn('status', ['uploaded', 'pending'])
            ->latest('created_at')
            ->take(10)
            ->get();
        $trackingOrdersList = Order::with(['user', 'service'])
            ->whereIn('status', ['processing', 'verified'])
            ->latest('updated_at')
            ->take(10)
            ->get();
        $recentPaymentsList = DB::table('payments')
            ->leftJoin('orders', 'payments.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->select('payments.*', 'orders.order_number', 'users.name as client_name', 'users.company_name')
            ->latest('payments.created_at')
            ->take(10)
            ->get();

        return view('admin.dashboard', compact(
            'user',
            'stats',
            'chartLabels',
            'chartValues',
            'popularCategories',
            'recentOrders',
            'notifications',
            'searchQuery',
            'searchResults',
            'clientsList',
            'pendingDocsList',
            'trackingOrdersList',
            'recentPaymentsList'
        ));
    }

    /**
     * Dashboard untuk Klien.
     */
    public function klienDashboard(Request $request, OrderProgressService $progressService): View
    {
        $user = Auth::user();

        $myOrders = Order::with(['service.category', 'invoice', 'latestPayment', 'trackings', 'documents.requirement', 'review', 'serviceResult.issuer'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        // Kumpulkan pesanan yang telah memiliki hasil layanan resmi diterbitkan (issued / revised)
        $issuedResultOrders = $myOrders->filter(function (Order $order): bool {
            return $order->serviceResult && in_array($order->serviceResult->status, ['issued', 'revised'], true);
        })->values();

        // Saring pesanan untuk Modul Pelacakan Progres Proyek & Sertifikasi:
        // Pesanan/proyek yang dibatalkan atau status pembayarannya "Dibatalkan"
        // (seperti Surat Keterangan Impor BPOM yang sudah dibatalkan) otomatis disaring
        // dan TIDAK DITAMPILKAN di data pelacakan progres maupun dropdown pilihan proyek.
        $trackableOrders = $myOrders->reject(function (Order $order): bool {
            if ($order->status === 'cancelled') {
                return true;
            }

            $paymentMeta = $order->paymentStatusMeta();
            if (($paymentMeta['code'] ?? '') === 'cancelled' || strtolower((string) ($paymentMeta['label'] ?? '')) === 'dibatalkan') {
                return true;
            }

            if ($order->invoice && strtolower((string) $order->invoice->payment_status) === 'cancelled') {
                return true;
            }

            return false;
        })->values();

        $selectedOrderId = $request->query('order_id');
        $activeOrder = $selectedOrderId
            ? ($trackableOrders->firstWhere('id', (int) $selectedOrderId) ?: $trackableOrders->first())
            : $trackableOrders->first();

        // Pastikan activeOrder hanya merujuk pada pesanan yang valid untuk dilacak
        if ($activeOrder && ! $trackableOrders->contains('id', $activeOrder->id)) {
            $activeOrder = $trackableOrders->first();
        }

        $myTrackings = $activeOrder ? $activeOrder->trackings : collect();
        $timeline = $activeOrder ? $progressService->buildTimeline($activeOrder) : [];

        $myDocuments = ClientDocument::with(['order', 'requirement', 'versions'])
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id))
            ->latest()
            ->get();

        $myConsultations = FreeConsultation::where('user_id', $user->id)
            ->latest()
            ->get();

        $stats = [
            'ordersCount' => $myOrders->count(),
            'approvedDocsCount' => $myDocuments->where('status', 'approved')->count(),
            'pendingDocsCount' => $myDocuments->where('status', 'uploaded')->count(),
            'revisionDocsCount' => $myDocuments->where('status', 'rejected')->count(),
            'consultationsCount' => $myConsultations->count(),
            'consultationsPendingCount' => $myConsultations->where('status', 'pending')->count(),
            'consultationsRespondedCount' => $myConsultations->where('status', 'responded')->count(),
            'issuedResultsCount' => $issuedResultOrders->count(),
        ];

        return view('klien.dashboard', compact(
            'user',
            'stats',
            'myOrders',
            'trackableOrders',
            'activeOrder',
            'myTrackings',
            'timeline',
            'myDocuments',
            'issuedResultOrders'
        ));
    }

    /**
     * Halaman terpisah Konsultasi Perizinan Klien (pengajuan baru, riwayat, status, & tanggapan tim).
     */
    public function klienConsultations(): View
    {
        $user = Auth::user();
        $myConsultations = FreeConsultation::where('user_id', $user->id)
            ->latest()
            ->get();

        $consultationStats = [
            'total' => $myConsultations->count(),
            'pending' => $myConsultations->where('status', 'pending')->count(),
            'responded' => $myConsultations->where('status', 'responded')->count(),
        ];

        return view('klien.consultations', compact('user', 'myConsultations', 'consultationStats'));
    }

    /**
     * Klien mengajukan konsultasi baru.
     */
    public function submitConsultation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:150',
            'message' => 'required|string|max:2000',
        ]);

        $user = Auth::user();

        FreeConsultation::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'subject' => trim($validated['subject']),
            'message' => trim($validated['message']),
            'status' => 'pending',
        ]);

        return back()->with('success', 'Pertanyaan konsultasi berhasil diajukan. Tim konsultan kami akan segera merespons.');
    }
}
