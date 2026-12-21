<?php

namespace Tests\Feature;

use App\Models\ClientVerificationLog;
use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthSecurityAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_locks_account_after_five_wrong_passwords_and_recovers_after_fifteen_minutes(): void
    {
        $user = User::factory()->create([
            'email' => 'klien.lock@prasta.test',
            'phone' => '081234560001',
            'password' => Hash::make('Password123'),
            'role' => 'klien',
            'email_verified_at' => now(),
        ]);

        // 1-4 wrong attempts return generic message
        for ($i = 1; $i <= 4; $i++) {
            $resp = $this->post('/login', [
                'phone' => '081234560001',
                'password' => 'Salah123',
                'g-recaptcha-response' => 'mock-token',
            ]);
            $resp->assertSessionHasErrors([
                'phone' => 'Email/nomor WhatsApp atau password yang Anda masukkan salah. Silakan periksa kembali.',
            ]);
            $this->assertGuest();
        }

        // 5th wrong attempt triggers 15-minute lockout
        $resp5 = $this->post('/login', [
            'phone' => '081234560001',
            'password' => 'Salah123',
            'g-recaptcha-response' => 'mock-token',
        ]);
        $resp5->assertSessionHasErrors([
            'phone' => 'Terlalu banyak percobaan login gagal. Silakan coba kembali dalam 15 menit.',
        ]);

        $user->refresh();
        $this->assertEquals(5, $user->failed_login_attempts);
        $this->assertNotNull($user->locked_until);
        $this->assertTrue($user->isLocked());

        // Attempt with CORRECT password while still locked is blocked
        $respLocked = $this->post('/login', [
            'phone' => '081234560001',
            'password' => 'Password123',
            'g-recaptcha-response' => 'mock-token',
        ]);
        $respLocked->assertSessionHasErrors([
            'phone' => 'Terlalu banyak percobaan login gagal. Silakan coba kembali dalam 15 menit.',
        ]);
        $this->assertGuest();

        // Advance time 16 minutes -> lockout expired
        $this->travel(16)->minutes();

        $respSuccess = $this->post('/login', [
            'phone' => '081234560001',
            'password' => 'Password123',
            'g-recaptcha-response' => 'mock-token',
        ]);
        $respSuccess->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertEquals(0, $user->failed_login_attempts);
        $this->assertNull($user->locked_until);

        // Audit logs recorded both failures and success
        $this->assertTrue(LoginAttempt::where('user_id', $user->id)->where('successful', false)->count() >= 6);
        $this->assertEquals(1, LoginAttempt::where('user_id', $user->id)->where('successful', true)->count());
    }

    public function test_unregistered_identifier_uses_generic_error_and_is_rate_limited(): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $resp = $this->post('/login', [
                'phone' => '089999990001',
                'password' => 'ApaSaja123',
                'g-recaptcha-response' => 'mock-token',
            ]);
            $resp->assertSessionHasErrors([
                'phone' => 'Email/nomor WhatsApp atau password yang Anda masukkan salah. Silakan periksa kembali.',
            ]);
        }

        $resp5 = $this->post('/login', [
            'phone' => '089999990001',
            'password' => 'ApaSaja123',
            'g-recaptcha-response' => 'mock-token',
        ]);
        $resp5->assertSessionHasErrors([
            'phone' => 'Terlalu banyak percobaan login gagal. Silakan coba kembali dalam 15 menit.',
        ]);

        $this->assertEquals(5, LoginAttempt::where('identifier', '6289999990001')->where('successful', false)->count());
    }

    public function test_duplicate_email_or_phone_registration_is_rejected_with_exact_message(): void
    {
        User::factory()->create([
            'email' => 'dup@perusahaan.co.id',
            'phone' => '081234567777',
            'role' => 'klien',
        ]);

        // Duplicate email via web
        $respEmail = $this->post('/register', [
            'name' => 'Andi Wijaya',
            'company' => 'PT Uji Coba',
            'email' => 'dup@perusahaan.co.id',
            'phone' => '081299998888',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
        ]);
        $respEmail->assertSessionHasErrors([
            'email' => 'Email atau nomor WhatsApp sudah digunakan. Silakan login atau hubungi petugas marketing.',
        ]);

        // Duplicate phone using +62 format via JSON API
        $respPhone = $this->postJson('/register', [
            'name' => 'Andi Wijaya',
            'company' => 'PT Uji Coba',
            'email' => 'baru.unik@perusahaan.co.id',
            'phone' => '+6281234567777',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
        ]);
        $respPhone->assertStatus(422)
            ->assertJsonPath('message', 'Email atau nomor WhatsApp sudah digunakan. Silakan login atau hubungi petugas marketing.');
    }

    public function test_registration_ip_rate_limiter_blocks_excessive_requests(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/register', [
                'name' => 'Test User',
                'company' => 'PT Rate Limit',
                'email' => "rate{$i}@invalid",
                'phone' => '123',
                'password' => 'weak',
                'password_confirmation' => 'weak',
                'terms' => '1',
            ]);
        }

        $resp6 = $this->postJson('/register', [
            'name' => 'Test User',
            'company' => 'PT Rate Limit',
            'email' => 'rate6@perusahaan.co.id',
            'phone' => '081234567890',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
        ]);
        $resp6->assertStatus(429);
    }

    public function test_full_marketing_approval_and_rejection_verification_workflow(): void
    {
        $officer = User::factory()->create([
            'role' => 'officer',
            'email_verified_at' => now(),
            'phone' => '081200001111',
        ]);

        // 1. Register new client -> status pending_verification
        $regResp = $this->post('/register', [
            'name' => 'Siti Rahma',
            'company' => 'PT Maju Jaya',
            'email' => 'siti@majujaya.co.id',
            'phone' => '081355556666',
            'password' => 'RahmaPass123',
            'password_confirmation' => 'RahmaPass123',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
        ]);
        $regResp->assertRedirect(route('verification.pending'));
        $this->assertGuest();

        $pendingClient = User::where('email', 'siti@majujaya.co.id')->firstOrFail();
        $this->assertEquals(User::STATUS_PENDING_VERIFICATION, $pendingClient->account_status);
        $this->assertFalse($pendingClient->is_staff_verified);

        // 2. Pending verification page shows required message
        $this->get(route('verification.pending'))
            ->assertOk()
            ->assertSee('Registrasi berhasil! Akun Anda sedang dalam proses verifikasi oleh tim marketing PRasta Solusi Indonesia. Silakan tunggu konfirmasi sebelum mengakses dashboard.');

        // 3. Pending client CANNOT access client dashboard directly
        $this->actingAs($pendingClient)
            ->get(route('klien.dashboard'))
            ->assertRedirect(route('verification.pending'));
        $this->assertGuest();

        // 4. Marketing CANNOT access officer verification page; old route removed
        $marketing = User::factory()->create(['role' => 'marketing', 'phone' => '081200009991']);
        $this->actingAs($marketing)
            ->get('/marketing/verifikasi-klien')
            ->assertNotFound();
        $this->actingAs($marketing)
            ->get(route('officer.clients.verifications'))
            ->assertRedirect(route('marketing.dashboard'));

        // 5. Officer approves account
        $this->actingAs($officer)
            ->post(route('officer.clients.approve', $pendingClient->id))
            ->assertSessionHas('success');

        $pendingClient->refresh();
        $this->assertEquals(User::STATUS_APPROVED, $pendingClient->account_status);
        $this->assertTrue($pendingClient->is_staff_verified);
        $this->assertEquals($officer->id, $pendingClient->verified_by);
        $this->assertNotNull($pendingClient->verified_at);

        $this->assertDatabaseHas('client_verification_logs', [
            'client_user_id' => $pendingClient->id,
            'actor_user_id' => $officer->id,
            'action' => 'approved',
            'new_status' => User::STATUS_APPROVED,
        ]);

        // 6. Approved client logs in and reaches dashboard
        auth()->logout();
        $loginResp = $this->post('/login', [
            'phone' => '081355556666',
            'password' => 'RahmaPass123',
            'g-recaptcha-response' => 'mock-token',
        ]);
        $loginResp->assertRedirect(route('klien.dashboard'));
        $this->assertAuthenticatedAs($pendingClient);

        // 7. Register another client -> Officer rejects with required reason
        auth()->logout();
        $this->post('/register', [
            'name' => 'Dedi Kurniawan',
            'company' => 'CV Tidak Valid',
            'email' => 'dedi@tidakvalid.co.id',
            'phone' => '081377778888',
            'password' => 'DediPass123',
            'password_confirmation' => 'DediPass123',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
        ])->assertRedirect(route('verification.pending'));

        $rejectedClient = User::where('email', 'dedi@tidakvalid.co.id')->firstOrFail();

        // Reject without reason fails validation
        $this->actingAs($officer)
            ->post(route('officer.clients.reject', $rejectedClient->id), [
                'rejection_reason' => '',
            ])
            ->assertSessionHasErrors(['rejection_reason']);

        // Reject with valid reason succeeds
        $reason = 'Data perusahaan tidak dapat diverifikasi oleh petugas dokumen.';
        $this->actingAs($officer)
            ->post(route('officer.clients.reject', $rejectedClient->id), [
                'rejection_reason' => $reason,
            ])
            ->assertSessionHas('success');

        $rejectedClient->refresh();
        $this->assertEquals(User::STATUS_REJECTED, $rejectedClient->account_status);
        $this->assertEquals($reason, $rejectedClient->rejection_reason);

        // Rejected client CANNOT access dashboard directly
        $this->actingAs($rejectedClient)
            ->get(route('klien.dashboard'))
            ->assertRedirect(route('verification.rejected'));
        $this->assertGuest();

        // Rejected client login redirects to rejection info page showing reason
        $this->post('/login', [
            'phone' => '081377778888',
            'password' => 'DediPass123',
            'g-recaptcha-response' => 'mock-token',
        ])->assertRedirect(route('verification.rejected'));

        $this->get(route('verification.rejected'))
            ->assertOk()
            ->assertSee($reason);

        // Client resubmits -> status returns to pending_verification
        $this->post(route('verification.resubmit'), [
            'name' => 'Dedi Kurniawan',
            'company' => 'PT Valid Sejahtera',
            'phone' => '081377778888',
        ])->assertRedirect(route('verification.pending'));

        $rejectedClient->refresh();
        $this->assertEquals(User::STATUS_PENDING_VERIFICATION, $rejectedClient->account_status);
        $this->assertEquals('PT Valid Sejahtera', $rejectedClient->company_name);
        $this->assertNull($rejectedClient->rejection_reason);

        $this->assertTrue(
            ClientVerificationLog::where('client_user_id', $rejectedClient->id)->where('action', 'rejected')->exists()
        );
        $this->assertTrue(
            ClientVerificationLog::where('client_user_id', $rejectedClient->id)->where('action', 'resubmitted')->exists()
        );
    }

    public function test_officer_verification_page_supports_search_and_status_filter(): void
    {
        $officer = User::factory()->create(['role' => 'officer', 'phone' => '081200001122']);
        $pending = User::factory()->create(['role' => 'klien', 'name' => 'Alpha Pending', 'company_name' => 'PT Alpha', 'phone' => '081211110001']);
        $pending->forceFill(['account_status' => User::STATUS_PENDING_VERIFICATION, 'is_staff_verified' => false])->save();

        $approved = User::factory()->create(['role' => 'klien', 'name' => 'Beta Approved', 'company_name' => 'PT Beta', 'phone' => '081211110002']);
        $approved->forceFill(['account_status' => User::STATUS_APPROVED, 'is_staff_verified' => true])->save();

        $this->actingAs($officer)
            ->get(route('officer.clients.verifications', ['status' => 'pending_verification']))
            ->assertOk()
            ->assertSee('Alpha Pending')
            ->assertDontSee('Beta Approved');

        $this->actingAs($officer)
            ->get(route('officer.clients.verifications', ['q' => 'PT Beta']))
            ->assertOk()
            ->assertSee('Beta Approved')
            ->assertDontSee('Alpha Pending');
    }

    public function test_forgot_password_via_whatsapp_sent_by_officer_and_reset_works(): void
    {
        $officer = User::factory()->create(['role' => 'officer', 'phone' => '081200008801']);
        $client = User::factory()->create([
            'role' => 'klien',
            'name' => 'Rina Reset',
            'phone' => '081233334444',
            'password' => Hash::make('LamaPass123'),
            'email_verified_at' => now(),
        ]);

        // 1. Klien mengajukan lupa password pakai nomor WA
        $this->post(route('password.forgot.post'), [
            'phone' => '081233334444',
        ])->assertSessionHas('success');

        $resetReq = \App\Models\PasswordResetRequest::where('phone', '081233334444')->firstOrFail();
        $this->assertEquals('pending', $resetReq->status);
        $this->assertEquals($client->id, $resetReq->user_id);

        // 2. Officer membuka halaman lupa password & mengirim link via WA
        $this->actingAs($officer)
            ->get(route('officer.password-resets.index'))
            ->assertOk()
            ->assertSee('Rina Reset');

        $this->actingAs($officer)
            ->post(route('officer.password-resets.send', $resetReq->id))
            ->assertSessionHas('success')
            ->assertSessionHas('wa_reset_link')
            ->assertSessionHas('wa_me_url');

        $resetReq->refresh();
        $this->assertEquals('link_sent', $resetReq->status);
        $this->assertNotNull($resetReq->token);
        $token = $resetReq->token;

        // 3. Klien membuka link & mengganti password baru
        auth()->logout();
        $this->get(route('password.reset.form', ['token' => $token]))
            ->assertOk()
            ->assertSee('Buat Password Baru');

        $this->post(route('password.reset.post', ['token' => $token]), [
            'password' => 'BaruPass999',
            'password_confirmation' => 'BaruPass999',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $resetReq->refresh();
        $this->assertEquals('completed', $resetReq->status);
        $this->assertNull($resetReq->token);

        // 4. Klien login dengan password baru berhasil
        $this->post('/login', [
            'phone' => '081233334444',
            'password' => 'BaruPass999',
            'g-recaptcha-response' => 'mock-token',
        ])->assertRedirect(route('klien.dashboard'));
        $this->assertAuthenticatedAs($client);
    }

    public function test_client_must_complete_profile_before_ordering_service(): void
    {
        $category = \App\Models\Category::create([
            'name' => 'Standar Nasional',
            'slug' => 'standar-nasional',
        ]);
        $service = \App\Models\Service::create([
            'category_id' => $category->id,
            'name' => 'Sertifikasi SNI',
            'slug' => 'sertifikasi-sni',
            'price' => 25000000,
        ]);

        $client = User::factory()->create([
            'role' => 'klien',
            'name' => 'Putri Amelia',
            'email' => 'putri.gate@example.com',
            'phone' => '081299990011',
            'company_name' => 'PT Indo Makmur',
            'address' => null,
            'email_verified_at' => now(),
        ]);

        // 1. Akses halaman checkout ditolak & diarahkan ke profil
        $this->actingAs($client)
            ->get(route('klien.checkout.show', $service->slug))
            ->assertRedirect(route('klien.profile.edit'))
            ->assertSessionHas('warning');

        // 2. Submit POST checkout langsung juga ditolak
        $this->actingAs($client)
            ->post(route('klien.order.checkout'), [
                'service_id' => $service->id,
            ])
            ->assertRedirect(route('klien.profile.edit'))
            ->assertSessionHas('warning');

        // 3. Lengkapi profil -> otomatis kembali ke checkout
        $this->actingAs($client)
            ->put(route('klien.profile.update'), [
                'name' => 'Putri Amelia',
                'email' => 'putri.gate@example.com',
                'phone' => '081299990011',
                'company_name' => 'PT Indo Makmur',
                'address' => 'Jl. Sudirman No. 123, Jakarta Selatan',
            ])
            ->assertRedirect(route('klien.checkout.show', $service->slug));

        $client->refresh();
        $this->assertTrue($client->isProfileComplete());

        // 4. Sekarang halaman checkout dapat dibuka
        $this->actingAs($client)
            ->get(route('klien.checkout.show', $service->slug))
            ->assertOk()
            ->assertSee('Sertifikasi SNI');
    }

    public function test_password_change_in_profile_notifies_officer_and_logs_whatsapp(): void
    {
        $officer = User::factory()->create(['role' => 'officer', 'phone' => '081200007701']);
        $client = User::factory()->create([
            'role' => 'klien',
            'name' => 'Putri Sandi',
            'company_name' => 'PT Indo Makmur',
            'phone' => '081288887766',
            'password' => Hash::make('LamaSandi123'),
            'email_verified_at' => now(),
        ]);

        \Illuminate\Support\Facades\Log::spy();

        $this->actingAs($client)
            ->put(route('klien.profile.password'), [
                'current_password' => 'LamaSandi123',
                'password' => 'BaruSandi456',
                'password_confirmation' => 'BaruSandi456',
            ])
            ->assertRedirect(route('klien.profile.edit'))
            ->assertSessionHas('success');

        // Notifikasi in-app tersimpan untuk petugas dokumen/officer
        $this->assertDatabaseHas('notifications', [
            'user_id' => $officer->id,
            'type' => 'client_password_changed',
            'reference_type' => 'user',
            'reference_id' => $client->id,
        ]);

        // Notifikasi WhatsApp otomatis ter-dispatch ke nomor WA klien
        \Illuminate\Support\Facades\Log::shouldHaveReceived('info')
            ->withArgs(fn (string $msg) => str_contains($msg, '6281288887766') && str_contains($msg, 'berhasil diubah'));
    }

    public function test_profile_hides_role_box_and_help_center_replaces_email_with_web_chat(): void
    {
        $client = User::factory()->create([
            'role' => 'klien',
            'email_verified_at' => now(),
            'address' => 'Jl. Merdeka No. 1',
        ]);

        $this->actingAs($client)
            ->get(route('klien.profile.edit'))
            ->assertOk()
            ->assertDontSee('Role &amp; Hak Akses Akun', false);

        $this->actingAs($client)
            ->get(route('klien.orders.index'))
            ->assertOk()
            ->assertDontSee('prastasolusi.indonesia@gmail.com')
            ->assertSee('Chat / Tanya di Web')
            ->assertSee(route('klien.consultations.index'), false);
    }

    public function test_unpaid_order_disables_manage_button_and_blocks_document_upload(): void
    {
        $category = \App\Models\Category::create([
            'name' => 'BPOM & Kosmetik',
            'slug' => 'bpom-kosmetik',
        ]);
        $service = \App\Models\Service::create([
            'category_id' => $category->id,
            'name' => 'Izin Edar Obat Bahan Alam',
            'slug' => 'izin-edar-oba',
            'price' => 50000000,
        ]);
        $req = \App\Models\ServiceRequirement::create([
            'service_id' => $service->id,
            'document_name' => 'NIB OSS-RBA',
            'document_type' => 'Dokumen Legalitas',
            'is_mandatory' => true,
        ]);

        $client = User::factory()->create([
            'role' => 'klien',
            'email_verified_at' => now(),
            'address' => 'Jl. Sudirman No. 1',
        ]);

        $order = \App\Models\Order::create([
            'order_number' => 'ORD-TEST-UNPAID',
            'user_id' => $client->id,
            'service_id' => $service->id,
            'base_price' => 50000000,
            'total_cost' => 50000000,
            'status' => 'pending',
        ]);

        // 1. Tombol Kelola Proyek & Dokumen nonaktif (disabled)
        $this->actingAs($client)
            ->get(route('klien.projects.index'))
            ->assertOk()
            ->assertSee('disabled', false)
            ->assertDontSee('href="'.route('klien.projects.show', $order->id).'"', false);

        // 2. Halaman detail proyek mengunci unggah dokumen
        $this->actingAs($client)
            ->get(route('klien.projects.show', $order->id))
            ->assertOk()
            ->assertSee('Unggah Dokumen Terkunci');

        // 3. Upload dokumen langsung via POST ditolak sebelum pembayaran divalidasi
        $file = \Illuminate\Http\UploadedFile::fake()->create('nib.pdf', 100, 'application/pdf');
        $this->actingAs($client)
            ->post(route('klien.projects.documents.upload', $order->id), [
                'service_requirement_id' => $req->id,
                'document_file' => $file,
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('client_documents', [
            'order_id' => $order->id,
        ]);
    }

    public function test_consultation_reply_creates_notification_with_direct_answer_link(): void
    {
        $marketing = User::factory()->create(['role' => 'marketing', 'phone' => '081200006601']);
        $client = User::factory()->create(['role' => 'klien', 'email_verified_at' => now()]);

        $consultation = \App\Models\FreeConsultation::create([
            'user_id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
            'phone' => $client->phone,
            'subject' => 'Tanya Syarat NIB',
            'message' => 'Apakah NIB wajib untuk sertifikasi halal?',
            'status' => 'pending',
        ]);

        $this->actingAs($marketing)
            ->post(route('marketing.consultation.reply', $consultation->id), [
                'status' => 'responded',
                'response' => 'Ya, NIB OSS-RBA wajib dilampirkan.',
            ])
            ->assertSessionHas('success');

        $expectedUrl = route('klien.consultations.index').'#konsultasi-'.$consultation->id;
        $this->assertDatabaseHas('notifications', [
            'user_id' => $client->id,
            'type' => 'consultation_replied',
            'action_url' => $expectedUrl,
        ]);

        $this->actingAs($client)
            ->get(route('klien.consultations.index'))
            ->assertOk()
            ->assertSee('id="konsultasi-'.$consultation->id.'"', false)
            ->assertSee('Ya, NIB OSS-RBA wajib dilampirkan.');
    }

    public function test_user_cannot_mass_assign_account_status_or_lockout_fields(): void
    {
        $user = new User([
            'name' => 'Hacker',
            'email' => 'hacker@test.com',
            'phone' => '081299990000',
            'password' => 'Pass1234',
            'account_status' => 'approved',
            'is_staff_verified' => true,
            'failed_login_attempts' => 0,
        ]);

        $this->assertNull($user->getAttributes()['account_status'] ?? null);
        $this->assertNull($user->getAttributes()['is_staff_verified'] ?? null);
        $this->assertNull($user->getAttributes()['failed_login_attempts'] ?? null);
    }

    public function test_registration_daily_limit_by_device_and_email(): void
    {
        $itelHeaders = [
            'User-Agent' => 'Mozilla/5.0 (Linux; Android 13; itel P55 5G Build/TP1A.220624.014) AppleWebKit/537.36 Chrome/120.0.0.0 Mobile Safari/537.36',
            'Accept' => 'application/json',
        ];
        $samsungHeaders = [
            'User-Agent' => 'Mozilla/5.0 (Linux; Android 14; SM-A546E Build/UP1A.231005.007) AppleWebKit/537.36 Chrome/120.0.0.0 Mobile Safari/537.36',
            'Accept' => 'application/json',
        ];

        // 1. Pendaftaran pertama dari itel P55 5G berhasil & nama perangkat terdeteksi
        $resp1 = $this->withHeaders($itelHeaders)->postJson('/register', [
            'name' => 'Satu Pertama',
            'company' => 'PT Pertama',
            'email' => 'satu@itel.test',
            'phone' => '081211112201',
            'password' => 'Pass1234',
            'password_confirmation' => 'Pass1234',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
            'device_fingerprint' => 'itel-fp-001',
        ]);
        $resp1->assertStatus(201);
        $this->assertDatabaseHas('registration_logs', [
            'email' => 'satu@itel.test',
            'device_name' => 'itel P55 5G',
        ]);

        // 2. Email sama + perangkat sama hari ini ditolak (maks 1x/hari)
        $respSameEmail = $this->withHeaders($itelHeaders)->postJson('/register', [
            'name' => 'Satu Ulang',
            'company' => 'PT Pertama',
            'email' => 'satu@itel.test',
            'phone' => '081211112202',
            'password' => 'Pass1234',
            'password_confirmation' => 'Pass1234',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
            'device_fingerprint' => 'itel-fp-001',
        ]);
        $respSameEmail->assertStatus(429)
            ->assertJsonFragment([
                'message' => 'Email ini sudah digunakan untuk mendaftar hari ini dari perangkat yang sama (itel P55 5G). Silakan coba kembali besok atau hubungi petugas marketing.',
            ]);

        // 3. Email berbeda & no WA berbeda, perangkat sama (ke-2) -> BERHASIL (maks 2x/hari)
        $resp2 = $this->withHeaders($itelHeaders)->postJson('/register', [
            'name' => 'Dua Kedua',
            'company' => 'PT Kedua',
            'email' => 'dua@itel.test',
            'phone' => '081211112203',
            'password' => 'Pass1234',
            'password_confirmation' => 'Pass1234',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
            'device_fingerprint' => 'itel-fp-001',
        ]);
        $resp2->assertStatus(201);

        // 4. Pendaftaran ke-3 di hari yang sama dari itel P55 5G -> DITOLAK (maks 2x/hari)
        $resp3 = $this->withHeaders($itelHeaders)->postJson('/register', [
            'name' => 'Tiga Ketiga',
            'company' => 'PT Ketiga',
            'email' => 'tiga@itel.test',
            'phone' => '081211112204',
            'password' => 'Pass1234',
            'password_confirmation' => 'Pass1234',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
            'device_fingerprint' => 'itel-fp-001',
        ]);
        $resp3->assertStatus(429)
            ->assertJsonFragment([
                'message' => 'Perangkat ini (itel P55 5G) telah mencapai batas maksimal 2 kali pendaftaran akun baru hari ini. Silakan coba kembali besok.',
            ]);

        // 5. Perangkat berbeda (SM-A546E) tetap bisa mendaftar di hari yang sama
        $respOtherDevice = $this->withHeaders($samsungHeaders)->postJson('/register', [
            'name' => 'Empat Lain',
            'company' => 'PT Keempat',
            'email' => 'empat@samsung.test',
            'phone' => '081211112205',
            'password' => 'Pass1234',
            'password_confirmation' => 'Pass1234',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
            'device_fingerprint' => 'samsung-fp-002',
        ]);
        $respOtherDevice->assertStatus(201);
        $this->assertDatabaseHas('registration_logs', [
            'email' => 'empat@samsung.test',
            'device_name' => 'SM-A546E',
        ]);

        // 6. Hari berikutnya perangkat itel P55 5G bisa mendaftar lagi
        $this->travel(1)->day();
        $respNextDay = $this->withHeaders($itelHeaders)->postJson('/register', [
            'name' => 'Lima Besok',
            'company' => 'PT Kelima',
            'email' => 'lima@itel.test',
            'phone' => '081211112206',
            'password' => 'Pass1234',
            'password_confirmation' => 'Pass1234',
            'terms' => '1',
            'g-recaptcha-response' => 'mock-token',
            'device_fingerprint' => 'itel-fp-001',
        ]);
        $respNextDay->assertStatus(201);
    }
}
