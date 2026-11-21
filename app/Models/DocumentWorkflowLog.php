<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentWorkflowLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_document_id',
        'order_id',
        'actor_id',
        'actor_role',
        'action',
        'from_status',
        'to_status',
        'notes',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ClientDocument::class, 'client_document_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Label aksi yang mudah dipahami dalam bahasa Indonesia.
     */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'upload' => 'Unggah Dokumen Awal',
            'revisi_upload' => 'Unggah Dokumen Revisi',
            'mulai_periksa' => 'Mulai Pemeriksaan Dokumen',
            'validasi' => 'Dokumen Divalidasi / Lolos',
            'minta_revisi' => 'Permintaan Revisi ke Pelanggan',
            'tidak_valid' => 'Dokumen Dinyatakan Tidak Valid',
            'teruskan_ke_legal' => 'Diteruskan ke Bagian Legal',
            'proses_instansi' => 'Diproses ke Instansi Terkait',
            'menunggu_hasil_instansi' => 'Menunggu Keputusan Instansi',
            'catat_hasil_instansi' => 'Pencatatan Hasil dari Instansi',
            'kembalikan_ke_officer' => 'Hasil Instansi Diteruskan ke Dokumen & Officer',
            'teruskan_ke_klien' => 'Pemberitahuan Diteruskan ke Pelanggan',
            'terbitkan_hasil' => 'Hasil Layanan Resmi Diterbitkan',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }

    /**
     * Badge peran aktor.
     */
    public function roleBadge(): array
    {
        return match ($this->actor_role) {
            'officer', 'petugas' => [
                'label' => 'Dokumen & Officer',
                'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
            ],
            'legal', 'konsultan' => [
                'label' => 'Legal & Regulatory',
                'badge' => 'bg-purple-50 text-purple-700 border-purple-200',
            ],
            'klien' => [
                'label' => 'Pelanggan',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ],
            'admin', 'direktur' => [
                'label' => 'Administrator',
                'badge' => 'bg-slate-100 text-slate-700 border-slate-200',
            ],
            default => [
                'label' => ucfirst($this->actor_role),
                'badge' => 'bg-slate-100 text-slate-600 border-slate-200',
            ],
        };
    }
}
