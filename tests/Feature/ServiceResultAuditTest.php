<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientDocument;
use App\Models\Order;
use App\Models\ProjectTracking;
use App\Models\Service;
use App\Models\ServiceRequirement;
use App\Models\ServiceResult;
use App\Models\User;
use App\Services\OrderProgressService;
use App\Services\SecureDocumentStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceResultAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $klienA;
    private User $klienB;
    private User $officer;
    private User $legal;
    private User $admin;
    private User $finance;
    private User $marketing;

    private Service $service;
    private ServiceRequirement $mandatoryReq;
    private Order $orderA;
    private Order $orderB;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        // Buat user sesuai role yang ada di sistem
        $this->klienA = User::factory()->create([
            'role' => 'klien',
            'email' => 'klienA@mitra.co.id',
            'name' => 'Klien Mitra A',
        ]);

        $this->klienB = User::factory()->create([
            'role' => 'klien',
            'email' => 'klienB@mitra.co.id',
            'name' => 'Klien Mitra B',
        ]);

        $this->officer = User::factory()->create([
            'role' => 'officer',
            'email' => 'officer@izinyou.com',
            'name' => 'Officer Perizinan',
        ]);

        $this->legal = User::factory()->create([
            'role' => 'legal',
            'email' => 'legal@izinyou.com',
            'name' => 'Legal Specialist',
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'email' => 'admin@izinyou.com',
            'name' => 'Administrator',
        ]);

        $this->finance = User::factory()->create([
            'role' => 'finance',
            'email' => 'finance@izinyou.com',
            'name' => 'Finance Staff',
        ]);

        $this->marketing = User::factory()->create([
            'role' => 'marketing',
            'email' => 'marketing@izinyou.com',
            'name' => 'Marketing Staff',
        ]);

        $category = Category::create([
            'name' => 'Perizinan Usaha',
            'slug' => 'perizinan-usaha',
            'icon' => 'briefcase',
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Sertifikat Standar KBLI',
            'slug' => 'sertifikat-standar-kbli',
            'price' => 5000000,
            'is_active' => true,
        ]);

        $this->mandatoryReq = ServiceRequirement::create([
            'service_id' => $this->service->id,
            'document_name' => 'NIB & Izin Lokasi',
            'document_type' => 'Legalitas Perusahaan',
            'is_mandatory' => true,
        ]);

        $this->orderA = Order::create([
            'order_number' => 'ORD-TEST-001',
            'user_id' => $this->klienA->id,
            'service_id' => $this->service->id,
            'status' => 'processing',
            'current_stage' => 'Proses Pengerjaan',
            'progress_percentage' => 70,
            'total_cost' => 5000000,
        ]);

        $this->orderB = Order::create([
            'order_number' => 'ORD-TEST-002',
            'user_id' => $this->klienB->id,
            'service_id' => $this->service->id,
            'status' => 'processing',
            'current_stage' => 'Proses Pengerjaan',
            'progress_percentage' => 70,
            'total_cost' => 5000000,
        ]);
    }

    /**
     * AUDIT 1: Database - Relasi service_results dengan Order & User.
     */
    public function test_service_results_database_crud_and_relationships(): void
    {
        $result = ServiceResult::create([
            'order_id' => $this->orderA->id,
            'result_title' => 'Sertifikat Standar Operasional',
            'result_type' => 'Sertifikat Resmi',
            'result_number' => 'SK-001/2026',
            'status' => 'draft',
            'notes' => 'Catatan draft awal',
        ]);

        $this->assertDatabaseHas('service_results', [
            'id' => $result->id,
            'order_id' => $this->orderA->id,
            'result_title' => 'Sertifikat Standar Operasional',
            'status' => 'draft',
        ]);

        $this->assertInstanceOf(Order::class, $result->order);
        $this->assertEquals($this->orderA->id, $result->order->id);

        $this->orderA->load('serviceResult');
        $this->assertNotNull($this->orderA->serviceResult);
        $this->assertEquals($result->id, $this->orderA->serviceResult->id);
    }

    /**
     * AUDIT 2: RBAC - User tanpa wewenang diblokir (403/redirect).
     */
    public function test_unauthorized_users_cannot_access_internal_service_result_management(): void
    {
        // 1. Guest diarahkan ke login
        $resGuest = $this->get(route('officer.projects.results.show', $this->orderA->id));
        $resGuest->assertRedirect(route('login'));

        // 2. Klien ditolak dan dialihkan ke dashboard klien dengan pesan error RBAC
        $resKlien = $this->actingAs($this->klienA)->get(route('officer.projects.results.show', $this->orderA->id));
        $resKlien->assertRedirect(route('klien.dashboard'));
        $resKlien->assertSessionHas('error');

        // 3. Finance ditolak dan dialihkan ke dashboard finance dengan pesan error RBAC
        $resFinance = $this->actingAs($this->finance)->get(route('officer.projects.results.show', $this->orderA->id));
        $resFinance->assertRedirect(route('finance.dashboard'));
        $resFinance->assertSessionHas('error');

        // 4. Marketing ditolak dan dialihkan ke dashboard marketing dengan pesan error RBAC
        $resMarketing = $this->actingAs($this->marketing)->get(route('officer.projects.results.show', $this->orderA->id));
        $resMarketing->assertRedirect(route('marketing.dashboard'));
        $resMarketing->assertSessionHas('error');

        // 5. Officer, Legal, Admin BERHASIL (200)
        $this->actingAs($this->officer)->get(route('officer.projects.results.show', $this->orderA->id))->assertOk();
        $this->actingAs($this->legal)->get(route('officer.projects.results.show', $this->orderA->id))->assertOk();
        $this->actingAs($this->admin)->get(route('officer.projects.results.show', $this->orderA->id))->assertOk();
    }

    /**
     * AUDIT 2b: Officer dapat menyimpan Draft meskipun dokumen klien belum diverifikasi.
     */
    public function test_authorized_user_can_create_draft_when_documents_not_yet_approved(): void
    {
        $this->assertFalse($this->orderA->areDocumentsApproved());

        $response = $this->actingAs($this->officer)->post(route('officer.projects.results.store', $this->orderA->id), [
            'result_title' => 'Draft Izin Operasional',
            'result_type' => 'Izin Operasional',
            'result_number' => 'SK-DRAFT-01',
            'status' => 'draft',
            'notes' => 'Sedang disusun internal',
        ]);

        $response->assertRedirect(route('officer.projects.results.show', $this->orderA->id));
        $this->assertDatabaseHas('service_results', [
            'order_id' => $this->orderA->id,
            'result_title' => 'Draft Izin Operasional',
            'status' => 'draft',
        ]);
    }

    /**
     * AUDIT 2c: Menerbitkan hasil (issued) DITOLAK jika dokumen persyaratan klien belum approved.
     */
    public function test_cannot_issue_result_if_documents_are_not_approved(): void
    {
        $file = UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->officer)->post(route('officer.projects.results.store', $this->orderA->id), [
            'result_title' => 'Izin Resmi Diterbitkan',
            'status' => 'issued',
            'file_result' => $file,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('service_results', [
            'order_id' => $this->orderA->id,
            'status' => 'issued',
        ]);
    }

    /**
     * AUDIT 2d & 4: Penerbitan berhasil saat dokumen approved, issued_by & issued_at tersimpan, file disimpan di vault aman.
     */
    public function test_can_issue_result_when_documents_approved_and_records_audit_trail(): void
    {
        // Setujui dokumen persyaratan wajib
        ClientDocument::create([
            'order_id' => $this->orderA->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'approved',
        ]);

        $this->assertTrue($this->orderA->areDocumentsApproved());

        $file = UploadedFile::fake()->create('sertifikat_resmi.pdf', 500, 'application/pdf');

        $response = $this->actingAs($this->officer)->post(route('officer.projects.results.store', $this->orderA->id), [
            'result_title' => 'Sertifikat Standar Usaha & SLO',
            'result_type' => 'Sertifikat Resmi',
            'result_number' => 'SK-IZIN-2026-999',
            'result_description' => 'Telah diverifikasi instansi resmi.',
            'status' => 'issued',
            'file_result' => $file,
        ]);

        $response->assertRedirect(route('officer.projects.results.show', $this->orderA->id));

        $result = ServiceResult::where('order_id', $this->orderA->id)->first();
        $this->assertNotNull($result);
        $this->assertEquals('issued', $result->status);
        $this->assertEquals($this->officer->id, $result->issued_by);
        $this->assertNotNull($result->issued_at);
        $this->assertNotEmpty($result->file_path);
        $this->assertEquals('application/pdf', $result->mime_type);

        // Verifikasi file ada di non-public vault (disk local)
        Storage::disk('local')->assertExists($result->file_path);

        // Verifikasi pelacakan tracking terintegrasi (Stage 6, 100%, completed)
        $this->orderA->refresh();
        $this->assertEquals(100, $this->orderA->progress_percentage);
        $this->assertEquals('Hasil Layanan Diterbitkan', $this->orderA->current_stage);
        $this->assertEquals('completed', $this->orderA->status);

        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->orderA->id,
            'stage_code' => 'completed',
            'stage_order' => 6,
            'stage_name' => 'Hasil Layanan Diterbitkan',
            'status' => 'completed',
            'progress_percentage' => 100,
        ]);
    }

    /**
     * AUDIT 3: Pelanggan hanya dapat melihat & mengunduh hasil miliknya yang berstatus issued.
     */
    public function test_customer_can_download_own_issued_result(): void
    {
        $fakeFileContent = '%PDF-1.4 test document content';
        $storedPath = 'service_results/' . $this->orderA->id . '/test_doc.pdf';
        Storage::disk('local')->put($storedPath, $fakeFileContent);

        $resultA = ServiceResult::create([
            'order_id' => $this->orderA->id,
            'result_title' => 'Sertifikat KBLI Klien A',
            'result_number' => 'SK-A-01',
            'file_path' => $storedPath,
            'original_filename' => 'Sertifikat_Klien_A.pdf',
            'mime_type' => 'application/pdf',
            'status' => 'issued',
            'issued_by' => $this->officer->id,
            'issued_at' => now(),
        ]);

        // Klien A mengunduh hasil miliknya sendiri -> 200 OK
        $response = $this->actingAs($this->klienA)->get(route('klien.orders.results.download', [
            'order' => $this->orderA->id,
            'result' => $resultA->id,
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Disposition');
    }

    /**
     * AUDIT 3b (IDOR Defense): Pelanggan TIDAK DAPAT mengunduh hasil milik pelanggan lain.
     */
    public function test_customer_cannot_download_other_customer_result_idor_defense(): void
    {
        $storedPath = 'service_results/' . $this->orderA->id . '/test_doc.pdf';
        Storage::disk('local')->put($storedPath, '%PDF-1.4 test');

        $resultA = ServiceResult::create([
            'order_id' => $this->orderA->id,
            'result_title' => 'Sertifikat KBLI Klien A',
            'file_path' => $storedPath,
            'status' => 'issued',
            'issued_by' => $this->officer->id,
            'issued_at' => now(),
        ]);

        // Klien B mencoba mengakses order A & result A -> Ditolak 403
        $response = $this->actingAs($this->klienB)->get(route('klien.orders.results.download', [
            'order' => $this->orderA->id,
            'result' => $resultA->id,
        ]));

        $response->assertStatus(403);

        // Klien B mencoba request order B miliknya tapi dipasangkan dengan result A milik orang lain -> Ditolak 404
        $responseCross = $this->actingAs($this->klienB)->get(route('klien.orders.results.download', [
            'order' => $this->orderB->id,
            'result' => $resultA->id,
        ]));

        $responseCross->assertStatus(404);
    }

    /**
     * AUDIT 3c: Hasil yang masih DRAFT tidak dapat diunduh oleh pelanggan.
     */
    public function test_customer_cannot_download_draft_result(): void
    {
        $storedPath = 'service_results/' . $this->orderA->id . '/draft_doc.pdf';
        Storage::disk('local')->put($storedPath, '%PDF-1.4 draft');

        $draftResult = ServiceResult::create([
            'order_id' => $this->orderA->id,
            'result_title' => 'Draft Belum Terbit',
            'file_path' => $storedPath,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($this->klienA)->get(route('klien.orders.results.download', [
            'order' => $this->orderA->id,
            'result' => $draftResult->id,
        ]));

        $response->assertStatus(403);
    }

    /**
     * AUDIT 4: Validasi ekstensi & ukuran file.
     */
    public function test_file_extension_and_size_validation(): void
    {
        // 1. Ekstensi tidak diizinkan (.exe)
        $exeFile = UploadedFile::fake()->create('malicious.exe', 100);
        $resExe = $this->actingAs($this->officer)->post(route('officer.projects.results.store', $this->orderA->id), [
            'result_title' => 'Coba Unggah File Terlarang',
            'status' => 'draft',
            'file_result' => $exeFile,
        ]);
        $resExe->assertSessionHasErrors('file_result');

        // 2. Ukuran file melebihi 10 MB (11 MB)
        $hugeFile = UploadedFile::fake()->create('huge.pdf', 11500, 'application/pdf');
        $resHuge = $this->actingAs($this->officer)->post(route('officer.projects.results.store', $this->orderA->id), [
            'result_title' => 'Coba File Terlalu Besar',
            'status' => 'draft',
            'file_result' => $hugeFile,
        ]);
        $resHuge->assertSessionHasErrors('file_result');
    }

    /**
     * AUDIT 5 & 6: Notifikasi & Informasi di Dashboard Pelanggan saat hasil terbit.
     */
    public function test_client_dashboard_displays_issued_result_notification(): void
    {
        ServiceResult::create([
            'order_id' => $this->orderA->id,
            'result_title' => 'Nomor Induk Berusaha (NIB) & SLO',
            'result_number' => 'SK-NIB-2026-001',
            'status' => 'issued',
            'issued_by' => $this->officer->id,
            'issued_at' => now(),
        ]);

        $response = $this->actingAs($this->klienA)->get(route('klien.dashboard'));
        $response->assertOk();

        // Teks notifikasi sesuai instruksi user
        $response->assertSee('Hasil layanan untuk pesanan ' . $this->orderA->order_number . ' telah diterbitkan dan dapat diunduh.');
        $response->assertSee('Nomor Induk Berusaha (NIB) & SLO');
        $response->assertSee('Unduh Hasil');
    }

    /**
     * AUDIT 7: Pemisahan Kewenangan - Legal TIDAK DAPAT menerbitkan hasil langsung ke Pelanggan.
     * Alur: LEGAL -> DOKUMEN -> PELANGGAN.
     */
    public function test_legal_cannot_issue_result_directly_to_customer(): void
    {
        // Setujui dokumen persyaratan agar syarat approved terpenuhi
        ClientDocument::create([
            'order_id' => $this->orderA->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'approved',
        ]);

        $file = UploadedFile::fake()->create('sk_menteri.pdf', 500, 'application/pdf');

        // Legal mencoba langsung menerbitkan ke status 'issued'
        $response = $this->actingAs($this->legal)->post(route('officer.projects.results.store', $this->orderA->id), [
            'result_title' => 'SK Menteri dari Instansi',
            'status' => 'issued',
            'file_result' => $file,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('service_results', [
            'order_id' => $this->orderA->id,
            'status' => 'issued',
        ]);
    }

    /**
     * AUDIT 7b: Legal mengunggah hasil dari instansi dan menyerahkannya ke Document Officer (Draft / Stage 5).
     */
    public function test_legal_hands_over_result_to_document_officer_and_records_stage_5(): void
    {
        ClientDocument::create([
            'order_id' => $this->orderA->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'approved',
        ]);

        $file = UploadedFile::fake()->create('sk_menteri.pdf', 500, 'application/pdf');

        // Legal mengunggah dan menyimpan status draft (menyerahkan ke Document Officer)
        $response = $this->actingAs($this->legal)->post(route('officer.projects.results.store', $this->orderA->id), [
            'result_title' => 'SK Menteri Kesehatan RI',
            'result_number' => 'SK-MENKES-2026-001',
            'status' => 'draft',
            'file_result' => $file,
            'notes' => 'Hasil resmi diterima dari kementerian, diserahkan ke Document Officer untuk diteruskan ke Pelanggan.',
        ]);

        $response->assertRedirect(route('officer.projects.results.show', $this->orderA->id));
        $response->assertSessionHas('success');

        // Status di database adalah draft (belum dapat diunduh pelanggan)
        $this->assertDatabaseHas('service_results', [
            'order_id' => $this->orderA->id,
            'result_title' => 'SK Menteri Kesehatan RI',
            'status' => 'draft',
        ]);

        // Linimasa tracking mencatat Stage 5 (85%) penyerahan ke Dokumen
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->orderA->id,
            'stage_code' => 'awaiting_approval',
            'stage_order' => 5,
            'progress_percentage' => 85,
        ]);
    }

    /**
     * AUDIT 7c: Document Officer menerima hasil dari Legal lalu meneruskan dan menerbitkan resmi ke Pelanggan (Stage 6).
     */
    public function test_document_officer_forwards_and_issues_result_to_customer(): void
    {
        ClientDocument::create([
            'order_id' => $this->orderA->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'approved',
        ]);

        $storedPath = 'service_results/' . $this->orderA->id . '/sk_menteri.pdf';
        Storage::disk('local')->put($storedPath, '%PDF-1.4 official');

        $result = ServiceResult::create([
            'order_id' => $this->orderA->id,
            'result_title' => 'SK Menteri Kesehatan RI',
            'result_number' => 'SK-MENKES-2026-001',
            'file_path' => $storedPath,
            'original_filename' => 'sk_menteri.pdf',
            'status' => 'draft',
        ]);

        // Document Officer memvalidasi dan menerbitkan status 'issued'
        $response = $this->actingAs($this->officer)->post(route('officer.projects.results.store', $this->orderA->id), [
            'result_title' => 'SK Menteri Kesehatan RI',
            'result_number' => 'SK-MENKES-2026-001',
            'status' => 'issued',
        ]);

        $response->assertRedirect(route('officer.projects.results.show', $this->orderA->id));

        $result->refresh();
        $this->assertEquals('issued', $result->status);
        $this->assertEquals($this->officer->id, $result->issued_by);
        $this->assertNotNull($result->issued_at);

        // Pesanan 100% dan Pelanggan sekarang dapat mengunduh
        $this->orderA->refresh();
        $this->assertEquals(100, $this->orderA->progress_percentage);
        $this->assertEquals('completed', $this->orderA->status);

        $downloadRes = $this->actingAs($this->klienA)->get(route('klien.orders.results.download', [
            'order' => $this->orderA->id,
            'result' => $result->id,
        ]));
        $downloadRes->assertOk();
    }

    /**
     * AUDIT 7d: Tim Legal mencatat permintaan revisi dari instansi dan menyampaikannya ke Document Officer.
     */
    public function test_legal_records_rejection_notes_to_document_officer(): void
    {
        $doc = ClientDocument::create([
            'order_id' => $this->orderA->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'uploaded',
        ]);

        $response = $this->actingAs($this->legal)->post(route('legal.document.verify', $doc->id), [
            'status' => 'rejected',
            'notes' => 'Kementerian meminta lampiran denah lokasi usaha diperjelas.',
        ]);

        $response->assertSessionHas('success');

        $doc->refresh();
        $this->assertEquals('rejected', $doc->status);
        $this->assertStringContainsString('[Catatan Instansi via Legal ke Dokumen]', $doc->notes);

        // Tracking mencatat informasi evaluasi disampaikan ke Document Officer
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->orderA->id,
            'stage_code' => 'in_progress',
        ]);
    }

    /**
     * AUDIT 8: Halaman Document Officer berjudul "Pembaruan Dokumen Hasil Layanan"
     * dan berfungsi khusus menerima hasil dari Legal & meneruskan ke Pelanggan.
     */
    public function test_officer_page_displays_pembaruan_dokumen_hasil_layanan(): void
    {
        // Pasang hasil yang dikirim Legal
        ServiceResult::create([
            'order_id' => $this->orderA->id,
            'result_title' => 'Sertifikat Kemenkes dari Legal',
            'result_number' => 'SK-LEG-001',
            'file_path' => 'service_results/1/sk.pdf',
            'original_filename' => 'sk.pdf',
            'status' => 'draft',
            'notes' => 'Catatan dari Legal untuk Dokumen',
        ]);

        $response = $this->actingAs($this->officer)->get(route('officer.projects.results.show', $this->orderA->id));
        $response->assertOk();

        // Judul halaman & formulir khusus Officer
        $response->assertSee('Pembaruan Dokumen Hasil Layanan');
        $response->assertSee('Penerimaan &amp; Penerusan ke Pelanggan', false);
        $response->assertSee('Hasil Resmi yang Dikirimkan oleh Tim Legal');
        $response->assertSee('Sertifikat Kemenkes dari Legal');
        $response->assertSee('Teruskan &amp; Terbitkan Resmi ke Pelanggan', false);
        $response->assertSee('Simpan Pembaruan Dokumen Hasil');
    }

    /**
     * AUDIT 8b: Halaman Legal berjudul "Formulir Penerbitan Dokumen Hasil Layanan"
     * dan menampilkan berkas persyaratan yang lolos validasi Dokumen serta tombol kirim ke Dokumen.
     */
    public function test_legal_page_displays_formulir_penerbitan_dokumen_hasil_layanan(): void
    {
        ClientDocument::create([
            'order_id' => $this->orderA->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->legal)->get(route('officer.projects.results.show', $this->orderA->id));
        $response->assertOk();

        // Judul halaman & formulir khusus Legal
        $response->assertSee('Formulir Penerbitan Dokumen Hasil Layanan');
        $response->assertSee('Proses Instansi Pemerintah &amp; Penyerahan ke Dokumen', false);
        $response->assertSee('Berkas Persyaratan yang Telah Lolos Validasi Bagian Dokumen');
        $response->assertSee('Lolos Validasi Dokumen');
        $response->assertSee('Kirim Hasil Resmi ke Bagian Dokumen');
    }

    /**
     * AUDIT 8c: Tim Legal dapat mencatat permintaan revisi / penolakan instansi dan menyampaikannya ke Bagian Dokumen.
     */
    public function test_legal_can_submit_revision_requested_from_government_to_document_officer(): void
    {
        $response = $this->actingAs($this->legal)->post(route('officer.projects.results.store', $this->orderA->id), [
            'gov_decision' => 'revision_requested',
            'result_title' => 'Permohonan SK Kemenkes',
            'notes' => 'Kementerian Kesehatan menolak layout gudang karena belum memenuhi standar suhu dingin (cold chain).',
            'status' => 'draft',
        ]);

        $response->assertRedirect(route('officer.projects.results.show', $this->orderA->id));
        $response->assertSessionHas('success');

        $result = ServiceResult::where('order_id', $this->orderA->id)->first();
        $this->assertNotNull($result);
        $this->assertStringContainsString('[Catatan Instansi via Legal ke Dokumen]', $result->notes);
        $this->assertStringContainsString('Kementerian Kesehatan menolak layout gudang', $result->notes);

        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->orderA->id,
            'stage_code' => 'in_progress',
        ]);
    }

    /**
     * AUDIT 8d: Officer tidak dapat menggunakan status "Issued" jika berkas hasil belum ada (masih Draft / Menunggu Hasil).
     */
    public function test_cannot_use_issued_status_when_result_file_missing(): void
    {
        ClientDocument::create([
            'order_id' => $this->orderA->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->officer)->post(route('officer.projects.results.store', $this->orderA->id), [
            'result_title' => 'Sertifikat Tanpa Berkas Resmi',
            'status' => 'issued',
            // Tidak ada file_result
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('service_results', [
            'order_id' => $this->orderA->id,
            'status' => 'issued',
        ]);
    }

    /**
     * AUDIT 8e: Officer tidak dapat menerbitkan (Issued) jika instansi pemerintah masih meminta revisi.
     */
    public function test_officer_cannot_issue_when_government_revision_is_pending(): void
    {
        ClientDocument::create([
            'order_id' => $this->orderA->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'approved',
        ]);

        ServiceResult::create([
            'order_id' => $this->orderA->id,
            'result_title' => 'Permohonan Sertifikasi',
            'status' => 'draft',
            'notes' => '[Catatan Instansi via Legal ke Dokumen] Kemenkes menolak izin: Denah ruangan perlu direvisi.',
        ]);

        $response = $this->actingAs($this->officer)->post(route('officer.projects.results.store', $this->orderA->id), [
            'result_title' => 'Permohonan Sertifikasi',
            'status' => 'issued',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('service_results', [
            'order_id' => $this->orderA->id,
            'status' => 'issued',
        ]);
    }

    /**
     * AUDIT 8f: Sisi Dokumen menampilkan tombol aksi ke Pelanggan saat status Perlu Revisi.
     */
    public function test_officer_view_shows_revision_action_button_when_revision_needed(): void
    {
        ClientDocument::create([
            'order_id' => $this->orderA->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'rejected',
            'notes' => 'KTP kabur, mohon foto ulang.',
        ]);

        $response = $this->actingAs($this->officer)->get(route('officer.projects.results.show', $this->orderA->id));
        $response->assertOk();

        // Tampilkan kotak peringatan Perlu Revisi dan tombol mengarah ke mekanisme revisi pelanggan
        $response->assertSee('Status: Perlu Revisi Dokumen Persyaratan');
        $response->assertSee('Arahkan Instruksi Revisi ke Pelanggan');
        $response->assertSee(route('officer.documents.client', $this->orderA->user_id));
    }

    /**
     * AUDIT 8g: Sisi Dokumen menampilkan banner dan membuka kunci status Issued saat hasil telah diterima dari Legal.
     */
    public function test_officer_view_enables_issuing_when_result_received_from_legal(): void
    {
        ClientDocument::create([
            'order_id' => $this->orderA->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'approved',
        ]);

        $storedPath = 'service_results/' . $this->orderA->id . '/sk_legal.pdf';
        Storage::disk('local')->put($storedPath, '%PDF-1.4 official');

        ServiceResult::create([
            'order_id' => $this->orderA->id,
            'result_title' => 'Surat Keputusan Resmi Kemenkumham',
            'result_number' => 'AHU-00123-2026',
            'file_path' => $storedPath,
            'original_filename' => 'sk_legal.pdf',
            'status' => 'draft',
            'notes' => 'Hasil resmi diterima dari kementerian.',
        ]);

        $response = $this->actingAs($this->officer)->get(route('officer.projects.results.show', $this->orderA->id));
        $response->assertOk();

        // Banner kesiapan penerusan ke pelanggan
        $response->assertSee('Status: Hasil Diterima dari Legal');
        $response->assertSee('Siap Diteruskan ke Pelanggan');
        $response->assertSee('Hasil resmi telah diterima dari Legal');
    }
}
