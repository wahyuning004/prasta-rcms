<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientDocument;
use App\Models\Order;
use App\Models\ProjectTracking;
use App\Models\Service;
use App\Models\ServiceRequirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LandingLoginAutomatedTimelineTest extends TestCase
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
            'phone' => '081234567890',
            'password' => Hash::make('Password123'),
            'company_name' => 'PT Pelanggan Sejahtera',
            'email_verified_at' => now(),
        ]);

        $this->officer = User::factory()->create([
            'role' => 'officer',
            'name' => 'Rina Officer',
            'email' => 'rina.officer@izinyou.com',
            'phone' => '081234567891',
            'password' => Hash::make('OfficerPass123'),
        ]);

        $this->legal = User::factory()->create([
            'role' => 'legal',
            'name' => 'Doni Legal',
            'email' => 'doni.legal@izinyou.com',
            'phone' => '081234567892',
            'password' => Hash::make('LegalPass123'),
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'Admin Pusat',
            'email' => 'admin@izinyou.com',
            'phone' => '081234567893',
            'password' => Hash::make('AdminPass123'),
        ]);

        $category = Category::create([
            'name' => 'Kesehatan',
            'slug' => 'kesehatan',
            'description' => 'Izin Kesehatan',
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Izin Edar Kemenkes',
            'slug' => 'izin-edar-kemenkes',
            'price' => 10000000,
            'description' => 'Pengurusan Izin Edar Resmi',
            'is_active' => true,
        ]);

        $this->mandatoryReq = ServiceRequirement::create([
            'service_id' => $this->service->id,
            'document_name' => 'Sertifikat CPAKB',
            'document_type' => 'Dokumen Mutu',
            'is_mandatory' => true,
        ]);

        $this->order = Order::create([
            'order_number' => 'ORD-TEST-AUTO-01',
            'user_id' => $this->client->id,
            'service_id' => $this->service->id,
            'total_cost' => 10000000,
            'status' => 'processing',
            'progress_percentage' => 30,
            'current_stage' => 'Verifikasi Pembayaran',
        ]);
    }

    /**
     * 1. PENGUJIAN LANDING PAGE:
     * Tombol "Konsultasi Gratis" tidak memiliki tanda panah ke atas (↑),
     * tombol WhatsApp hijau tetap ada dan berfungsi.
     */
    public function test_landing_page_konsultasi_gratis_has_no_arrow_icon(): void
    {
        $response = $this->get('/');
        $response->assertOk();

        // Mengandung teks "Konsultasi Gratis"
        $response->assertSee('Konsultasi Gratis');

        // Tidak lagi memiliki icon arrow-up di dalam card float Konsultasi Gratis
        $content = $response->getContent();
        $this->assertStringNotContainsString('data-lucide="arrow-up" class="w-4 h-4 text-sky-600', $content);

        // Tombol WhatsApp floating tetap ada dengan URL wa.me
        $this->assertStringContainsString('https://wa.me/', $content);
        $this->assertStringContainsString('bg-[#25D366]', $content);
    }

    /**
     * 2. PENGUJIAN LOGIN WHATSAPP:
     * Pelanggan login menggunakan nomor WhatsApp.
     */
    public function test_client_can_login_with_whatsapp_number(): void
    {
        $response = $this->post(route('login.post'), [
            'phone' => '081234567890',
            'password' => 'Password123',
            'g-recaptcha-response' => 'ok',
        ]);

        $response->assertRedirect(route('klien.dashboard'));
        $this->assertAuthenticatedAs($this->client);
    }

    /**
     * 2b. PENGUJIAN LOGIN NOMOR TIDAK DITEMUKAN:
     * Pesan error yang jelas saat nomor WhatsApp tidak terdaftar.
     */
    public function test_login_fails_when_whatsapp_number_not_found(): void
    {
        $response = $this->post(route('login.post'), [
            'phone' => '089999999999',
            'password' => 'Password123',
            'g-recaptcha-response' => 'ok',
        ]);

        $response->assertSessionHasErrors(['phone']);
        $this->assertGuest();
    }

    /**
     * 2c. PENGUJIAN LOGIN FORMAT SALAH:
     * Pesan validasi saat format nomor WhatsApp salah.
     */
    public function test_login_fails_with_invalid_phone_format(): void
    {
        $response = $this->post(route('login.post'), [
            'phone' => 'abc12345',
            'password' => 'Password123',
            'g-recaptcha-response' => 'ok',
        ]);

        $response->assertSessionHasErrors(['phone']);
        $this->assertGuest();
    }

    /**
     * 2d. PENGUJIAN STAF INTERNAL DAPAT LOGIN MENGGUNAKAN EMAIL:
     * Akun internal (Officer/Admin) tetap dapat login tanpa terganggu.
     */
    public function test_internal_staff_can_still_login_with_email(): void
    {
        $response = $this->post(route('login.post'), [
            'phone' => 'rina.officer@izinyou.com',
            'password' => 'OfficerPass123',
            'g-recaptcha-response' => 'ok',
        ]);

        $response->assertRedirect(route('officer.dashboard'));
        $this->assertAuthenticatedAs($this->officer);
    }

    /**
     * 3. PENGUJIAN LINIMASA OTOMATIS:
     * Alur lengkap: Pelanggan Upload -> Officer Periksa -> Valid -> Legal -> Instansi -> Legal -> Officer -> Pelanggan.
     * Seluruh linimasa tercatat otomatis tanpa edit manual petugas.
     */
    public function test_automated_timeline_records_entire_workflow_automatically(): void
    {
        // A. Pelanggan Mengunggah Dokumen Awal
        $file = UploadedFile::fake()->create('cpakb.pdf', 500, 'application/pdf');
        $this->actingAs($this->client)->post(route('klien.orders.documents.upload', $this->order->id), [
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_file' => $file,
            'revision_note' => 'Unggahan berkas pertama',
        ])->assertRedirect(route('klien.orders.show', $this->order->id));

        $doc = ClientDocument::where('order_id', $this->order->id)->firstOrFail();

        // Verifikasi Linimasa 1: Dokumen Diterima
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->order->id,
            'stage_name' => 'Dokumen Diterima',
            'status' => 'completed',
            'actor_role' => 'klien',
        ]);

        // B. Dokumen & Officer Memeriksa Berkas -> Status Sedang Diperiksa
        $this->actingAs($this->officer)->post(route('officer.documents.verify', $doc->id), [
            'status' => 'sedang_diperiksa',
            'notes' => 'Petugas mulai menelaah kelengkapan data teknis.',
        ])->assertSessionHasNoErrors();

        // Verifikasi Linimasa 2: Berkas Sedang Diperiksa
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->order->id,
            'stage_name' => 'Berkas Sedang Diperiksa',
            'actor_role' => 'officer',
        ]);

        // C. Dokumen & Officer Menemukan Kekurangan -> Status Perlu Revisi
        $this->actingAs($this->officer)->post(route('officer.documents.verify', $doc->id), [
            'status' => 'rejected',
            'notes' => 'Stempel legalisir belum terbaca jelas. Mohon unggah scan berwarna.',
        ])->assertSessionHasNoErrors();

        // Verifikasi Linimasa 3: Perlu Revisi
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->order->id,
            'stage_name' => 'Perlu Revisi',
            'actor_role' => 'officer',
        ]);

        // D. Pelanggan Mengunggah Revisi -> Status Revisi Diterima
        $revFile = UploadedFile::fake()->create('cpakb_v2.pdf', 500, 'application/pdf');
        $this->actingAs($this->client)->post(route('klien.orders.documents.upload', $this->order->id), [
            'service_requirement_id' => $this->mandatoryReq->id,
            'document_file' => $revFile,
            'revision_note' => 'Perbaikan scan stempel cap asli berwarna v2',
        ])->assertRedirect(route('klien.orders.show', $this->order->id));

        // Verifikasi Linimasa 4: Revisi Diterima
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->order->id,
            'stage_name' => 'Revisi Diterima',
            'actor_role' => 'klien',
        ]);

        // E. Dokumen & Officer Memvalidasi Berkas -> Berkas Lolos Validasi
        $this->actingAs($this->officer)->post(route('officer.documents.verify', $doc->id), [
            'status' => 'approved',
            'notes' => 'Berkas telah lengkap, stempel jelas, dan valid.',
        ])->assertSessionHasNoErrors();

        // Verifikasi Linimasa 5: Berkas Lolos Validasi
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->order->id,
            'stage_name' => 'Berkas Lolos Validasi',
            'actor_role' => 'officer',
        ]);

        // F. Dokumen & Officer Meneruskan ke Legal -> Berkas Diteruskan ke Legal
        $this->actingAs($this->officer)->post(route('officer.documents.forward-legal', $doc->id), [
            'notes' => 'Berkas valid diteruskan ke Legal Specialist.',
        ])->assertSessionHasNoErrors();

        // Verifikasi Linimasa 6: Berkas Diteruskan ke Legal
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->order->id,
            'stage_name' => 'Berkas Diteruskan ke Legal',
            'actor_role' => 'officer',
        ]);

        // G. Legal Memproses ke Instansi -> Sedang Diproses ke Instansi
        $this->actingAs($this->legal)->post(route('legal.document.verify', $doc->id), [
            'status' => 'diproses_ke_instansi',
            'notes' => 'Pengajuan didaftarkan ke portal kementerian.',
        ])->assertSessionHasNoErrors();

        // Verifikasi Linimasa 7: Sedang Diproses ke Instansi
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->order->id,
            'stage_name' => 'Sedang Diproses ke Instansi',
            'actor_role' => 'legal',
        ]);

        // H. Legal Memperbarui ke Menunggu Hasil Instansi
        $this->actingAs($this->legal)->post(route('legal.document.verify', $doc->id), [
            'status' => 'menunggu_hasil_instansi',
            'notes' => 'Sidang komite instansi sedang berlangsung.',
        ])->assertSessionHasNoErrors();

        // Verifikasi Linimasa 8: Menunggu Hasil Instansi
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->order->id,
            'stage_name' => 'Menunggu Hasil Instansi',
            'actor_role' => 'legal',
        ]);

        // I. Instansi Menyetujui -> Disetujui Instansi
        $this->actingAs($this->legal)->post(route('legal.document.verify', $doc->id), [
            'status' => 'disetujui_instansi',
            'notes' => 'Instansi menerbitkan persetujuan teknis izin edar.',
        ])->assertSessionHasNoErrors();

        // Verifikasi Linimasa 9: Disetujui Instansi
        $this->assertDatabaseHas('project_trackings', [
            'order_id' => $this->order->id,
            'stage_name' => 'Disetujui Instansi',
            'actor_role' => 'legal',
        ]);

        // Verifikasi pada Tampilan Pelanggan:
        // Halaman Pelanggan menampilkan seluruh riwayat linimasa otomatis berurutan
        $responseOrder = $this->actingAs($this->client)->get(route('klien.orders.show', $this->order->id));
        $responseOrder->assertOk()
            ->assertSee('Linimasa Otomatis Perkembangan Berkas')
            ->assertSee('Dokumen Diterima')
            ->assertSee('Berkas Sedang Diperiksa')
            ->assertSee('Perlu Revisi')
            ->assertSee('Revisi Diterima')
            ->assertSee('Berkas Lolos Validasi')
            ->assertSee('Berkas Diteruskan ke Legal')
            ->assertSee('Sedang Diproses ke Instansi')
            ->assertSee('Menunggu Hasil Instansi')
            ->assertSee('Disetujui Instansi');
    }
}
