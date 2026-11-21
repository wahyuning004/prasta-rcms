<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientDocument;
use App\Models\FreeConsultation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $direktur;
    protected User $klien;
    protected Category $categoryAlkes;
    protected Category $categoryHalal;
    protected Service $serviceIpa;
    protected Service $serviceHalal;
    protected \App\Models\ServiceRequirement $requirement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Administrator Utama',
            'email' => 'admin.utama@izinyou.com',
            'role' => 'admin',
        ]);

        $this->direktur = User::factory()->create([
            'name' => 'Direktur Utama',
            'email' => 'direktur@izinyou.com',
            'role' => 'direktur',
        ]);

        $this->klien = User::factory()->create([
            'name' => 'Budi Santoso',
            'company_name' => 'PT Mitra Medika Farma',
            'email' => 'budi@mitramedika.com',
            'role' => 'klien',
            'email_verified_at' => now(),
        ]);

        $this->categoryAlkes = Category::create([
            'name' => 'Alat Kesehatan',
            'slug' => 'alat-kesehatan',
            'description' => 'Perizinan Alkes Kemenkes RI',
        ]);

        $this->categoryHalal = Category::create([
            'name' => 'Sertifikasi Halal',
            'slug' => 'sertifikasi-halal',
            'description' => 'Sertifikasi BPJPH',
        ]);

        $this->serviceIpa = Service::create([
            'category_id' => $this->categoryAlkes->id,
            'name' => 'Izin Penyalur Alat Kesehatan (IPAK)',
            'slug' => 'izin-penyalur-alkes',
            'description' => 'Pengurusan izin distribusi alkes',
            'price' => 15000000,
            'timeline_estimation' => '14 Hari Kerja',
        ]);

        $this->requirement = \App\Models\ServiceRequirement::create([
            'service_id' => $this->serviceIpa->id,
            'document_name' => 'Dokumen Persyaratan Teknis',
            'document_type' => 'PDF',
            'is_mandatory' => true,
        ]);

        $this->serviceHalal = Service::create([
            'category_id' => $this->categoryHalal->id,
            'name' => 'Sertifikat Halal Reguler',
            'slug' => 'sertifikat-halal-reguler',
            'description' => 'Sertifikasi produk halal',
            'price' => 8000000,
            'timeline_estimation' => '21 Hari Kerja',
        ]);
    }

    /**
     * 1. Hak Akses: Admin dan Direktur dapat mengakses dashboard eksekutif, role klien diblokir.
     */
    public function test_admin_and_direktur_can_access_dashboard_and_client_is_blocked(): void
    {
        // Admin
        $resAdmin = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $resAdmin->assertOk();
        $resAdmin->assertSee('Dashboard Ringkasan Eksekutif');

        // Direktur
        $resDirektur = $this->actingAs($this->direktur)->get(route('admin.dashboard'));
        $resDirektur->assertOk();
        $resDirektur->assertSee('Dashboard Ringkasan Eksekutif');

        // Klien diblokir oleh middleware role:admin,direktur dan diarahkan ke dasbor klien
        $resKlien = $this->actingAs($this->klien)->get(route('admin.dashboard'));
        $resKlien->assertRedirect(route('klien.dashboard'));
        $resKlien->assertSessionHas('error');
    }

    /**
     * 2. Pengajuan & Proyek: Jumlah pengajuan/proyek real-time dari database.
     */
    public function test_dashboard_displays_real_time_orders_count_and_status(): void
    {
        // Buat 3 pesanan dengan berbagai status
        Order::create([
            'order_number' => 'ORD-ADM-001',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceIpa->id,
            'total_cost' => 15000000,
            'status' => 'processing',
            'current_stage' => 'Proses Pengerjaan',
            'progress_percentage' => 70,
        ]);

        Order::create([
            'order_number' => 'ORD-ADM-002',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceHalal->id,
            'total_cost' => 8000000,
            'status' => 'completed',
            'current_stage' => 'Selesai',
            'progress_percentage' => 100,
        ]);

        Order::create([
            'order_number' => 'ORD-ADM-003',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceIpa->id,
            'total_cost' => 15000000,
            'status' => 'pending',
            'current_stage' => 'Pesanan Diterima',
            'progress_percentage' => 15,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();

        // 3 Total, 2 Aktif (processing + pending), 1 Selesai
        $response->assertSee('3');
        $response->assertSee('2 Aktif');
        $response->assertSee('1 Selesai');
    }

    /**
     * 3. Klien Terdaftar: Menampilkan jumlah klien dan status verifikasi aktual.
     */
    public function test_dashboard_displays_actual_registered_clients_count_and_verified_status(): void
    {
        // Buat klien kedua yang belum verifikasi email
        User::factory()->create([
            'name' => 'Dewi Lestari',
            'company_name' => 'CV Sejahtera Farmasi',
            'email' => 'dewi@sejahtera.com',
            'role' => 'klien',
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();

        // Total 2 Klien, 1 Terverifikasi, 2 Perusahaan
        $response->assertSee('Klien Terdaftar');
        $response->assertSee('1 Terverifikasi');
        $response->assertSee('2 Perusahaan');
    }

    /**
     * 4. Menunggu Review: Menghitung berkas dokumen dan konsultasi yang membutuhkan review.
     */
    public function test_dashboard_calculates_pending_reviews_for_documents_and_consultations(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-ADM-REV',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceIpa->id,
            'total_cost' => 15000000,
            'status' => 'processing',
        ]);

        // 2 dokumen menunggu review
        ClientDocument::create([
            'order_id' => $order->id,
            'service_requirement_id' => $this->requirement->id,
            'document_name' => 'Denah Ruangan Kantor & Gudang',
            'file_path' => 'documents/denah.pdf',
            'status' => 'uploaded',
        ]);

        ClientDocument::create([
            'order_id' => $order->id,
            'service_requirement_id' => $this->requirement->id,
            'document_name' => 'Akta Notaris & SK Kemenkumham',
            'file_path' => 'documents/akta.pdf',
            'status' => 'uploaded',
        ]);

        // 1 konsultasi menunggu review
        FreeConsultation::create([
            'user_id' => $this->klien->id,
            'name' => $this->klien->name,
            'email' => $this->klien->email,
            'subject' => 'Konsultasi Sertifikasi Produk Halal',
            'message' => 'Apakah bahan baku hewani impor membutuhkan fatwa MUI?',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();

        // Total 3 Menunggu Review (2 Dokumen, 1 Konsultasi)
        $response->assertSee('Menunggu Review');
        $response->assertSee('2 Dokumen');
        $response->assertSee('1 Konsultasi');
    }

    /**
     * 5. Estimasi Nilai Proyek: Menghitung total nilai estimasi proyek dalam format Rupiah.
     */
    public function test_dashboard_calculates_estimated_project_value_in_rupiah(): void
    {
        Order::create([
            'order_number' => 'ORD-ADM-VAL1',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceIpa->id,
            'total_cost' => 15000000,
            'status' => 'processing',
        ]);

        Order::create([
            'order_number' => 'ORD-ADM-VAL2',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceHalal->id,
            'total_cost' => 8000000,
            'status' => 'completed',
        ]);

        // Total nilai proyek non-cancelled = 23.000.000
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();

        $response->assertSee('Estimasi Nilai Projek');
        $response->assertSee('Rp 23.000.000');
        $response->assertSee('Rp 8.000.000 Selesai');
        $response->assertSee('Rp 15.000.000 Proses');
    }

    /**
     * 6. Layanan Populer: Grafik menggunakan data kategori layanan aktual dari database.
     */
    public function test_dashboard_renders_popular_services_distribution_dynamically(): void
    {
        Order::create([
            'order_number' => 'ORD-ALK-1',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceIpa->id,
            'total_cost' => 15000000,
            'status' => 'processing',
        ]);

        Order::create([
            'order_number' => 'ORD-HAL-1',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceHalal->id,
            'total_cost' => 8000000,
            'status' => 'completed',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();

        // Kategori muncul di chart & legend aktual
        $response->assertSee('Layanan Populer');
        $response->assertSee('Alat Kesehatan');
        $response->assertSee('Sertifikasi Halal');
        $response->assertSee('popularServicesChart');
    }

    /**
     * 7. Pesanan Terbaru: Menampilkan data aktual dari database tanpa data dummy/statis.
     */
    public function test_dashboard_displays_recent_orders_with_actual_database_data(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-REAL-999',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceIpa->id,
            'total_cost' => 15000000,
            'status' => 'processing',
            'current_stage' => 'Proses Pengerjaan',
            'progress_percentage' => 70,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();

        // Nomor pesanan, nama klien, perusahaan, layanan, dan status aktual
        $response->assertSee('ORD-REAL-999');
        $response->assertSee('PT Mitra Medika Farma');
        $response->assertSee('Budi Santoso');
        $response->assertSee('Izin Penyalur Alat Kesehatan (IPAK)');
        $response->assertSee('Dalam Proses (70%)');
        $response->assertSee(route('officer.projects.results.show', $order->id));
    }

    /**
     * 8. Pencarian: Kotak pencarian di atas dashboard dapat mencari klien, nomor pesanan, dan layanan.
     */
    public function test_dashboard_search_box_searches_clients_orders_and_services(): void
    {
        Order::create([
            'order_number' => 'ORD-SEARCH-777',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceIpa->id,
            'total_cost' => 15000000,
            'status' => 'processing',
        ]);

        // Cari nomor pesanan
        $resOrder = $this->actingAs($this->admin)->get(route('admin.dashboard', ['q' => 'ORD-SEARCH-777']));
        $resOrder->assertOk();
        $resOrder->assertSee('Hasil Pencarian untuk:');
        $resOrder->assertSee('ORD-SEARCH-777');

        // Cari nama perusahaan klien
        $resClient = $this->actingAs($this->admin)->get(route('admin.dashboard', ['q' => 'Mitra Medika']));
        $resClient->assertOk();
        $resClient->assertSee('PT Mitra Medika Farma');

        // Cari nama layanan
        $resService = $this->actingAs($this->admin)->get(route('admin.dashboard', ['q' => 'Penyalur']));
        $resService->assertOk();
        $resService->assertSee('Izin Penyalur Alat Kesehatan (IPAK)');
    }

    /**
     * 9. Notifikasi Admin: Mengambil notifikasi aktual dari database.
     */
    public function test_dashboard_notifications_reflect_actual_pending_tasks(): void
    {
        // Buat pembayaran yang menunggu verifikasi
        $order = Order::create([
            'order_number' => 'ORD-NOTIF-01',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceIpa->id,
            'total_cost' => 15000000,
            'status' => 'pending',
        ]);

        Payment::create([
            'order_id' => $order->id,
            'amount' => 15000000,
            'payment_method' => 'Transfer Bank Mandiri',
            'status' => 'waiting_confirmation',
        ]);

        // Buat dokumen yang perlu verifikasi
        ClientDocument::create([
            'order_id' => $order->id,
            'service_requirement_id' => $this->requirement->id,
            'document_name' => 'Dokumen AMDAL / UKL-UPL',
            'file_path' => 'documents/amdal.pdf',
            'status' => 'uploaded',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();

        $response->assertSee('Pemberitahuan Sistem');
        $response->assertSee('Dokumen Menunggu Review');
        $response->assertSee('Transaksi Menunggu Konfirmasi');
    }

    /**
     * 10. Ekspor Laporan: Berfungsi untuk PDF dan Excel dengan data aktual.
     */
    public function test_admin_can_export_project_reports_in_pdf_and_excel(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-EXP-001',
            'user_id' => $this->klien->id,
            'service_id' => $this->serviceIpa->id,
            'total_cost' => 15000000,
            'status' => 'processing',
            'current_stage' => 'Proses Pengerjaan',
            'progress_percentage' => 70,
        ]);

        // Ekspor PDF
        $resPdf = $this->actingAs($this->admin)->get(route('admin.reports.projects.pdf'));
        $resPdf->assertOk();
        $resPdf->assertSee('Rekapitulasi Pengajuan, Proyek &amp; Transaksi', false);
        $resPdf->assertSee('ORD-EXP-001');
        $resPdf->assertSee('PT Mitra Medika Farma');
        $resPdf->assertSee('Izin Penyalur Alat Kesehatan (IPAK)');
        $resPdf->assertSee('Rp 15.000.000');

        // Ekspor Excel (Streamed CSV)
        $resExcel = $this->actingAs($this->admin)->get(route('admin.reports.projects.excel'));
        $resExcel->assertOk();
        $resExcel->assertHeader('Content-Disposition');
        $this->assertStringContainsString('ORD-EXP-001', $resExcel->streamedContent());
        $this->assertStringContainsString('PT Mitra Medika Farma', $resExcel->streamedContent());
    }
}
