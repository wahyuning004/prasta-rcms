<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'email', 'phone', 'device_fingerprint', 'device_name', 'ip_address', 'user_agent', 'registered_date', 'created_at'])]
class RegistrationLog extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'registered_date' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
