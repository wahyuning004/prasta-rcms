<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'phone', 'company_name', 'pic_position', 'nib', 'npwp', 'business_field', 'address', 'otp_code', 'otp_expires_at'])]
#[Hidden(['password', 'remember_token', 'otp_code'])]
class User extends Authenticatable
{
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Pesanan layanan milik pengguna.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Ulasan layanan yang dibuat oleh pengguna.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Konsultasi gratis milik pengguna.
     */
    public function consultations(): HasMany
    {
        return $this->hasMany(FreeConsultation::class);
    }

    /**
     * Dokumen hasil layanan yang diterbitkan oleh pengguna/staf ini.
     */
    public function issuedServiceResults(): HasMany
    {
        return $this->hasMany(ServiceResult::class, 'issued_by');
    }

    /**
     * Notifikasi sistem untuk pengguna ini.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id')->latest();
    }

    /**
     * Jumlah notifikasi yang belum dibaca.
     */
    public function unreadNotificationsCount(): int
    {
        return $this->notifications()->where('is_read', false)->count();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'locked_until' => 'datetime',
            'is_staff_verified' => 'boolean',
            'failed_login_attempts' => 'integer',
            'password' => 'hashed',
        ];
    }

    /**
     * Petugas yang menyetujui atau menolak akun ini.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Riwayat verifikasi akun klien ini.
     */
    public function verificationLogs(): HasMany
    {
        return $this->hasMany(ClientVerificationLog::class, 'client_user_id')->latest('created_at');
    }

    /**
     * Riwayat percobaan login untuk akun ini.
     */
    public function loginAttempts(): HasMany
    {
        return $this->hasMany(LoginAttempt::class, 'user_id')->latest('created_at');
    }

    /**
     * Status akun yang dinormalisasi.
     */
    public function getNormalizedAccountStatus(): string
    {
        if (! empty($this->account_status)) {
            return (string) $this->account_status;
        }

        return ($this->is_staff_verified ?? true)
            ? self::STATUS_APPROVED
            : self::STATUS_PENDING_VERIFICATION;
    }

    public function isPendingVerification(): bool
    {
        return $this->getNormalizedAccountStatus() === self::STATUS_PENDING_VERIFICATION;
    }

    public function isAccountApproved(): bool
    {
        return $this->getNormalizedAccountStatus() === self::STATUS_APPROVED;
    }

    public function isAccountRejected(): bool
    {
        return $this->getNormalizedAccountStatus() === self::STATUS_REJECTED;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function getAccountStatusLabel(): string
    {
        return match ($this->getNormalizedAccountStatus()) {
            self::STATUS_APPROVED => 'Terverifikasi',
            self::STATUS_REJECTED => 'Ditolak',
            default => 'Menunggu Verifikasi',
        };
    }

    /**
     * Daftar kolom data diri wajib yang belum dilengkapi pelanggan sebelum memesan layanan.
     *
     * @return array<int, string>
     */
    public function getMissingProfileFields(): array
    {
        $missing = [];

        if (trim((string) $this->name) === '') {
            $missing[] = 'Nama Lengkap (PIC)';
        }
        if (trim((string) $this->email) === '') {
            $missing[] = 'Alamat Email';
        }
        if (trim((string) $this->phone) === '') {
            $missing[] = 'Nomor HP / WhatsApp';
        }
        if (trim((string) $this->company_name) === '') {
            $missing[] = 'Nama Perusahaan / Badan Usaha';
        }
        if (trim((string) $this->address) === '') {
            $missing[] = 'Alamat Lengkap Perusahaan / Domisili';
        }

        return $missing;
    }

    /**
     * Apakah data diri wajib pelanggan sudah lengkap untuk melakukan pemesanan layanan?
     */
    public function isProfileComplete(): bool
    {
        return empty($this->getMissingProfileFields());
    }

    /**
     * Check if user is an Administrator or Director.
     */
    public function isAdmin(): bool
    {
        return in_array(strtolower($this->role ?? ''), ['admin', 'direktur']);
    }

    /**
     * Check if user is Marketing staff.
     */
    public function isMarketing(): bool
    {
        return strtolower($this->role ?? '') === 'marketing';
    }

    /**
     * Check if user is Legal staff.
     */
    public function isLegal(): bool
    {
        return in_array(strtolower($this->role ?? ''), ['legal', 'konsultan']);
    }

    /**
     * Check if user is Finance staff.
     */
    public function isFinance(): bool
    {
        return strtolower($this->role ?? '') === 'finance';
    }

    /**
     * Check if user is Document & Licensing Officer.
     */
    public function isOfficer(): bool
    {
        return in_array(strtolower($this->role ?? ''), ['officer', 'petugas']);
    }

    /**
     * Check if user is Internal Staff (marketing, legal, finance, officer, konsultan, petugas).
     */
    public function isStaff(): bool
    {
        return in_array(strtolower($this->role ?? ''), ['marketing', 'legal', 'finance', 'officer', 'konsultan', 'petugas']);
    }

    /**
     * Alias for consultant / staff.
     */
    public function isKonsultan(): bool
    {
        return $this->isLegal();
    }

    /**
     * Check if user is a Client.
     */
    public function isKlien(): bool
    {
        return in_array(strtolower($this->role ?? ''), ['klien', 'klient', 'client']);
    }

    /**
     * Get the route name for user's dashboard based on their role.
     */
    public function getDashboardRoute(): string
    {
        if ($this->isAdmin()) {
            return 'admin.dashboard';
        }

        $role = strtolower($this->role ?? '');
        if ($role === 'marketing') {
            return 'marketing.dashboard';
        }

        if ($role === 'legal' || $role === 'konsultan') {
            return 'legal.dashboard';
        }

        if ($role === 'officer' || $role === 'petugas') {
            return 'officer.dashboard';
        }

        if ($role === 'finance') {
            return 'finance.dashboard';
        }

        return 'klien.dashboard';
    }

    /**
     * Get user-friendly role label.
     */
    public function getRoleLabel(): string
    {
        return match (strtolower($this->role ?? '')) {
            'admin' => 'Administrator',
            'direktur' => 'Direktur Utama',
            'marketing' => 'Marketing & Client Relations',
            'legal' => 'Legal & Certification Specialist',
            'finance' => 'Finance & Administration',
            'officer' => 'Document & Licensing Officer',
            'konsultan' => 'Konsultan Teknis',
            'petugas' => 'Petugas Verifikasi',
            'klien', 'klient', 'client' => 'Klien Mitra',
            default => ucfirst($this->role ?? 'User'),
        };
    }
}
