<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceResult extends Model
{
    use HasFactory;

    protected $table = 'service_results';

    protected $fillable = [
        'order_id',
        'result_title',
        'result_type',
        'result_number',
        'result_description',
        'file_path',
        'original_filename',
        'file_size',
        'mime_type',
        'status',
        'issued_by',
        'issued_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke pesanan layanan (Order).
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi ke staf internal yang menerbitkan hasil layanan (User).
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * Periksa apakah status dokumen adalah Draft.
     */
    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Periksa apakah status dokumen adalah Issued (Diterbitkan Resmi).
     */
    public function isIssued(): bool
    {
        return $this->status === 'issued';
    }

    /**
     * Periksa apakah status dokumen adalah Revised (Revisi).
     */
    public function isRevised(): bool
    {
        return $this->status === 'revised';
    }

    /**
     * Periksa apakah status dokumen adalah Revoked (Dicabut/Dibatalkan).
     */
    public function isRevoked(): bool
    {
        return $this->status === 'revoked';
    }

    /**
     * Label status bahasa Indonesia yang mudah dipahami.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Draft (Internal)',
            'issued' => 'Diterbitkan (Issued)',
            'revised' => 'Revisi (Revised)',
            'revoked' => 'Dibatalkan (Revoked)',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Badge visual status dokumen untuk UI.
     */
    public function statusBadge(): string
    {
        return match ($this->status) {
            'draft' => 'bg-amber-500/10 text-amber-700 border border-amber-500/30 font-bold',
            'issued' => 'bg-emerald-500/10 text-emerald-700 border border-emerald-500/30 font-bold',
            'revised' => 'bg-sky-500/10 text-sky-700 border border-sky-500/30 font-bold',
            'revoked' => 'bg-rose-500/10 text-rose-700 border border-rose-500/30 font-bold',
            default => 'bg-slate-500/10 text-slate-700 border border-slate-500/30 font-bold',
        };
    }
}
