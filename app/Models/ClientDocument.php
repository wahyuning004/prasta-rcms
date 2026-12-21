<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class ClientDocument extends Model
{
    use HasFactory;

    // Status Tahap Dokumen & Officer
    public const STATUS_MENUNGGU_PEMERIKSAAN = 'menunggu_pemeriksaan';
    public const STATUS_UPLOADED = 'uploaded'; // Alias kompatibilitas
    public const STATUS_SEDANG_DIPERIKSA = 'sedang_diperiksa';
    public const STATUS_PERLU_REVISI = 'perlu_revisi';
    public const STATUS_REJECTED = 'rejected'; // Alias kompatibilitas
    public const STATUS_TIDAK_VALID = 'tidak_valid';
    public const STATUS_VALID = 'valid';
    public const STATUS_APPROVED = 'approved'; // Alias kompatibilitas
    public const STATUS_DITERUSKAN_KE_LEGAL = 'diteruskan_ke_legal';

    // Status Tahap Legal & Instansi
    public const STATUS_MENUNGGU_PROSES_LEGAL = 'menunggu_proses_legal';
    public const STATUS_DIPROSES_KE_INSTANSI = 'diproses_ke_instansi';
    public const STATUS_MENUNGGU_HASIL_INSTANSI = 'menunggu_hasil_instansi';
    public const STATUS_DITOLAK_INSTANSI = 'ditolak_instansi';
    public const STATUS_DISETUJUI_INSTANSI = 'disetujui_instansi';

    protected $fillable = [
        'order_id',
        'document_name',
        'document_type',
        'service_requirement_id',
        'file_path',
        'original_filename',
        'version',
        'parent_id',
        'file_size',
        'mime_type',
        'status',
        'notes',
        'revision_note',
        'uploaded_by',
        'verified_by',
        'verified_at',
        'forwarded_to_legal_at',
        'forwarded_to_legal_by',
        'legal_processed_at',
        'legal_processed_by',
        'instansi_status',
        'instansi_notes',
        'legal_notes',
        'officer_notes',
        'returned_to_officer_at',
        'communicated_to_client_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'verified_at' => 'datetime',
            'forwarded_to_legal_at' => 'datetime',
            'legal_processed_at' => 'datetime',
            'returned_to_officer_at' => 'datetime',
            'communicated_to_client_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(ServiceRequirement::class, 'service_requirement_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ClientDocumentVersion::class)->orderByDesc('version_number');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function forwardedToLegalBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forwarded_to_legal_by');
    }

    public function legalProcessedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'legal_processed_by');
    }

    public function workflowLogs(): HasMany
    {
        return $this->hasMany(DocumentWorkflowLog::class, 'client_document_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Catat riwayat audit perpindahan alur berkas.
     */
    public function recordWorkflow(
        string $action,
        string $toStatus,
        ?string $notes = null,
        ?int $actorId = null,
        ?string $actorRole = null,
        array $metadata = []
    ): DocumentWorkflowLog {
        $user = Auth::user();
        $finalActorId = $actorId ?: ($user?->id);
        $finalRole = $actorRole ?: ($user?->role ?? 'officer');

        return DocumentWorkflowLog::create([
            'client_document_id' => $this->id,
            'order_id' => $this->order_id,
            'actor_id' => $finalActorId,
            'actor_role' => $finalRole,
            'action' => $action,
            'from_status' => $this->status,
            'to_status' => $toStatus,
            'notes' => $notes,
            'metadata' => $metadata ?: null,
        ]);
    }

    /**
     * Label status verifikasi berkas dalam bahasa Indonesia.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_VALID, self::STATUS_APPROVED => 'Lolos Pemeriksaan Dokumen',
            self::STATUS_PERLU_REVISI, self::STATUS_REJECTED => 'Perlu Revisi',
            self::STATUS_TIDAK_VALID => 'Tidak Valid',
            self::STATUS_SEDANG_DIPERIKSA => 'Sedang Diperiksa',
            self::STATUS_DITERUSKAN_KE_LEGAL, self::STATUS_MENUNGGU_PROSES_LEGAL => 'Menunggu Persetujuan Legal',
            self::STATUS_DIPROSES_KE_INSTANSI => 'Sedang Diproses ke Instansi',
            self::STATUS_MENUNGGU_HASIL_INSTANSI => 'Menunggu Hasil Instansi',
            self::STATUS_DITOLAK_INSTANSI => 'Ditolak Instansi',
            self::STATUS_DISETUJUI_INSTANSI => 'Disetujui Instansi',
            default => 'Menunggu Pemeriksaan',
        };
    }

    /**
     * Metadata visual status (tahap, badge, dot).
     *
     * @return array{code: string, label: string, stage: string, badge: string, dot: string}
     */
    public function statusMeta(): array
    {
        return match ($this->status) {
            self::STATUS_VALID, self::STATUS_APPROVED => [
                'code' => 'approved',
                'label' => 'Lolos Pemeriksaan Dokumen',
                'stage' => 'Dokumen & Officer',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'dot' => 'bg-emerald-500',
            ],
            self::STATUS_SEDANG_DIPERIKSA => [
                'code' => 'sedang_diperiksa',
                'label' => 'Sedang Diperiksa',
                'stage' => 'Dokumen & Officer',
                'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
                'dot' => 'bg-sky-500',
            ],
            self::STATUS_PERLU_REVISI, self::STATUS_REJECTED => [
                'code' => 'rejected',
                'label' => 'Perlu Revisi',
                'stage' => 'Dokumen & Officer',
                'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
                'dot' => 'bg-rose-500',
            ],
            self::STATUS_TIDAK_VALID => [
                'code' => 'tidak_valid',
                'label' => 'Tidak Valid',
                'stage' => 'Dokumen & Officer',
                'badge' => 'bg-red-50 text-red-700 border-red-200',
                'dot' => 'bg-red-500',
            ],
            self::STATUS_DITERUSKAN_KE_LEGAL, self::STATUS_MENUNGGU_PROSES_LEGAL => [
                'code' => 'diteruskan_ke_legal',
                'label' => 'Menunggu Persetujuan Legal',
                'stage' => 'Legal & Instansi',
                'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'dot' => 'bg-indigo-500',
            ],
            self::STATUS_DIPROSES_KE_INSTANSI => [
                'code' => 'diproses_ke_instansi',
                'label' => 'Sedang Diproses ke Instansi',
                'stage' => 'Legal & Instansi',
                'badge' => 'bg-blue-50 text-blue-700 border-blue-200',
                'dot' => 'bg-blue-500',
            ],
            self::STATUS_MENUNGGU_HASIL_INSTANSI => [
                'code' => 'menunggu_hasil_instansi',
                'label' => 'Menunggu Hasil Instansi',
                'stage' => 'Legal & Instansi',
                'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                'dot' => 'bg-amber-500',
            ],
            self::STATUS_DITOLAK_INSTANSI => [
                'code' => 'ditolak_instansi',
                'label' => 'Ditolak Instansi',
                'stage' => 'Legal & Instansi',
                'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
                'dot' => 'bg-rose-500',
            ],
            self::STATUS_DISETUJUI_INSTANSI => [
                'code' => 'disetujui_instansi',
                'label' => 'Disetujui Instansi',
                'stage' => 'Legal & Instansi',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'dot' => 'bg-emerald-500',
            ],
            default => [
                'code' => 'uploaded',
                'label' => 'Menunggu Pemeriksaan',
                'stage' => 'Dokumen & Officer',
                'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                'dot' => 'bg-amber-500',
            ],
        };
    }

    /**
     * Label dan pesan status yang aman untuk Pelanggan (Pelanggan hanya berkomunikasi dengan Dokumen & Officer).
     *
     * @return array{label: string, badge: string, note_from: string, note: string}
     */
    public function customerStatusMeta(): array
    {
        $officerNote = $this->notes ?: 'Berkas sedang dalam penanganan tim Dokumen & Officer.';

        return match ($this->status) {
            self::STATUS_PERLU_REVISI, self::STATUS_REJECTED => [
                'label' => 'Perlu Revisi',
                'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
                'note_from' => 'Dokumen & Officer',
                'note' => $this->revision_note ?: $this->notes ?: 'Terdapat perbaikan yang diminta oleh tim Dokumen & Officer. Silakan unggah versi terbaru.',
            ],
            self::STATUS_TIDAK_VALID => [
                'label' => 'Tidak Valid',
                'badge' => 'bg-red-50 text-red-700 border-red-200',
                'note_from' => 'Dokumen & Officer',
                'note' => $this->notes ?: 'Dokumen tidak memenuhi persyaratan dan dinyatakan tidak valid.',
            ],
            self::STATUS_VALID, self::STATUS_APPROVED => [
                'label' => 'Lolos Pemeriksaan Dokumen',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'note_from' => 'Dokumen & Officer',
                'note' => 'Dokumen telah diperiksa dan dinyatakan lolos pemeriksaan dokumen oleh Dokumen & Officer.',
            ],
            self::STATUS_DITERUSKAN_KE_LEGAL, self::STATUS_MENUNGGU_PROSES_LEGAL => [
                'label' => 'Menunggu Persetujuan Legal',
                'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'note_from' => 'Dokumen & Officer',
                'note' => 'Dokumen telah lolos pemeriksaan dokumen oleh Dokumen & Officer dan saat ini menunggu persetujuan bagian Legal.',
            ],
            self::STATUS_DIPROSES_KE_INSTANSI, self::STATUS_MENUNGGU_HASIL_INSTANSI => [
                'label' => 'Sedang Diproses ke Instansi',
                'badge' => 'bg-blue-50 text-blue-700 border-blue-200',
                'note_from' => 'Dokumen & Officer',
                'note' => 'Berkas sedang dalam pengurusan dan penelaahan resmi di instansi/kementerian terkait.',
            ],
            self::STATUS_DISETUJUI_INSTANSI => [
                'label' => 'Disetujui Instansi',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'note_from' => 'Dokumen & Officer',
                'note' => 'Pengajuan berkas telah disetujui instansi terkait. Dokumen hasil resmi sedang disiapkan.',
            ],
            self::STATUS_DITOLAK_INSTANSI => [
                'label' => 'Dalam Peninjauan Dokumen',
                'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                'note_from' => 'Dokumen & Officer',
                'note' => 'Dokumen sedang dikoordinasikan oleh tim Dokumen & Officer untuk tindak lanjut.',
            ],
            self::STATUS_SEDANG_DIPERIKSA => [
                'label' => 'Sedang Diperiksa Dokumen & Officer',
                'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
                'note_from' => 'Dokumen & Officer',
                'note' => 'Dokumen sedang diteliti kelengkapannya oleh tim Dokumen & Officer.',
            ],
            default => [
                'label' => 'Menunggu Pemeriksaan',
                'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                'note_from' => 'Dokumen & Officer',
                'note' => 'Berkas telah diterima dan berada dalam antrean pemeriksaan Dokumen & Officer.',
            ],
        };
    }

    /**
     * Cek apakah dokumen telah divalidasi oleh Dokumen & Officer.
     */
    public function isValidated(): bool
    {
        return in_array($this->status, [
            self::STATUS_VALID,
            self::STATUS_APPROVED,
            self::STATUS_DITERUSKAN_KE_LEGAL,
            self::STATUS_MENUNGGU_PROSES_LEGAL,
            self::STATUS_DIPROSES_KE_INSTANSI,
            self::STATUS_MENUNGGU_HASIL_INSTANSI,
            self::STATUS_DITOLAK_INSTANSI,
            self::STATUS_DISETUJUI_INSTANSI,
        ], true);
    }

    /**
     * Cek apakah dokumen dapat diteruskan ke Legal.
     * Hanya berkas yang sudah lolos validasi Dokumen & Officer yang boleh diteruskan! (Rule 2)
     */
    public function canBeForwardedToLegal(): bool
    {
        return in_array($this->status, [self::STATUS_VALID, self::STATUS_APPROVED], true);
    }

    /**
     * Daftar tahapan verifikasi yang telah dilalui dokumen (Tahap 1: Dokumen & Officer, Tahap 2: Legal).
     *
     * @return array<int, array{stage: string, label: string, badge: string}>
     */
    public function verificationStages(): array
    {
        $stages = [];

        if ($this->isInLegalStage()) {
            $stages[] = [
                'stage' => 'Tahap 1 (Dokumen & Officer)',
                'label' => 'Lolos Pemeriksaan Dokumen',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ];

            $stage2 = match ($this->status) {
                self::STATUS_DIPROSES_KE_INSTANSI, self::STATUS_MENUNGGU_HASIL_INSTANSI => [
                    'stage' => 'Tahap 2 (Bagian Legal)',
                    'label' => 'Sedang Diproses ke Instansi',
                    'badge' => 'bg-blue-50 text-blue-700 border-blue-200',
                ],
                self::STATUS_DISETUJUI_INSTANSI => [
                    'stage' => 'Tahap 2 (Bagian Legal)',
                    'label' => 'Disetujui Instansi',
                    'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                ],
                self::STATUS_DITOLAK_INSTANSI => [
                    'stage' => 'Tahap 2 (Bagian Legal)',
                    'label' => 'Dalam Peninjauan Dokumen',
                    'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
                ],
                default => [
                    'stage' => 'Tahap 2 (Bagian Legal)',
                    'label' => 'Menunggu Persetujuan Legal',
                    'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                ],
            };

            $stages[] = $stage2;

            return $stages;
        }

        $meta = $this->customerStatusMeta();
        $stages[] = [
            'stage' => 'Tahap 1 (Dokumen & Officer)',
            'label' => $meta['label'],
            'badge' => $meta['badge'],
        ];

        return $stages;
    }

    /**
     * Cek apakah dokumen berada dalam tahap Legal & Instansi.
     */
    public function isInLegalStage(): bool
    {
        return in_array($this->status, [
            self::STATUS_DITERUSKAN_KE_LEGAL,
            self::STATUS_MENUNGGU_PROSES_LEGAL,
            self::STATUS_DIPROSES_KE_INSTANSI,
            self::STATUS_MENUNGGU_HASIL_INSTANSI,
            self::STATUS_DITOLAK_INSTANSI,
            self::STATUS_DISETUJUI_INSTANSI,
        ], true);
    }
}
