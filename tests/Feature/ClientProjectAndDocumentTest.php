<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientDocument;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ProjectTracking;
use App\Models\Service;
use App\Models\ServiceRequirement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientProjectAndDocumentTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
    private Service $service;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->create([
            'role' => 'klien',
            'name' => 'Klien Mitra PT Sukses',
            'email' => 'klien.mitra@example.com',
            'company_name' => 'PT Mitra Sukses Nusantara',
        ]);

        $category = Category::create([
            'name' => 'Perizinan Industri',
            'slug' => 'perizinan-industri',
        ]);

        $this->service = Service::create([
            'category_id' => $category->id,
            'name' => 'Izin Usaha Industri Halal',
            'slug' => 'izin-usaha-industri-halal',
            'price' => 7500000,
            'estimated_days' => 14,
            'is_active' => true,
        ]);

        $this->order = Order::create([
            'user_id' => $this->client->id,
            'service_id' => $this->service->id,
            'order_number' => 'ORD-2026-PRJ-001',
            'total_cost' => 7500000,
            'status' => 'processing',
            'current_stage' => 'Proses Pengerjaan',
            'progress_percentage' => 70,
        ]);

        Invoice::create([
            'order_id' => $this->order->id,
            'user_id' => $this->client->id,
            'invoice_number' => 'INV-2026-PRJ-001',
            'service_name' => $this->service->name,
            'customer_name' => $this->client->name,
            'customer_email' => $this->client->email,
            'customer_phone' => '08123456789',
            'amount' => 7500000,
            'payment_status' => 'paid',
            'issued_at' => now(),
            'due_date' => now()->addDays(7),
        ]);

        ProjectTracking::create([
            'order_id' => $this->order->id,
            'stage_code' => 'order_received',
            'stage_order' => 1,
            'stage_name' => 'Pesanan Diterima',
            'description' => 'Pesanan telah diterima dan diverifikasi.',
            'status' => 'completed',
            'progress_percentage' => 15,
            'date_recorded' => now()->subDays(3),
            'actor_role' => 'system',
        ]);

        ProjectTracking::create([
            'order_id' => $this->order->id,
            'stage_code' => 'in_progress',
            'stage_order' => 4,
            'stage_name' => 'Proses Pengerjaan',
            'description' => 'Berkas teknis sedang dalam pengurusan ke kementerian terkait.',
            'status' => 'in_progress',
            'progress_percentage' => 70,
            'date_recorded' => now()->subHours(2),
            'actor_role' => 'legal',
            'notes' => 'Catatan: Berkas sudah masuk antrean sistem instansi.',
        ]);

        $req = ServiceRequirement::create([
            'service_id' => $this->service->id,
            'document_name' => 'Surat Izin Usaha Perdagangan',
            'document_type' => 'Legalitas Perusahaan',
            'is_mandatory' => true,
        ]);

        ClientDocument::create([
            'order_id' => $this->order->id,
            'uploaded_by' => $this->client->id,
            'service_requirement_id' => $req->id,
            'document_name' => 'Surat Izin Usaha Perdagangan',
            'document_type' => 'Legalitas Perusahaan',
            'file_path' => 'documents/siup.pdf',
            'original_filename' => 'siup_pt_mitra.pdf',
            'file_size' => '1.5 MB',
            'version' => 1,
            'status' => 'approved',
        ]);
    }

    public function test_sidebar_displays_proyek_dan_dokumen_menu(): void
    {
        $response = $this->actingAs($this->client)->get(route('klien.dashboard'));

        $response->assertOk()
            ->assertSee('Proyek &amp; Dokumen', false)
            ->assertSee(route('klien.projects.index'))
            ->assertSee('Pesanan &amp; Pembayaran', false)
            ->assertSee(route('klien.orders.index'));
    }

    public function test_compact_dashboard_shows_compact_tracking_and_summary_cards(): void
    {
        $response = $this->actingAs($this->client)->get(route('klien.dashboard'));

        $response->assertOk()
            // Tracking 1-6 compact
            ->assertSee('Pelacakan Progres Proyek &amp; Sertifikasi', false)
            ->assertSee('Pesanan Diterima')
            ->assertSee('Proses Pengerjaan')
            // Riwayat pembaruan ringkasan & tombol lihat detail
            ->assertSee('Riwayat Pembaruan')
            ->assertSee('Lihat Detail Riwayat Pembaruan')
            ->assertSee(route('klien.projects.timeline', $this->order->id))
            // Dokumen ringkasan & tombol kelola dokumen
            ->assertSee('Dokumen &amp; Berkas', false)
            ->assertSee('Kelola Dokumen')
            ->assertSee(route('klien.projects.show', $this->order->id) . '#dokumen')
            // Tidak menampilkan tabel dokumen besar dengan nama file panjang di dashboard
            ->assertDontSee('siup_pt_mitra.pdf');
    }

    public function test_client_can_view_projects_index_page(): void
    {
        $response = $this->actingAs($this->client)->get(route('klien.projects.index'));

        $response->assertOk()
            ->assertSee('Proyek &amp; Dokumen Saya', false)
            ->assertSee($this->order->order_number)
            ->assertSee($this->service->name)
            ->assertSee('Kelola Proyek &amp; Dokumen', false)
            ->assertSee(route('klien.projects.show', $this->order->id))
            ->assertSee(route('klien.projects.timeline', $this->order->id));
    }

    public function test_client_can_view_project_show_detail_page(): void
    {
        $response = $this->actingAs($this->client)->get(route('klien.projects.show', $this->order->id));

        $response->assertOk()
            ->assertSee('Proyek &amp; Dokumen', false)
            ->assertSee($this->order->order_number)
            ->assertSee('Dokumen &amp; Berkas Persyaratan Perizinan', false)
            ->assertSee('Kelola dokumen persyaratan dan upload versi terbaru jika diperlukan.')
            ->assertSee('Surat Izin Usaha Perdagangan')
            ->assertSee('Upload')
            ->assertSee('Detail')
            ->assertSee('Disetujui')
            ->assertSee('grid-cols-1 md:grid-cols-2 lg:grid-cols-3')
            // Menjamin tidak ada tahapan 1-6 dan tidak ada detail pembayaran di halaman ini
            ->assertDontSee('Tahapan Pengerjaan Proyek &amp; Sertifikasi (1–6)', false)
            ->assertDontSee('Transaksi &amp; Pembayaran', false)
            ->assertDontSee('Rincian Pesanan &amp; Biaya', false);
    }

    public function test_client_can_view_standalone_document_detail_page(): void
    {
        $doc = ClientDocument::where('order_id', $this->order->id)->first();
        $this->assertNotNull($doc);

        $response = $this->actingAs($this->client)->get(route('klien.projects.documents.show', [
            'order' => $this->order->id,
            'document' => $doc->id,
        ]));

        $response->assertOk()
            ->assertSee('Detail Dokumen Persyaratan', false)
            ->assertSee('Surat Izin Usaha Perdagangan')
            ->assertSee('siup_pt_mitra.pdf')
            ->assertSee('v1')
            ->assertSee('Kembali ke Daftar Dokumen');
    }

    public function test_client_can_view_project_timeline_detail_page(): void
    {
        $response = $this->actingAs($this->client)->get(route('klien.projects.timeline', $this->order->id));

        $response->assertOk()
            ->assertSee('Riwayat Pembaruan &amp; Linimasa Proyek', false)
            ->assertSee($this->order->order_number)
            ->assertSee('Linimasa Aktivitas Pengerjaan')
            ->assertSee('Proses Pengerjaan')
            ->assertSee('Catatan: Berkas sudah masuk antrean sistem instansi.')
            ->assertSee('Kembali ke Detail Proyek');
    }

    public function test_orders_page_focuses_on_payments_and_directly_displays_payment_details(): void
    {
        $response = $this->actingAs($this->client)->get(route('klien.orders.index'));

        $response->assertOk()
            ->assertSee('Pesanan &amp; Pembayaran', false)
            ->assertSee($this->order->order_number)
            ->assertSee('Total Tagihan')
            ->assertSee('Informasi Pembayaran')
            ->assertSee('Riwayat Pembayaran')
            ->assertDontSee('Kelola Proyek &amp; Dokumen', false)
            ->assertDontSee('Detail Pembayaran');
    }
}
