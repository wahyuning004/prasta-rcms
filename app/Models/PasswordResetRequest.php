<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'phone', 'token', 'status', 'handled_by', 'sent_at', 'expires_at', 'completed_at', 'note', 'ip_address', 'user_agent'])]
#[Hidden(['token'])]
class PasswordResetRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_LINK_SENT = 'link_sent';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function isTokenValid(): bool
    {
        return $this->status === self::STATUS_LINK_SENT
            && ! empty($this->token)
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_LINK_SENT => 'Link Terkirim',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_REJECTED => 'Ditolak',
            default => 'Menunggu Petugas',
        };
    }
}
