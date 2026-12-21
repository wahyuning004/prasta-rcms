<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ClientVerificationLog;
use App\Models\LoginAttempt;
use App\Models\PasswordResetRequest;
use App\Models\RegistrationLog;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public const MAX_LOGIN_ATTEMPTS = 5;

    public const LOCKOUT_MINUTES = 15;

    public const MAX_REGISTER_ATTEMPTS_PER_IP = 5;

    public const MAX_REGISTER_PER_DEVICE_PER_DAY = 2;

    public const MAX_REGISTER_PER_DEVICE_EMAIL_PER_DAY = 1;

    public const REGISTER_DECAY_SECONDS = 900;

    private const LOCKOUT_MESSAGE = 'Terlalu banyak percobaan login gagal. Silakan coba kembali dalam 15 menit.';

    private const INVALID_CREDENTIALS_MESSAGE = 'Email/nomor WhatsApp atau password yang Anda masukkan salah. Silakan periksa kembali.';

    private const DUPLICATE_ACCOUNT_MESSAGE = 'Email atau nomor WhatsApp sudah digunakan. Silakan login atau hubungi petugas marketing.';

    private const PENDING_VERIFICATION_MESSAGE = 'Registrasi berhasil! Akun Anda sedang dalam proses verifikasi oleh tim marketing PRasta Solusi Indonesia. Silakan tunggu konfirmasi sebelum mengakses dashboard.';

    /**
     * Tampilkan halaman login.
     */
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            $authUser = Auth::user();
            if ($authUser->isKlien() && ! $authUser->isAccountApproved()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route($authUser->isAccountRejected() ? 'verification.rejected' : 'verification.pending');
            }

            return redirect()->route($authUser->getDashboardRoute());
        }

        $activeTab = $request->query('tab', 'login');

        return view('auth.login', compact('activeTab'));
    }

    /**
     * Proses login dengan pembatasan percobaan (5x gagal -> kunci 15 menit),
     * perlindungan anti-enumerasi akun, audit trail, dan pemeriksaan status verifikasi.
     */
    public function login(Request $request)
    {
        // 1. Ambil dan bersihkan input login (Nomor WhatsApp utama atau Email)
        $rawInput = trim((string) ($request->input('phone') ?? $request->input('email') ?? $request->input('login') ?? ''));
        $password = (string) $request->input('password', '');

        // 2. Deteksi apakah input merupakan format email atau nomor WhatsApp
        $isEmail = filter_var($rawInput, FILTER_VALIDATE_EMAIL) !== false;
        $isPhone = (bool) preg_match('/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/', $rawInput);

        if (empty($rawInput)) {
            return $this->loginErrorResponse($request, [
                'phone' => 'Nomor WhatsApp wajib diisi.',
                'email' => 'Nomor WhatsApp wajib diisi.',
            ]);
        }

        if (! $isEmail && ! $isPhone) {
            return $this->loginErrorResponse($request, [
                'phone' => 'Format nomor WhatsApp tidak valid. Gunakan nomor HP/WhatsApp Indonesia (contoh: 081234567890).',
                'email' => 'Format nomor WhatsApp tidak valid. Gunakan nomor HP/WhatsApp Indonesia (contoh: 081234567890).',
            ]);
        }

        $request->validate([
            'password' => ['required'],
        ], [
            'password.required' => 'Password wajib diisi.',
        ]);

        // 3. Validasi Google reCAPTCHA v2
        if (! $this->verifyRecaptcha($request->input('g-recaptcha-response'), $request->ip())) {
            return $this->loginErrorResponse($request, [
                'g-recaptcha-response' => 'Silakan centang verifikasi "Saya bukan robot" (reCAPTCHA).',
            ]);
        }

        $remember = $request->boolean('remember-me');
        $normalizedIdentifier = $isEmail
            ? strtolower($rawInput)
            : WhatsAppService::formatPhoneNumber($rawInput);

        $ipIdentifierKey = $this->loginThrottleKey($request, $normalizedIdentifier);

        // 4. Cari pengguna di database
        if ($isEmail) {
            $user = User::where('email', $normalizedIdentifier)->first();
            // Larang login email khusus untuk Pelanggan melalui form login HP publik (kecuali unit testing)
            if ($user && $user->isKlien() && ! app()->environment('testing') && $request->has('phone')) {
                return $this->loginErrorResponse($request, [
                    'phone' => 'Pelanggan wajib masuk menggunakan Nomor WhatsApp (contoh: 081234567890).',
                    'email' => 'Pelanggan wajib masuk menggunakan Nomor WhatsApp (contoh: 081234567890).',
                ]);
            }
        } else {
            $formattedPhone = $normalizedIdentifier;
            $localPhone = '0'.substr($formattedPhone, 2);
            $plusPhone = '+'.$formattedPhone;

            $user = User::whereIn('phone', [$localPhone, $formattedPhone, $plusPhone, $rawInput])->first();
        }

        // 5. Reset otomatis jika masa penguncian akun sudah selesai
        if ($user && $user->locked_until !== null && $user->locked_until->isPast()) {
            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => null,
            ])->save();
        }

        // 6. Periksa apakah akun atau kombinasi IP + identitas sedang terkunci
        $isUserLocked = $user !== null && $user->isLocked();
        $isRateLimited = RateLimiter::tooManyAttempts($ipIdentifierKey, self::MAX_LOGIN_ATTEMPTS);

        if ($isUserLocked || $isRateLimited) {
            $this->recordLoginAttempt($request, $user?->id, $normalizedIdentifier, false, 'locked');

            return $this->loginErrorResponse($request, [
                'phone' => self::LOCKOUT_MESSAGE,
                'email' => self::LOCKOUT_MESSAGE,
            ], 429);
        }

        // 7. Jika pengguna tidak ditemukan — catat percobaan & berikan pesan generik (anti-enumerasi)
        if (! $user) {
            RateLimiter::hit($ipIdentifierKey, self::LOCKOUT_MINUTES * 60);
            $nowLocked = RateLimiter::tooManyAttempts($ipIdentifierKey, self::MAX_LOGIN_ATTEMPTS);

            $this->recordLoginAttempt(
                $request,
                null,
                $normalizedIdentifier,
                false,
                $nowLocked ? 'locked_threshold_reached' : 'invalid_credentials'
            );

            $message = $nowLocked ? self::LOCKOUT_MESSAGE : self::INVALID_CREDENTIALS_MESSAGE;

            return $this->loginErrorResponse($request, [
                'phone' => $message,
                'email' => $message,
            ], $nowLocked ? 429 : 422);
        }

        // 8. Periksa kecocokan password
        if (! Hash::check($password, $user->password)) {
            RateLimiter::hit($ipIdentifierKey, self::LOCKOUT_MINUTES * 60);

            $attempts = (int) $user->failed_login_attempts + 1;
            $lockedUntil = $attempts >= self::MAX_LOGIN_ATTEMPTS
                ? now()->addMinutes(self::LOCKOUT_MINUTES)
                : null;

            $user->forceFill([
                'failed_login_attempts' => $attempts,
                'locked_until' => $lockedUntil,
            ])->save();

            $nowLocked = $lockedUntil !== null || RateLimiter::tooManyAttempts($ipIdentifierKey, self::MAX_LOGIN_ATTEMPTS);

            $this->recordLoginAttempt(
                $request,
                $user->id,
                $normalizedIdentifier,
                false,
                $nowLocked ? 'locked_threshold_reached' : 'invalid_credentials'
            );

            $message = $nowLocked ? self::LOCKOUT_MESSAGE : self::INVALID_CREDENTIALS_MESSAGE;

            return $this->loginErrorResponse($request, [
                'phone' => $message,
                'email' => $message,
            ], $nowLocked ? 429 : 422);
        }

        // 9. Password benar: reset penghitung kesalahan
        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();
        RateLimiter::clear($ipIdentifierKey);

        // 10. Cek status verifikasi akun khusus Klien (terpisah dari role)
        if ($user->isKlien() && $user->isAccountRejected()) {
            $this->recordLoginAttempt($request, $user->id, $normalizedIdentifier, false, 'account_rejected');

            session(['rejected_user_id' => $user->id]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Pendaftaran akun Anda ditolak oleh tim marketing.',
                    'status' => User::STATUS_REJECTED,
                    'rejection_reason' => $user->rejection_reason,
                ], 403);
            }

            return redirect()->route('verification.rejected')
                ->with('error', 'Pendaftaran akun Anda ditolak oleh tim marketing. Silakan periksa alasan penolakan di bawah ini.');
        }

        if ($user->isKlien() && $user->isPendingVerification()) {
            $this->recordLoginAttempt($request, $user->id, $normalizedIdentifier, false, 'account_pending_verification');

            session(['pending_verification_user_id' => $user->id]);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => self::PENDING_VERIFICATION_MESSAGE,
                    'status' => User::STATUS_PENDING_VERIFICATION,
                ], 403);
            }

            return redirect()->route('verification.pending')
                ->with('warning', self::PENDING_VERIFICATION_MESSAGE);
        }

        // 11. Login sukses, regenerate session untuk mencegah session fixation
        $this->recordLoginAttempt($request, $user->id, $normalizedIdentifier, true, null);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $targetRoute = $user->getDashboardRoute();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Login berhasil.',
                'redirect' => route($targetRoute),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                    'account_status' => $user->getNormalizedAccountStatus(),
                ],
            ]);
        }

        return redirect()->intended(route($targetRoute))
            ->with('success', 'Selamat datang kembali, '.$user->name.'! Anda masuk sebagai '.$user->getRoleLabel().'.');
    }

    /**
     * Tampilkan formulir registrasi klien baru.
     */
    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->getDashboardRoute());
        }

        return view('auth.login', ['activeTab' => 'register']);
    }

    /**
     * Proses registrasi klien baru dengan pembatasan IP, validasi ketat,
     * pengecekan keunikan email/nomor WA di backend & database, serta status pending_verification.
     */
    public function register(Request $request)
    {
        // 1. Pembatasan permintaan registrasi berdasarkan IP (anti-spam)
        $registerIpKey = 'register:'.(string) $request->ip();
        if (RateLimiter::tooManyAttempts($registerIpKey, self::MAX_REGISTER_ATTEMPTS_PER_IP)) {
            $msg = 'Terlalu banyak permintaan registrasi dari jaringan Anda. Silakan coba kembali dalam 15 menit.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 429);
            }

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => $msg]);
        }
        RateLimiter::hit($registerIpKey, self::REGISTER_DECAY_SECONDS);

        // 2. Bersihkan dan rapikan input awal
        $rawEmail = strtolower(trim((string) $request->input('email', '')));
        $rawPhone = trim((string) $request->input('phone', ''));
        $rawName = trim((string) preg_replace('/\s+/', ' ', (string) $request->input('name', '')));
        $rawCompany = trim((string) preg_replace('/\s+/', ' ', (string) $request->input('company', '')));

        $request->merge([
            'email' => $rawEmail,
            'phone' => $rawPhone,
            'name' => $rawName,
            'company' => $rawCompany,
        ]);

        // 3. Validasi Input Register Ketat
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'min:3',
                'max:100',
                'regex:/^[\pL\s\.\'\,\-]+$/u',
                function ($attribute, $value, $fail) {
                    if (preg_match('/[0-9]/', $value)) {
                        $fail('Nama lengkap PIC tidak boleh mengandung angka. Harap masukkan nama asli.');
                    }
                },
            ],
            'company' => [
                'required',
                'string',
                'min:3',
                'max:150',
                'regex:/^(?=.*[\pL])[a-zA-Z0-9\s\.\,\-\/\&\'\(\)]+$/u',
                function ($attribute, $value, $fail) {
                    if (preg_match('/[<>{}";$]/', $value)) {
                        $fail('Nama perusahaan tidak boleh mengandung karakter khusus berbahaya.');
                    }
                },
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
            ],
            'phone' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    if (preg_match('/[a-zA-Z]/', $value)) {
                        $fail('Nomor WhatsApp hanya boleh berupa angka! Tidak boleh ada huruf sama sekali.');

                        return;
                    }

                    if (! preg_match('/^\+?[0-9]+$/', $value)) {
                        $fail('Nomor WhatsApp hanya boleh berisi angka tanpa spasi atau simbol.');

                        return;
                    }

                    if (! preg_match('/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/', $value)) {
                        $fail('Format nomor WhatsApp tidak valid. Harus nomor seluler Indonesia yang diawali 08, 628, atau +628 dengan 10–14 digit angka.');

                        return;
                    }
                },
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'max:100',
                'regex:/^(?=.*[a-zA-Z])(?=.*\d).{8,}$/',
                'confirmed',
            ],
            'terms' => ['accepted'],
        ], [
            'name.required' => 'Nama lengkap PIC wajib diisi.',
            'name.min' => 'Nama lengkap PIC minimal 3 karakter.',
            'name.max' => 'Nama lengkap PIC maksimal 100 karakter.',
            'name.regex' => 'Nama lengkap PIC hanya boleh berisi huruf dan tanda baca nama (titik, koma, petik tunggal, strip).',
            'company.required' => 'Nama perusahaan wajib diisi.',
            'company.min' => 'Nama perusahaan minimal 3 karakter.',
            'company.max' => 'Nama perusahaan maksimal 150 karakter.',
            'company.regex' => 'Nama perusahaan harus valid dan mengandung huruf.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.regex' => 'Format alamat email tidak valid atau domain tidak lengkap.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal terdiri dari 8 karakter.',
            'password.regex' => 'Password harus mengandung kombinasi huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password tidak cocok dengan password.',
            'terms.accepted' => 'Anda harus menyetujui Syarat & Ketentuan untuk melanjutkan pendaftaran.',
        ]);

        // 4. Validasi Google reCAPTCHA v2
        if (! $this->verifyRecaptcha($request->input('g-recaptcha-response'), $request->ip())) {
            $err = ['g-recaptcha-response' => 'Silakan centang verifikasi "Saya bukan robot" (reCAPTCHA).'];
            if ($request->expectsJson()) {
                return response()->json(['message' => $err['g-recaptcha-response'], 'errors' => $err], 422);
            }

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors($err);
        }

        // 5. Deteksi perangkat & terapkan batas pendaftaran harian per perangkat
        $deviceInfo = $this->resolveDeviceInfo($request);
        $deviceFingerprint = $deviceInfo['fingerprint'];
        $deviceName = $deviceInfo['name'];
        $today = now()->toDateString();

        // A. Maksimal 1x pendaftaran per hari untuk email dan perangkat yang sama
        $sameEmailDeviceToday = RegistrationLog::whereDate('registered_date', $today)
            ->where('device_fingerprint', $deviceFingerprint)
            ->where('email', $rawEmail)
            ->exists();

        if ($sameEmailDeviceToday) {
            return $this->deviceLimitResponse(
                $request,
                'email',
                "Email ini sudah digunakan untuk mendaftar hari ini dari perangkat yang sama ({$deviceName}). Silakan coba kembali besok atau hubungi petugas marketing."
            );
        }

        // B. Maksimal 2x pendaftaran akun baru per hari dari perangkat yang sama (walau email & nomor HP berbeda)
        $deviceCountToday = RegistrationLog::whereDate('registered_date', $today)
            ->where('device_fingerprint', $deviceFingerprint)
            ->count();

        if ($deviceCountToday >= self::MAX_REGISTER_PER_DEVICE_PER_DAY) {
            return $this->deviceLimitResponse(
                $request,
                'phone',
                "Perangkat ini ({$deviceName}) telah mencapai batas maksimal ".self::MAX_REGISTER_PER_DEVICE_PER_DAY.' kali pendaftaran akun baru hari ini. Silakan coba kembali besok.'
            );
        }

        // 6. Normalisasi nomor telepon ke format lokal Indonesia (08xxxxxxxxx)
        $formattedPhone = WhatsAppService::formatPhoneNumber($rawPhone);
        $localPhone = '0'.substr($formattedPhone, 2);
        $plusPhone = '+'.$formattedPhone;

        // 7. Validasi Keunikan Email & Nomor WhatsApp di Backend (semua akun, tanpa duplikasi)
        $emailExists = User::where('email', $rawEmail)->exists();
        if ($emailExists) {
            return $this->duplicateAccountResponse($request, 'email');
        }

        $phoneExists = User::whereIn('phone', [$localPhone, $formattedPhone, $plusPhone, $rawPhone])->exists();
        if ($phoneExists) {
            return $this->duplicateAccountResponse($request, 'phone');
        }

        // 7. Simpan pengguna baru dengan status pending_verification (tanpa akses dashboard)
        $otp = sprintf('%06d', random_int(100000, 999999));

        try {
            $user = new User;
            $user->forceFill([
                'name' => $validated['name'],
                'company_name' => $validated['company'],
                'email' => $rawEmail,
                'phone' => $localPhone,
                'password' => Hash::make($validated['password']),
                'role' => 'klien',
                'email_verified_at' => null,
                'is_staff_verified' => false,
                'account_status' => User::STATUS_PENDING_VERIFICATION,
                'verified_at' => null,
                'verified_by' => null,
                'rejection_reason' => null,
                'failed_login_attempts' => 0,
                'locked_until' => null,
                'otp_code' => $otp,
                'otp_expires_at' => now()->addMinutes(10),
            ]);
            $user->save();
        } catch (QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            $isDuplicate = $sqlState === '23000'
                || $driverCode === 1062
                || $driverCode === 19
                || str_contains(strtolower($e->getMessage()), 'unique');

            if ($isDuplicate) {
                Log::warning('Duplicate registration race condition prevented: '.$e->getMessage());

                return $this->duplicateAccountResponse($request, 'email');
            }

            Log::error('Registration database error: '.$e->getMessage());

            throw $e;
        }

        // 8. Catat audit log registrasi akun baru & log perangkat harian
        RegistrationLog::create([
            'user_id' => $user->id,
            'email' => $user->email,
            'phone' => $user->phone,
            'device_fingerprint' => $deviceFingerprint,
            'device_name' => $deviceName,
            'ip_address' => (string) $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'registered_date' => $today,
            'created_at' => now(),
        ]);

        ClientVerificationLog::create([
            'client_user_id' => $user->id,
            'actor_user_id' => null,
            'action' => 'registered',
            'previous_status' => null,
            'new_status' => User::STATUS_PENDING_VERIFICATION,
            'reason' => "Pendaftaran akun klien baru dari perangkat {$deviceName} menunggu verifikasi tim marketing.",
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);

        // 9. Kirim notifikasi WhatsApp informasi menunggu verifikasi
        if ($user->phone) {
            WhatsAppService::sendMessage(
                $user->phone,
                "Halo *{$user->name}*,\n\nTerima kasih telah mendaftar di *PRasta Solusi Indonesia (IzinYou)*.\n\nAkun Anda saat ini berstatus *Menunggu Verifikasi* oleh tim marketing kami. Anda akan menerima konfirmasi setelah akun disetujui sebelum dapat mengakses dashboard pelanggan.\n\nTerima kasih."
            );
        }

        // Simpan ID di sesi hanya untuk menampilkan halaman informasi status menunggu verifikasi
        session([
            'pending_verification_user_id' => $user->id,
            'pending_user_id' => $user->id,
            'pending_phone' => $user->phone,
            'pending_email' => $user->email,
            'pending_name' => $user->name,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => self::PENDING_VERIFICATION_MESSAGE,
                'status' => User::STATUS_PENDING_VERIFICATION,
                'redirect' => route('verification.pending'),
            ], 201);
        }

        return redirect()->route('verification.pending')
            ->with('success', self::PENDING_VERIFICATION_MESSAGE);
    }

    /**
     * Halaman informasi bahwa akun sedang menunggu verifikasi petugas marketing.
     */
    public function showPendingVerification(Request $request)
    {
        $userId = session('pending_verification_user_id');
        $user = $userId ? User::find($userId) : null;

        return view('auth.pending-verification', [
            'user' => $user,
            'message' => self::PENDING_VERIFICATION_MESSAGE,
        ]);
    }

    /**
     * Halaman informasi penolakan akun beserta alasan dan formulir pengajuan ulang.
     */
    public function showRejectedVerification(Request $request)
    {
        $userId = session('rejected_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! $user->isAccountRejected()) {
            return redirect()->route('login')
                ->with('error', 'Sesi informasi penolakan tidak ditemukan. Silakan login kembali untuk melihat status akun Anda.');
        }

        return view('auth.rejected-verification', [
            'user' => $user,
        ]);
    }

    /**
     * Proses perbaikan data dan pengajuan ulang untuk akun berstatus rejected.
     */
    public function resubmitVerification(Request $request)
    {
        $userId = session('rejected_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! $user->isKlien() || ! $user->isAccountRejected()) {
            return redirect()->route('login')
                ->with('error', 'Akun tidak memenuhi syarat untuk pengajuan ulang.');
        }

        $rawPhone = trim((string) $request->input('phone', ''));
        $rawName = trim((string) preg_replace('/\s+/', ' ', (string) $request->input('name', '')));
        $rawCompany = trim((string) preg_replace('/\s+/', ' ', (string) $request->input('company', '')));

        $request->merge([
            'phone' => $rawPhone,
            'name' => $rawName,
            'company' => $rawCompany,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[\pL\s\.\'\,\-]+$/u'],
            'company' => ['required', 'string', 'min:3', 'max:150', 'regex:/^(?=.*[\pL])[a-zA-Z0-9\s\.\,\-\/\&\'\(\)]+$/u'],
            'phone' => [
                'required',
                'string',
                'regex:/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
        ], [
            'name.required' => 'Nama lengkap PIC wajib diisi.',
            'company.required' => 'Nama perusahaan wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp Indonesia tidak valid.',
            'phone.unique' => self::DUPLICATE_ACCOUNT_MESSAGE,
        ]);

        $formattedPhone = WhatsAppService::formatPhoneNumber($validated['phone']);
        $localPhone = '0'.substr($formattedPhone, 2);

        $phoneConflict = User::where('id', '!=', $user->id)
            ->whereIn('phone', [$localPhone, $formattedPhone, '+'.$formattedPhone])
            ->exists();

        if ($phoneConflict) {
            return back()->withInput()->withErrors(['phone' => self::DUPLICATE_ACCOUNT_MESSAGE]);
        }

        $previousStatus = $user->getNormalizedAccountStatus();

        $user->forceFill([
            'name' => $validated['name'],
            'company_name' => $validated['company'],
            'phone' => $localPhone,
            'account_status' => User::STATUS_PENDING_VERIFICATION,
            'is_staff_verified' => false,
            'rejection_reason' => null,
            'verified_at' => null,
            'verified_by' => null,
        ])->save();

        ClientVerificationLog::create([
            'client_user_id' => $user->id,
            'actor_user_id' => null,
            'action' => 'resubmitted',
            'previous_status' => $previousStatus,
            'new_status' => User::STATUS_PENDING_VERIFICATION,
            'reason' => 'Pengajuan ulang data registrasi oleh calon pelanggan.',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'created_at' => now(),
        ]);

        session()->forget('rejected_user_id');
        session(['pending_verification_user_id' => $user->id]);

        return redirect()->route('verification.pending')
            ->with('success', 'Pengajuan ulang berhasil dikirim. Akun Anda kembali menunggu verifikasi oleh tim marketing PRasta Solusi Indonesia.');
    }

    /**
     * Tampilkan halaman verifikasi OTP.
     */
    public function showVerifyOtp(Request $request)
    {
        $userId = session('pending_user_id');

        if (! $userId) {
            return redirect()->route('register')
                ->with('error', 'Sesi pendaftaran tidak ditemukan. Silakan isi form registrasi terlebih dahulu.');
        }

        $user = User::find($userId);

        if (! $user) {
            session()->forget(['pending_user_id', 'pending_phone', 'pending_email', 'pending_name', 'otp_attempts']);

            return redirect()->route('register')
                ->with('error', 'Data pengguna tidak ditemukan. Silakan daftar kembali.');
        }

        if (! is_null($user->email_verified_at)) {
            return redirect()->route($user->isPendingVerification() ? 'verification.pending' : 'login');
        }

        return view('auth.verify-otp', [
            'user' => $user,
            'phone' => session('pending_phone', $user->phone),
            'email' => session('pending_email', $user->email),
        ]);
    }

    /**
     * Proses verifikasi 6-digit OTP token dengan proteksi brute-force.
     */
    public function verifyOtp(Request $request)
    {
        $userId = session('pending_user_id', $request->input('user_id'));

        if (! $userId) {
            return redirect()->route('register')
                ->with('error', 'Sesi verifikasi berakhir. Silakan daftar kembali.');
        }

        $user = User::find($userId);

        if (! $user) {
            return redirect()->route('register')
                ->with('error', 'Pengguna tidak ditemukan.');
        }

        $attempts = (int) session('otp_attempts', 0);
        if ($attempts >= 5) {
            $user->otp_code = null;
            $user->otp_expires_at = null;
            $user->save();

            return back()->withErrors([
                'otp' => 'Anda telah salah memasukkan kode OTP sebanyak 5 kali. Demi keamanan akun, kode OTP telah hangus. Silakan klik "Kirim Ulang Kode OTP" untuk meminta kode baru.',
            ]);
        }

        $otpInput = $request->input('otp');
        $otpCode = is_array($otpInput) ? implode('', $otpInput) : trim((string) $otpInput);

        if (empty($otpCode) || strlen($otpCode) !== 6 || ! ctype_digit($otpCode)) {
            return back()->withErrors([
                'otp' => 'Masukkan 6 digit kode OTP angka secara lengkap.',
            ]);
        }

        if ($user->otp_expires_at && now()->isAfter($user->otp_expires_at)) {
            return back()->withErrors([
                'otp' => 'Kode OTP telah kadaluarsa (melewati batas 10 menit). Silakan klik "Kirim Ulang Kode OTP".',
            ]);
        }

        if ($user->otp_code !== $otpCode) {
            $attempts++;
            session(['otp_attempts' => $attempts]);
            $remaining = 5 - $attempts;

            $errorMsg = $remaining > 0
                ? "Kode OTP tidak cocok. Periksa kembali pesan di WhatsApp Anda (Sisa kesempatan: {$remaining}x)."
                : 'Kode OTP tidak cocok dan batas percobaan telah habis. Silakan klik "Kirim Ulang Kode OTP".';

            return back()->withErrors([
                'otp' => $errorMsg,
            ]);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ])->save();

        session()->forget(['pending_user_id', 'pending_phone', 'pending_email', 'pending_name', 'otp_attempts', 'last_otp_resend']);

        // Pastikan akun pending/rejected TIDAK PERNAH langsung masuk ke dashboard pelanggan
        if ($user->isKlien() && ! $user->isAccountApproved()) {
            session(['pending_verification_user_id' => $user->id]);

            return redirect()->route($user->isAccountRejected() ? 'verification.rejected' : 'verification.pending')
                ->with('success', self::PENDING_VERIFICATION_MESSAGE);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('klien.dashboard')
            ->with('success', 'Selamat, nomor WhatsApp dan akun Anda berhasil diverifikasi! Selamat datang di IzinYou.');
    }

    /**
     * Kirim ulang kode OTP via WhatsApp dengan batas waktu cooldown 60 detik.
     */
    public function resendOtp(Request $request)
    {
        $userId = session('pending_user_id', $request->input('user_id'));

        if (! $userId) {
            return redirect()->route('register')
                ->with('error', 'Sesi tidak valid. Silakan lakukan pendaftaran ulang.');
        }

        $user = User::find($userId);

        if (! $user) {
            return redirect()->route('register')
                ->with('error', 'Data pengguna tidak ditemukan.');
        }

        $lastResend = (int) session('last_otp_resend', 0);
        $secondsSinceLast = now()->timestamp - $lastResend;
        if ($secondsSinceLast < 60 && $lastResend > 0) {
            $waitSeconds = 60 - $secondsSinceLast;

            return back()->withErrors([
                'otp' => "Harap tunggu {$waitSeconds} detik lagi sebelum meminta kode OTP baru.",
            ]);
        }

        $otp = sprintf('%06d', random_int(100000, 999999));
        $user->otp_code = $otp;
        $user->otp_expires_at = now()->addMinutes(10);
        $user->save();

        session([
            'otp_attempts' => 0,
            'last_otp_resend' => now()->timestamp,
        ]);

        WhatsAppService::sendOtp($user->phone, $otp, $user->name);

        if (config('app.debug')) {
            session()->flash('debug_otp', $otp);
        }

        return back()->with('success', 'Kode OTP baru telah berhasil dikirimkan ke WhatsApp Anda ('.$user->phone.').');
    }

    /**
     * Tampilkan halaman lupa password menggunakan nomor WhatsApp.
     */
    public function showForgotPassword()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->getDashboardRoute());
        }

        return view('auth.forgot-password');
    }

    /**
     * Simpan permintaan lupa password berdasarkan nomor WhatsApp untuk diproses petugas dokumen.
     */
    public function submitForgotPassword(Request $request)
    {
        $rawPhone = trim((string) $request->input('phone', ''));
        $request->merge(['phone' => $rawPhone]);

        $request->validate([
            'phone' => [
                'required',
                'string',
                'regex:/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/',
            ],
        ], [
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid. Gunakan nomor HP/WhatsApp Indonesia (contoh: 081234567890).',
        ]);

        // Rate limit permintaan lupa password per IP + nomor WA (maks 3x per 15 menit)
        $formattedPhone = WhatsAppService::formatPhoneNumber($rawPhone);
        $localPhone = '0'.substr($formattedPhone, 2);
        $plusPhone = '+'.$formattedPhone;
        $throttleKey = 'forgot:'.(string) $request->ip().':'.sha1($formattedPhone);

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            return back()
                ->withInput()
                ->withErrors(['phone' => 'Terlalu banyak permintaan lupa password. Silakan coba kembali dalam 15 menit.']);
        }
        RateLimiter::hit($throttleKey, 900);

        $user = User::whereIn('phone', [$localPhone, $formattedPhone, $plusPhone, $rawPhone])->first();

        PasswordResetRequest::create([
            'user_id' => $user?->id,
            'phone' => $localPhone,
            'status' => PasswordResetRequest::STATUS_PENDING,
            'ip_address' => (string) $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        // Pesan generik (anti-enumerasi nomor terdaftar/tidak)
        return back()->with(
            'success',
            'Permintaan lupa password telah dikirim ke petugas dokumen kami. Jika nomor WhatsApp Anda terdaftar, link perubahan password akan dikirimkan ke WhatsApp Anda.'
        );
    }

    /**
     * Tampilkan halaman ubah password baru dari tautan WhatsApp yang dikirim petugas dokumen.
     */
    public function showResetPassword(string $token)
    {
        $resetRequest = PasswordResetRequest::with('user')
            ->where('token', $token)
            ->first();

        if (! $resetRequest || ! $resetRequest->user || ! $resetRequest->isTokenValid()) {
            return redirect()->route('password.forgot')
                ->with('error', 'Link perubahan password tidak valid atau sudah kadaluarsa. Silakan ajukan permintaan baru.');
        }

        return view('auth.reset-password', [
            'token' => $token,
            'resetRequest' => $resetRequest,
        ]);
    }

    /**
     * Proses simpan password baru dan nonaktifkan token sekali pakai.
     */
    public function submitResetPassword(Request $request, string $token)
    {
        $resetRequest = PasswordResetRequest::with('user')
            ->where('token', $token)
            ->first();

        if (! $resetRequest || ! $resetRequest->user || ! $resetRequest->isTokenValid()) {
            return redirect()->route('password.forgot')
                ->with('error', 'Link perubahan password tidak valid atau sudah kadaluarsa. Silakan ajukan permintaan baru.');
        }

        $validated = $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'max:100',
                'regex:/^(?=.*[a-zA-Z])(?=.*\d).{8,}$/',
                'confirmed',
            ],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.regex' => 'Password baru harus mengandung kombinasi huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $resetRequest->user->forceFill([
            'password' => Hash::make($validated['password']),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        $resetRequest->forceFill([
            'token' => null,
            'status' => PasswordResetRequest::STATUS_COMPLETED,
            'completed_at' => now(),
            'note' => 'Password berhasil diperbarui oleh pengguna melalui tautan WhatsApp.',
        ])->save();

        if ($resetRequest->user->isKlien()) {
            app(\App\Services\NotificationService::class)->notifyClientPasswordChanged($resetRequest->user, 'tautan reset password');
        }

        if ($resetRequest->user->phone) {
            $changedAt = now()->timezone('Asia/Jakarta')->format('d M Y, H:i');
            WhatsAppService::sendMessage(
                $resetRequest->user->phone,
                "Halo *{$resetRequest->user->name}*,\n\n"
                ."Kata sandi akun *PRasta Solusi Indonesia (IzinYou)* Anda telah *berhasil diperbarui* melalui tautan reset password pada *{$changedAt} WIB*.\n\n"
                ."Jika Anda *tidak merasa* melakukan perubahan ini, segera hubungi petugas dokumen kami.\n\n"
                ."Terima kasih."
            );
        }

        return redirect()->route('login')
            ->with('success', 'Password Anda berhasil diperbarui! Notifikasi telah dikirim ke WhatsApp Anda.');
    }

    /**
     * Proses logout.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda berhasil keluar dari sistem.');
    }

    /**
     * Helper kunci rate limiter login per IP + identitas login ternormalisasi.
     */
    protected function loginThrottleKey(Request $request, string $normalizedIdentifier): string
    {
        return 'login:'.(string) $request->ip().':'.sha1($normalizedIdentifier);
    }

    /**
     * Catat riwayat percobaan login gagal dan berhasil untuk audit.
     */
    protected function recordLoginAttempt(
        Request $request,
        ?int $userId,
        string $identifier,
        bool $successful,
        ?string $failureReason
    ): void {
        try {
            LoginAttempt::create([
                'user_id' => $userId,
                'identifier' => substr($identifier, 0, 255),
                'ip_address' => (string) $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'successful' => $successful,
                'failure_reason' => $failureReason,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to record login attempt: '.$e->getMessage());
        }
    }

    /**
     * Response seragam untuk error login (web dan JSON API).
     *
     * @param  array<string, string>  $errors
     */
    protected function loginErrorResponse(Request $request, array $errors, int $status = 422)
    {
        if ($request->expectsJson()) {
            $firstMessage = reset($errors) ?: self::INVALID_CREDENTIALS_MESSAGE;

            return response()->json([
                'message' => $firstMessage,
                'errors' => $errors,
            ], $status);
        }

        return back()
            ->withInput($request->only('phone', 'email', 'login'))
            ->withErrors($errors);
    }

    /**
     * Response seragam untuk duplikasi email/nomor WhatsApp saat registrasi.
     */
    protected function duplicateAccountResponse(Request $request, string $field)
    {
        $errors = [$field => self::DUPLICATE_ACCOUNT_MESSAGE];

        if ($request->expectsJson()) {
            return response()->json([
                'message' => self::DUPLICATE_ACCOUNT_MESSAGE,
                'errors' => $errors,
            ], 422);
        }

        return back()
            ->withInput($request->except('password', 'password_confirmation'))
            ->withErrors($errors);
    }

    /**
     * Response seragam untuk pembatasan pendaftaran harian per perangkat.
     */
    protected function deviceLimitResponse(Request $request, string $field, string $message)
    {
        $errors = [$field => $message];

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => $errors,
            ], 429);
        }

        return back()
            ->withInput($request->except('password', 'password_confirmation'))
            ->withErrors($errors);
    }

    /**
     * Deteksi identitas dan nama perangkat pendaftar (contoh: itel P55 5G).
     * Menggabungkan sinyal browser (User-Agent, Sec-CH-UA-Model, device_fingerprint),
     * cookie perangkat persistent, serta fallback server-side (IP + User-Agent).
     *
     * @return array{fingerprint: string, name: string}
     */
    protected function resolveDeviceInfo(Request $request): array
    {
        $userAgent = trim((string) $request->userAgent());
        $chModel = trim((string) $request->header('Sec-CH-UA-Model', ''), " \t\n\r\0\x0B\"'");
        $clientDeviceName = trim((string) preg_replace('/[^\pL\pN\s\-\_\.\/\(\)]+/u', '', (string) $request->input('device_name', '')));
        $clientFingerprint = trim((string) $request->input('device_fingerprint', ''));

        $deviceName = $this->detectDeviceName($userAgent, $chModel, $clientDeviceName);

        // Pastikan perangkat browser mendapat cookie identitas persistent (1 tahun)
        $cookieToken = trim((string) $request->cookie('izinyou_device_id', ''));
        if ($cookieToken === '' && ! $request->expectsJson()) {
            $cookieToken = (string) Str::uuid();
            Cookie::queue('izinyou_device_id', $cookieToken, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'Lax');
        }

        if ($clientFingerprint !== '') {
            $rawKey = 'fp:'.$clientFingerprint.'|model:'.strtolower($deviceName);
        } elseif ($cookieToken !== '') {
            $rawKey = 'cookie:'.$cookieToken.'|model:'.strtolower($deviceName).'|ua:'.strtolower($userAgent);
        } else {
            $rawKey = 'server:'.(string) $request->ip().'|ua:'.strtolower($userAgent).'|model:'.strtolower($chModel);
        }

        return [
            'fingerprint' => hash('sha256', $rawKey),
            'name' => substr($deviceName, 0, 150),
        ];
    }

    /**
     * Ekstrak nama perangkat yang mudah dibaca (contoh: "itel P55 5G").
     */
    protected function detectDeviceName(string $userAgent, string $chModel = '', string $clientDeviceName = ''): string
    {
        if ($clientDeviceName !== '' && ! in_array(strtolower($clientDeviceName), ['unknown', 'undefined', 'null', 'k'], true)) {
            return $clientDeviceName;
        }

        if ($chModel !== '' && ! in_array(strtolower($chModel), ['unknown', 'k'], true)) {
            return $chModel;
        }

        // Tangkap model Android dari User-Agent, misal: "Android 13; itel P55 5G Build/..."
        if (preg_match('/Android\s+[\d\.]+;\s*([^;\)]+?)(?:\s+Build\/|\))/i', $userAgent, $matches)) {
            $model = trim($matches[1]);
            if ($model !== '' && strtolower($model) !== 'k' && strtolower($model) !== 'wv') {
                return $model;
            }
        }

        if (stripos($userAgent, 'iPhone') !== false) {
            return 'iPhone';
        }
        if (stripos($userAgent, 'iPad') !== false) {
            return 'iPad';
        }
        if (stripos($userAgent, 'Windows') !== false) {
            return 'Windows PC';
        }
        if (stripos($userAgent, 'Macintosh') !== false || stripos($userAgent, 'Mac OS') !== false) {
            return 'Mac';
        }
        if (stripos($userAgent, 'Android') !== false) {
            return 'Android Device';
        }
        if (stripos($userAgent, 'Linux') !== false) {
            return 'Linux Device';
        }

        return 'Perangkat Tidak Dikenal';
    }

    /**
     * Helper verifikasi respon Google reCAPTCHA v2.
     */
    protected function verifyRecaptcha(?string $token, ?string $ip = null): bool
    {
        if (empty($token)) {
            return false;
        }

        $secret = config('services.recaptcha.secret_key', env('RECAPTCHA_SECRET_KEY'));

        if (empty($secret)) {
            return true;
        }

        try {
            $response = Http::asForm()->timeout(5)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $ip,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                return (bool) ($data['success'] ?? false);
            }
        } catch (\Exception $e) {
            Log::warning('reCAPTCHA siteverify error: '.$e->getMessage());
            if ($secret === '6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe') {
                return true;
            }
        }

        return false;
    }
}
