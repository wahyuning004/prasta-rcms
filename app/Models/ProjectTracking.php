<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectTracking extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'client_document_id',
        'stage_code',
        'stage_order',
        'stage_name',
        'description',
        'notes',
        'status',
        'progress_percentage',
        'date_recorded',
        'updated_by',
        'actor_role',
    ];

    protected function casts(): array
    {
        return [
            'stage_order' => 'integer',
            'progress_percentage' => 'integer',
            'date_recorded' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ClientDocument::class, 'client_document_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Tampilan badge peran untuk riwayat linimasa.
     *
     * @return array{label: string, class: string, icon: string}
     */
    public function roleBadge(): array
    {
        return match (strtolower((string) $this->actor_role)) {
            'officer', 'petugas' => [
                'label' => 'Dokumen & Officer',
                'class' => 'bg-blue-100 text-blue-800 border-blue-200',
                'icon' => 'clipboard-check',
            ],
            'legal' => [
                'label' => 'Tim Legal',
                'class' => 'bg-purple-100 text-purple-800 border-purple-200',
                'icon' => 'scale',
            ],
            'klien', 'client', 'pelanggan' => [
                'label' => 'Pelanggan',
                'class' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'icon' => 'user',
            ],
            'finance' => [
                'label' => 'Finance',
                'class' => 'bg-amber-100 text-amber-800 border-amber-200',
                'icon' => 'credit-card',
            ],
            default => [
                'label' => 'Sistem Otomatis',
                'class' => 'bg-slate-100 text-slate-700 border-slate-200',
                'icon' => 'cpu',
            ],
        };
    }
}
