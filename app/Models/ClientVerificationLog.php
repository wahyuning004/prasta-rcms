<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['client_user_id', 'actor_user_id', 'action', 'previous_status', 'new_status', 'reason', 'ip_address', 'user_agent', 'created_at'])]
class ClientVerificationLog extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_user_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'registered' => 'Registrasi Akun',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'resubmitted' => 'Pengajuan Ulang',
            default => ucfirst(str_replace('_', ' ', (string) $this->action)),
        };
    }
}
