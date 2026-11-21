<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientDocument;
use App\Models\ClientDocumentVersion;
use App\Models\DocumentWorkflowLog;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Service;
use App\Models\ServiceRequirement;
use App\Models\User;
use App\Services\OrderProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LegalOfficerSeparationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
    private User $officer;
    private User $legal;
    private User $admin;
    private Service $service;
    private ServiceRequirement $mandatoryReq;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->client = User::factory()->create([
            'role' => 'klien',
            'name' => 'Budi Pelanggan',
            'email' => 'budi.client@example.com',
            'company_name' => 'PT Pelanggan Maju',
        ]);

        $this->officer = User::factory()->create([
            'role' => 'officer',
            'name' => 'Rina Dokumen Officer',
            'email' => 'rina.officer@example.com',
        ]);

        $this->legal = User::factory()->create([
            'role' => 'legal',
            'name' => 'Doni Legal Specialist',
            'email' => 'doni.legal@example.com',
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'Super Admin',
            'email' => 'admin@example.com',
        ]);

        $category = Category::create([
            'name' => 'Perizinan Alkes',
            'slug' => 'perizinan-alkes',
            'description' => 'Kategori izin alkes',
        ]);

        $this->service = Service::create([
            'name' => 'Izin Edar Alkes Kemenkes',
            'slug' => 'izin-edar-alkes-kemenkes',
            'price' => 15000000,
            'description' => 'Layanan izin edar alkes resmi kementerian.',
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $this->mandatoryReq = ServiceRequirement::create([
            'service_id' => $this->service->id,
            'document_name' => 'Sertifikat Standar CPAKB',
            'document_type' => 'Berkas Teknis Mutu',
            'is_mandatory' => true,
        ]);

        $this->order = Order::create([
            'order_number' => 'ORD-SEP-001',
            'user_id' => $this->client->id,
            'service_id' => $this->service->id,
            'base_price' => 15000000,
            'discount_amount' => 0,
            'total_cost' => 15000000,
            'status' => 'in_progress',
            'current_stage' => 'Pemeriksaan Dokumen',
            'progress_percentage' => 50,
        ]);
    }

    /**
     * 1. PELANGGAN -> DOKUMEN & OFFICER:
     * Pelanggan mengunggah berkas. Berkas masuk antrean Dokumen & Officer.
     * Legal TIDAK menerima notifikasi langsung pengunggahan dokumen awal.
     */
    public function test_1_client_upload_goes_to_officer_and_not_legal(): void
    {
        $file = UploadedFile::fake()->create('cpakb_v1.pdf', 300, 'application/pdf');

        $response = $this->actingAs($this->client)
            ->post(route('klien.orders.documents.upload', $this->order->id), [
                'service_requirement_id' => $this->mandatoryReq->id,
                'document_file' => $file,
            ]);

        $response->assertRedirect(route('klien.orders.show', $this->order->id));

        $doc = ClientDocument::where('order_id', $this->order->id)->firstOrFail();
        $this->assertEquals('uploaded', $doc->status);
        $this->assertStringContainsString('tim Dokumen & Officer', $doc->notes);

        // Notifikasi terkirim ke Dokumen & Officer
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->officer->id,
            'type' => 'document_uploaded',
        ]);

        // Legal TIDAK menerima notifikasi upload berkas mentah dari pelanggan
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->legal->id,
            'type' => 'document_uploaded',
        ]);

        // Audit Trail mencatat aksi upload oleh Pelanggan
        $this->assertDatabaseHas('document_workflow_logs', [
            'client_document_id' => $doc->id,
            'actor_id' => $this->client->id,
            'actor_role' => 'klien',
            'action' => 'upload',
            'to_status' => 'uploaded',
        ]);
    }

    /**
     * 2. PEMISAHAN AKSES LEGAL:
     * Legal TIDAK DAPAT melihat berkas yang belum divalidasi oleh Dokumen & Officer di antrean kajiannya.
     */
    public function test_2_legal_dashboard_only_shows_documents_forwarded_from_officer(): void
    {
        // Buat dokumen yang baru diunggah pelanggan (status uploaded)
        $unvalidatedDoc = ClientDocument::create([
            'order_id' => $this->order->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => 'Dokumen Belum Divalidasi',
            'file_path' => 'documents/unvalidated.pdf',
            'status' => 'uploaded',
        ]);

        // Legal membuka dashboard
        $response = $this->actingAs($this->legal)->get(route('legal.dashboard'));
        $response->assertOk();

        // Dokumen mentah yang belum divalidasi TIDAK BOLEH tampil di dashboard Legal
        $response->assertDontSee('Dokumen Belum Divalidasi');

        // Setelah divalidasi dan diteruskan oleh Dokumen & Officer
        $unvalidatedDoc->update([
            'status' => ClientDocument::STATUS_DITERUSKAN_KE_LEGAL,
            'forwarded_to_legal_at' => now(),
            'forwarded_to_legal_by' => $this->officer->id,
        ]);

        $responseAfter = $this->actingAs($this->legal)->get(route('legal.dashboard'));
        $responseAfter->assertOk();
        $responseAfter->assertSee('Dokumen Belum Divalidasi');
    }

    /**
     * 3. DOKUMEN & OFFICER MEMERIKSA -> VALID -> DITERUSKAN KE LEGAL:
     * Hanya berkas yang berstatus lolos validasi yang boleh diteruskan ke Legal.
     */
    public function test_3_only_validated_documents_can_be_forwarded_to_legal(): void
    {
        $doc = ClientDocument::create([
            'order_id' => $this->order->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'uploaded',
        ]);

        // Mencoba meneruskan dokumen yang masih uploaded ke Legal -> Ditolak
        $responseFail = $this->actingAs($this->officer)
            ->post(route('officer.documents.forward-legal', $doc->id));
        $responseFail->assertSessionHas('error');
        $this->assertEquals('uploaded', $doc->fresh()->status);

        // Dokumen & Officer memvalidasi dokumen
        $this->actingAs($this->officer)
            ->post(route('officer.documents.verify', $doc->id), [
                'status' => 'approved',
                'notes' => 'Dokumen lengkap dan valid.',
            ]);

        $this->assertEquals('approved', $doc->fresh()->status);

        // Pelanggan mendapat notifikasi validasi dari Dokumen & Officer
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->client->id,
            'type' => 'document_approved',
        ]);

        // Sekarang Dokumen & Officer meneruskan berkas ke Legal
        $responseForward = $this->actingAs($this->officer)
            ->post(route('officer.documents.forward-legal', $doc->id));

        $responseForward->assertSessionHas('success');
        $doc->refresh();
        $this->assertEquals(ClientDocument::STATUS_DITERUSKAN_KE_LEGAL, $doc->status);
        $this->assertNotNull($doc->forwarded_to_legal_at);
        $this->assertEquals($this->officer->id, $doc->forwarded_to_legal_by);

        // Legal menerima notifikasi bahwa berkas valid telah diteruskan
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->legal->id,
            'type' => 'document_forwarded_to_legal',
        ]);

        // Pelanggan menerima notifikasi bahwa dokumen telah diteruskan ke Legal
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->client->id,
            'type' => 'document_forwarded_to_legal_client',
        ]);

        // Audit Trail mencatat penerusan ke Legal
        $this->assertDatabaseHas('document_workflow_logs', [
            'client_document_id' => $doc->id,
            'actor_id' => $this->officer->id,
            'actor_role' => 'officer',
            'action' => 'teruskan_ke_legal',
            'to_status' => ClientDocument::STATUS_DITERUSKAN_KE_LEGAL,
        ]);
    }

    /**
     * 4. LEGAL -> INSTANSI:
     * Legal memproses berkas ke instansi dan mencatat status instansi.
     * Legal TIDAK mengirim notifikasi ke Pelanggan, hanya ke Dokumen & Officer.
     */
    public function test_4_legal_processes_to_instansi_and_notifies_officer_not_client(): void
    {
        $doc = ClientDocument::create([
            'order_id' => $this->order->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => ClientDocument::STATUS_DITERUSKAN_KE_LEGAL,
        ]);

        // Legal memperbarui status: diproses ke instansi
        $response = $this->actingAs($this->legal)
            ->post(route('legal.document.verify', $doc->id), [
                'status' => 'diproses_ke_instansi',
                'notes' => 'Berkas telah diajukan ke portal e-Reg Kemenkes RI nomor registrasi REG-2026-99.',
            ]);

        $response->assertSessionHas('success');
        $doc->refresh();
        $this->assertEquals(ClientDocument::STATUS_DIPROSES_KE_INSTANSI, $doc->status);
        $this->assertEquals('diproses', $doc->instansi_status);

        // Notifikasi ke Dokumen & Officer
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->officer->id,
            'type' => 'legal_instansi_process',
        ]);

        // TIDAK ADA notifikasi ke Pelanggan dari Legal
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->client->id,
            'type' => 'legal_instansi_process',
        ]);
    }

    /**
     * 5. JIKA INSTANSI MENOLAK BERKAS:
     * Alur Wajib: INSTANSI -> LEGAL -> DOKUMEN & OFFICER -> PELANGGAN.
     * Legal mencatat penolakan dari instansi dan menyerahkannya ke Dokumen & Officer.
     * Legal DILARANG mengirim notifikasi/pesan penolakan ke Pelanggan.
     * Dokumen & Officer yang kemudian meneruskan instruksi perbaikan ke Pelanggan.
     */
    public function test_5_instansi_rejection_flow_strictly_through_officer_to_client(): void
    {
        $doc = ClientDocument::create([
            'order_id' => $this->order->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => ClientDocument::STATUS_DIPROSES_KE_INSTANSI,
        ]);

        $instansiNotes = 'Kemenkes mengembalikan berkas: Denah ruangan gudang steril belum mencantumkan ventilasi HEPA Filter.';

        // Langkah A: Legal mencatat penolakan instansi ke sistem
        $responseLegal = $this->actingAs($this->legal)
            ->post(route('legal.document.verify', $doc->id), [
                'status' => 'ditolak_instansi',
                'notes' => $instansiNotes,
            ]);

        $responseLegal->assertSessionHas('success');
        $doc->refresh();
        $this->assertEquals(ClientDocument::STATUS_DITOLAK_INSTANSI, $doc->status);
        $this->assertEquals('ditolak', $doc->instansi_status);
        $this->assertEquals($instansiNotes, $doc->instansi_notes);

        // Notifikasi penolakan instansi masuk ke Dokumen & Officer
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->officer->id,
            'type' => 'legal_gov_revision',
        ]);

        // Legal TIDAK BOLEH mengirim notifikasi revisi ke Pelanggan
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->client->id,
            'type' => 'legal_gov_revision',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->client->id,
            'type' => 'document_revision',
        ]);

        // Langkah B: Dokumen & Officer memeriksa penolakan dan menyampaikan instruksi revisi ke Pelanggan
        $officerInstruction = 'Berdasarkan telaah instansi Kemenkes, mohon unggah ulang denah ruangan yang telah dilengkapi spesifikasi ventilasi HEPA Filter.';
        $responseOfficer = $this->actingAs($this->officer)
            ->post(route('officer.documents.forward-rejection-client', $doc->id), [
                'notes' => $officerInstruction,
            ]);

        $responseOfficer->assertSessionHas('success');
        $doc->refresh();
        $this->assertEquals('rejected', $doc->status); // Status Perlu Revisi untuk Pelanggan
        $this->assertEquals($officerInstruction, $doc->revision_note);

        // Pelanggan SEKARANG menerima notifikasi revisi dari Dokumen & Officer
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->client->id,
            'type' => 'document_revision',
        ]);

        // Audit Trail lengkap mencatat:
        // 1. Legal mencatat hasil instansi
        $this->assertDatabaseHas('document_workflow_logs', [
            'client_document_id' => $doc->id,
            'actor_id' => $this->legal->id,
            'actor_role' => 'legal',
            'action' => 'catat_hasil_instansi',
            'to_status' => ClientDocument::STATUS_DITOLAK_INSTANSI,
        ]);

        // 2. Dokumen & Officer menyampaikan ke Pelanggan
        $this->assertDatabaseHas('document_workflow_logs', [
            'client_document_id' => $doc->id,
            'actor_id' => $this->officer->id,
            'actor_role' => 'officer',
            'action' => 'teruskan_ke_klien',
            'to_status' => 'rejected',
        ]);
    }

    /**
     * 6. PELANGGAN REVISI -> DOKUMEN & OFFICER -> VALIDASI -> LEGAL:
     * Pelanggan mengunggah revisi, kembali ke Dokumen & Officer untuk divalidasi ulang sebelum diteruskan ke Legal.
     */
    public function test_6_client_uploads_revision_reviewed_by_officer_before_legal(): void
    {
        $doc = ClientDocument::create([
            'order_id' => $this->order->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/denah_v1.pdf',
            'version' => 1,
            'status' => 'rejected',
            'revision_note' => 'Denah perlu dilengkapi HEPA Filter',
        ]);

        ClientDocumentVersion::create([
            'client_document_id' => $doc->id,
            'version_number' => 1,
            'file_path' => 'documents/denah_v1.pdf',
            'original_filename' => 'denah_v1.pdf',
            'review_status' => 'rejected',
        ]);

        // Pelanggan mengunggah versi v2 dengan keterangan perbaikan
        $fileV2 = UploadedFile::fake()->create('denah_v2_hepa.pdf', 350, 'application/pdf');
        $this->actingAs($this->client)
            ->post(route('klien.orders.documents.upload', $this->order->id), [
                'service_requirement_id' => $this->mandatoryReq->id,
                'document_file' => $fileV2,
                'revision_note' => 'Sudah dilengkapi HEPA Filter sesuai instruksi.',
            ]);

        $doc->refresh();
        $this->assertEquals(2, $doc->version);
        $this->assertEquals('uploaded', $doc->status); // Kembali ke Menunggu Pemeriksaan Dokumen & Officer

        // Notifikasi revisi masuk ke Dokumen & Officer
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->officer->id,
            'type' => 'document_revision_uploaded',
        ]);

        // Dokumen & Officer memeriksa dan memvalidasi
        $this->actingAs($this->officer)
            ->post(route('officer.documents.verify', $doc->id), [
                'status' => 'approved',
                'notes' => 'Revisi denah v2 telah sesuai dan lolos validasi.',
            ]);

        $this->assertEquals('approved', $doc->fresh()->status);

        // Dokumen & Officer meneruskan revisi yang sudah valid ke Legal
        $this->actingAs($this->officer)
            ->post(route('officer.documents.forward-legal', $doc->id));

        $this->assertEquals(ClientDocument::STATUS_DITERUSKAN_KE_LEGAL, $doc->fresh()->status);

        // Legal menerima notifikasi bahwa berkas revisi valid telah diteruskan
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->legal->id,
            'type' => 'document_forwarded_to_legal',
        ]);
    }

    /**
     * 7. JIKA INSTANSI MENERIMA / MENYETUJUI:
     * Legal mencatat persetujuan instansi dan menyerahkannya ke Dokumen & Officer.
     * Dokumen & Officer yang kemudian menerbitkan hasil resmi ke Pelanggan.
     */
    public function test_7_instansi_approval_and_official_issuance_to_client(): void
    {
        $doc = ClientDocument::create([
            'order_id' => $this->order->id,
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_name' => $this->mandatoryReq->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => ClientDocument::STATUS_DIPROSES_KE_INSTANSI,
        ]);

        // Legal mencatat persetujuan dari instansi
        $responseLegal = $this->actingAs($this->legal)
            ->post(route('legal.document.verify', $doc->id), [
                'status' => 'disetujui_instansi',
                'notes' => 'Kementerian Kesehatan telah menerbitkan izin edar resmi nomor HK.02.02/123/2026.',
            ]);

        $responseLegal->assertSessionHas('success');
        $doc->refresh();
        $this->assertEquals(ClientDocument::STATUS_DISETUJUI_INSTANSI, $doc->status);
        $this->assertEquals('disetujui', $doc->instansi_status);

        // Notifikasi persetujuan instansi masuk ke Dokumen & Officer
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->officer->id,
            'type' => 'legal_gov_approval',
        ]);

        // TIDAK ADA pengiriman langsung ke Pelanggan dari Legal
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->client->id,
            'type' => 'legal_gov_approval',
        ]);
    }
}
