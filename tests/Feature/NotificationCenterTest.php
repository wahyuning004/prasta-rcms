<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientDocument;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceRequirement;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    protected User $klien;
    protected User $officer;
    protected User $legal;
    protected User $finance;
    protected User $admin;
    protected Service $service;
    protected ServiceRequirement $requirement;
    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->klien = User::factory()->create([
            'role' => 'klien',
            'name' => 'Klien PT Maju Mundur',
            'email' => 'klien@majumundur.com',
            'company_name' => 'PT Maju Mundur Terus',
        ]);

        $this->officer = User::factory()->create([
            'role' => 'officer',
            'name' => 'Petugas Dokumen Budi',
            'email' => 'officer@prasta.com',
        ]);

        $this->legal = User::factory()->create([
            'role' => 'legal',
            'name' => 'Legal Specialist Siti',
            'email' => 'legal@prasta.com',
        ]);

        $this->finance = User::factory()->create([
            'role' => 'finance',
            'name' => 'Finance Staff Ahmad',
            'email' => 'finance@prasta.com',
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'Direktur Utama Hendra',
            'email' => 'admin@prasta.com',
        ]);

        $category = Category::create([
            'name' => 'Alat Kesehatan & PKRT',
            'slug' => 'alat-kesehatan-pkrt',
            'description' => 'Perizinan Alkes Kemenkes RI',
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Izin Edar Alkes Kelas B',
            'slug' => 'izin-edar-alkes-kelas-b',
            'price' => 25000000,
            'description' => 'Layanan perizinan alkes Kemenkes RI',
        ]);

        $this->requirement = ServiceRequirement::create([
            'service_id' => $this->service->id,
            'document_name' => 'Sertifikat Standar & Uji Klinis',
            'is_mandatory' => true,
        ]);

        $this->order = Order::create([
            'order_number' => 'ORD-NOTIF-999',
            'user_id' => $this->klien->id,
            'service_id' => $this->service->id,
            'total_cost' => 25000000,
            'status' => 'pending',
            'current_stage' => 'Pesanan Diterima',
            'progress_percentage' => 15,
        ]);
    }

    /**
     * Skenario 1: Pelanggan mengirim dokumen -> Dokumen/Officer mendapat notifikasi.
     */
    public function test_skenario_1_pelanggan_mengirim_dokumen_notifikasi_ke_officer(): void
    {
        $file = UploadedFile::fake()->create('sertifikat_uji.pdf', 1024, 'application/pdf');

        $response = $this->actingAs($this->klien)->post(route('klien.orders.documents.upload', $this->order->id), [
            'service_requirement_id' => $this->requirement->id,
            'document_file' => $file,
            'revision_note' => 'Unggahan dokumen awal persyaratan sertifikasi',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('klien.orders.show', $this->order->id));

        // Verifikasi notifikasi terkirim ke Officer
        $notif = Notification::where('user_id', $this->officer->id)
            ->where('type', 'document_uploaded')
            ->first();

        $this->assertNotNull($notif, 'Notifikasi untuk Officer harus dibuat saat klien upload dokumen.');
        $this->assertEquals('Dokumen Baru Perlu Divalidasi', $notif->title);
        $this->assertStringContainsString('Klien PT Maju Mundur', $notif->message);
        $this->assertStringContainsString('ORD-NOTIF-999', $notif->message);
        $this->assertFalse($notif->is_read);

        // Verifikasi Officer melihat notifikasi di dashboard
        $resOfficer = $this->actingAs($this->officer)->get(route('officer.dashboard'));
        $resOfficer->assertOk();
        $resOfficer->assertSee('Dokumen Baru Perlu Divalidasi');
    }

    /**
     * Skenario 2: Dokumen/Officer meminta revisi -> Pelanggan mendapat notifikasi.
     */
    public function test_skenario_2_officer_meminta_revisi_notifikasi_ke_pelanggan(): void
    {
        $doc = ClientDocument::create([
            'order_id' => $this->order->id,
            'service_requirement_id' => $this->requirement->id,
            'document_name' => $this->requirement->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'uploaded',
        ]);

        $response = $this->actingAs($this->officer)->post(route('officer.documents.verify', $doc->id), [
            'status' => 'rejected',
            'notes' => 'Cap stempel basah pada halaman pengesahan tidak terbaca jelas.',
        ]);

        $response->assertSessionHasNoErrors();

        // Verifikasi notifikasi terkirim ke Pelanggan
        $notif = Notification::where('user_id', $this->klien->id)
            ->where('type', 'document_revision')
            ->first();

        $this->assertNotNull($notif, 'Pelanggan harus menerima notifikasi ketika dokumen diminta revisi.');
        $this->assertEquals('Dokumen Memerlukan Revisi', $notif->title);
        $this->assertStringContainsString('Cap stempel basah pada halaman pengesahan tidak terbaca jelas', $notif->message);
        $this->assertEquals(route('klien.orders.show', $this->order->id), $notif->action_url);

        // Pelanggan melihat notifikasi di dashboard
        $resKlien = $this->actingAs($this->klien)->get(route('klien.dashboard'));
        $resKlien->assertOk();
        $resKlien->assertSee('Dokumen Memerlukan Revisi');
    }

    /**
     * Skenario 3: Dokumen meneruskan berkas ke Legal (seluruh berkas lengkap) -> Legal mendapat notifikasi.
     */
    public function test_skenario_3_seluruh_dokumen_lengkap_notifikasi_ke_legal(): void
    {
        $doc = ClientDocument::create([
            'order_id' => $this->order->id,
            'service_requirement_id' => $this->requirement->id,
            'document_name' => $this->requirement->document_name,
            'file_path' => 'documents/test.pdf',
            'status' => 'uploaded',
        ]);

        $response = $this->actingAs($this->officer)->post(route('officer.documents.verify', $doc->id), [
            'status' => 'approved',
            'notes' => 'Dokumen lengkap dan sah sesuai standar Kemenkes.',
        ]);

        $response->assertSessionHasNoErrors();

        // Verifikasi notifikasi terkirim ke Tim Legal
        $notifLegal = Notification::where('user_id', $this->legal->id)
            ->where('type', 'legal_process')
            ->first();

        $this->assertNotNull($notifLegal, 'Legal harus menerima notifikasi saat seluruh berkas lengkap.');
        $this->assertEquals('Berkas Lengkap Siap Diproses', $notifLegal->title);
        $this->assertStringContainsString('ORD-NOTIF-999', $notifLegal->message);

        // Legal melihat notifikasi di dashboard legal
        $resLegal = $this->actingAs($this->legal)->get(route('legal.dashboard'));
        $resLegal->assertOk();
        $resLegal->assertSee('Berkas Lengkap Siap Diproses');
    }

    /**
     * Skenario 4: Legal mengirim hasil/keputusan ke Dokumen -> Dokumen mendapat notifikasi.
     */
    public function test_skenario_4_legal_kirim_hasil_ke_dokumen_notifikasi_ke_officer(): void
    {
        // Berkas sudah approved
        ClientDocument::create([
            'order_id' => $this->order->id,
            'service_requirement_id' => $this->requirement->id,
            'document_name' => $this->requirement->document_name,
            'file_path' => 'documents/valid.pdf',
            'status' => 'approved',
        ]);

        $fileResult = UploadedFile::fake()->create('izin_edar_kemenkes.pdf', 2048, 'application/pdf');

        $response = $this->actingAs($this->legal)->post(route('officer.projects.results.store', $this->order->id), [
            'result_title' => 'Sertifikat Izin Edar Alkes Kemenkes RI',
            'result_type' => 'Izin Edar Resmi',
            'result_number' => 'KEMENKES-AKL-2026-999',
            'result_description' => 'Telah disetujui oleh Ditjen Farmalkes Kemenkes RI',
            'file_result' => $fileResult,
            'notes' => 'Hasil resmi diterima dari kementerian, mohon diteruskan ke klien.',
            'status' => 'draft',
            'target_recipient' => 'dokumen',
        ]);

        $response->assertSessionHasNoErrors();

        // Verifikasi Dokumen/Officer menerima notifikasi dari Legal
        $notifOfficer = Notification::where('user_id', $this->officer->id)
            ->where('type', 'legal_result_sent')
            ->first();

        $this->assertNotNull($notifOfficer, 'Officer harus menerima notifikasi saat Legal menyerahkan hasil resmi.');
        $this->assertEquals('Hasil Resmi Diterima dari Legal', $notifOfficer->title);
        $this->assertStringContainsString('Sertifikat Izin Edar Alkes Kemenkes RI', $notifOfficer->message);
        $this->assertStringContainsString('ORD-NOTIF-999', $notifOfficer->message);
    }

    /**
     * Skenario 5: Dokumen meneruskan hasil ke Pelanggan -> Pelanggan mendapat notifikasi.
     */
    public function test_skenario_5_dokumen_meneruskan_hasil_ke_pelanggan_notifikasi_ke_klien(): void
    {
        ClientDocument::create([
            'order_id' => $this->order->id,
            'service_requirement_id' => $this->requirement->id,
            'document_name' => $this->requirement->document_name,
            'file_path' => 'documents/valid.pdf',
            'status' => 'approved',
        ]);

        $fileResult = UploadedFile::fake()->create('hasil_final.pdf', 2048, 'application/pdf');

        $response = $this->actingAs($this->officer)->post(route('officer.projects.results.store', $this->order->id), [
            'result_title' => 'Izin Edar Resmi Kemenkes RI',
            'result_type' => 'Sertifikat Izin Edar',
            'result_number' => 'KEMENKES-AKL-FINAL-01',
            'result_description' => 'Hasil resmi diterbitkan untuk klien',
            'file_result' => $fileResult,
            'status' => 'issued',
            'target_recipient' => 'pelanggan',
        ]);

        $response->assertSessionHasNoErrors();

        // Verifikasi notifikasi terkirim ke Pelanggan
        $notifKlien = Notification::where('user_id', $this->klien->id)
            ->where('type', 'service_result_issued')
            ->first();

        $this->assertNotNull($notifKlien, 'Pelanggan harus menerima notifikasi saat hasil resmi diterbitkan.');
        $this->assertEquals('Hasil Layanan Resmi Diterbitkan', $notifKlien->title);
        $this->assertStringContainsString('ORD-NOTIF-999', $notifKlien->message);
        $this->assertEquals(route('klien.orders.show', $this->order->id), $notifKlien->action_url);

        // Klien membuka halaman detail pesanan
        $resShow = $this->actingAs($this->klien)->get(route('klien.orders.show', $this->order->id));
        $resShow->assertOk();
        $resShow->assertSee('Hasil Layanan Resmi Diterbitkan');
    }

    /**
     * Skenario 6: Pembayaran masuk -> Finance & Admin mendapat notifikasi.
     */
    public function test_skenario_6_pembayaran_masuk_notifikasi_ke_finance_dan_admin(): void
    {
        $proof = UploadedFile::fake()->create('bukti_transfer.jpg', 500, 'image/jpeg');

        $response = $this->actingAs($this->klien)->post(route('klien.orders.payment.store', $this->order->id), [
            'payment_method' => 'Transfer Bank Mandiri',
            'sender_name' => 'Bendahara PT Maju Mundur',
            'amount' => 25000000,
            'payment_proof' => $proof,
            'notes' => 'Pembayaran lunas via transfer Mandiri Corporate',
        ]);

        $response->assertSessionHasNoErrors();

        // Notifikasi untuk Finance
        $notifFinance = Notification::where('user_id', $this->finance->id)
            ->where('type', 'payment_submitted')
            ->first();

        $this->assertNotNull($notifFinance, 'Finance harus menerima notifikasi bukti pembayaran masuk.');
        $this->assertEquals('Pembayaran Menunggu Verifikasi', $notifFinance->title);
        $this->assertStringContainsString('ORD-NOTIF-999', $notifFinance->message);
        $this->assertEquals(route('finance.payments'), $notifFinance->action_url);

        // Notifikasi untuk Direktur / Super Admin
        $notifAdmin = Notification::where('user_id', $this->admin->id)
            ->where('type', 'payment_submitted_admin')
            ->first();

        $this->assertNotNull($notifAdmin, 'Admin harus menerima notifikasi pembayaran masuk.');
        $this->assertEquals('Transaksi Pembayaran Masuk', $notifAdmin->title);
        $this->assertStringContainsString('ORD-NOTIF-999', $notifAdmin->message);
    }

    /**
     * Skenario 7: Pengajuan pesanan baru -> Direktur/Super Admin mendapat notifikasi.
     */
    public function test_skenario_7_pengajuan_baru_notifikasi_ke_direktur_super_admin(): void
    {
        $response = $this->actingAs($this->klien)->post(route('klien.order.checkout'), [
            'service_id' => $this->service->id,
            'notes' => 'Pengajuan mendesak untuk pengadaan tender',
        ]);

        $response->assertSessionHasNoErrors();

        // Verifikasi Admin/Direktur menerima notifikasi pengajuan baru
        $notifAdmin = Notification::where('user_id', $this->admin->id)
            ->where('type', 'order_created')
            ->first();

        $this->assertNotNull($notifAdmin, 'Direktur/Super Admin harus menerima notifikasi saat ada pesanan baru.');
        $this->assertEquals('Pengajuan Pesanan Baru', $notifAdmin->title);
        $this->assertStringContainsString('Klien PT Maju Mundur', $notifAdmin->message);
        $this->assertStringContainsString('Izin Edar Alkes Kelas B', $notifAdmin->message);
    }

    /**
     * Interaktivitas: Klik notifikasi menandai sudah dibaca dan mengarahkan ke halaman target.
     */
    public function test_klik_notifikasi_menandai_dibaca_dan_redirect_ke_target(): void
    {
        $notif = Notification::create([
            'user_id' => $this->klien->id,
            'type' => 'document_revision',
            'title' => 'Dokumen Memerlukan Revisi',
            'message' => 'Silakan upload ulang berkas sertifikat.',
            'action_url' => route('klien.orders.show', $this->order->id),
            'is_read' => false,
        ]);

        $this->assertFalse($notif->fresh()->is_read);

        // Buka melalui route go
        $response = $this->actingAs($this->klien)->get(route('notifications.go', $notif->id));

        $response->assertRedirect(route('klien.orders.show', $this->order->id));
        $this->assertTrue($notif->fresh()->is_read);
        $this->assertNotNull($notif->fresh()->read_at);
    }

    /**
     * Interaktivitas: Tandai semua notifikasi sudah dibaca mengubah badge ke 0.
     */
    public function test_tandai_semua_dibaca_mengurangi_badge(): void
    {
        Notification::create([
            'user_id' => $this->officer->id,
            'type' => 'doc1',
            'title' => 'Notif 1',
            'message' => 'Pesan 1',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $this->officer->id,
            'type' => 'doc2',
            'title' => 'Notif 2',
            'message' => 'Pesan 2',
            'is_read' => false,
        ]);

        $this->assertEquals(2, $this->officer->unreadNotificationsCount());

        $response = $this->actingAs($this->officer)->post(route('notifications.mark-all-read'));
        $response->assertRedirect();

        $this->assertEquals(0, $this->officer->fresh()->unreadNotificationsCount());
    }

    /**
     * Keamanan & Isolasi: User tidak dapat mengakses notifikasi milik aktor lain.
     */
    public function test_keamanan_isolasi_user_tidak_dapat_buka_notifikasi_user_lain(): void
    {
        $notifOfficer = Notification::create([
            'user_id' => $this->officer->id,
            'type' => 'confidential',
            'title' => 'Notifikasi Internal Officer',
            'message' => 'Data sensitif internal.',
            'is_read' => false,
        ]);

        // Klien mencoba membuka notifikasi milik Officer
        $response = $this->actingAs($this->klien)->get(route('notifications.go', $notifOfficer->id));
        $response->assertNotFound();

        // Verifikasi status tidak berubah
        $this->assertFalse($notifOfficer->fresh()->is_read);
    }
}
