<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProjectTracking;

class OrderProgressService
{
    /**
     * Daftar tahapan standar pengerjaan proyek secara berurutan.
     *
     * @return array<int, array{code: string, order: int, name: string, percentage: int, default_description: string}>
     */
    public static function stages(): array
    {
        return [
            1 => [
                'code' => 'order_received',
                'order' => 1,
                'name' => 'Pesanan Diterima',
                'percentage' => 15,
                'default_description' => 'Pesanan layanan telah dikonfirmasi dan terdaftar dalam sistem antrean IzinYou.',
            ],
            2 => [
                'code' => 'payment_verification',
                'order' => 2,
                'name' => 'Verifikasi Pembayaran',
                'percentage' => 30,
                'default_description' => 'Pemeriksaan bukti transfer & konfirmasi pembayaran oleh tim Finance.',
            ],
            3 => [
                'code' => 'document_review',
                'order' => 3,
                'name' => 'Pemeriksaan Dokumen',
                'percentage' => 50,
                'default_description' => 'Pemeriksaan dan validasi kelengkapan dokumen persyaratan oleh Document & Licensing Officer.',
            ],
            4 => [
                'code' => 'in_progress',
                'order' => 4,
                'name' => 'Proses Pengerjaan',
                'percentage' => 70,
                'default_description' => 'Berkas lengkap diproses oleh tim Legal & Compliance ke instansi pemerintah / kementerian terkait.',
            ],
            5 => [
                'code' => 'awaiting_approval',
                'order' => 5,
                'name' => 'Menunggu Persetujuan',
                'percentage' => 85,
                'default_description' => 'Pengajuan izin sedang dalam penelaahan instansi berwenang atau hasil telah diterima untuk diteruskan.',
            ],
            6 => [
                'code' => 'completed',
                'order' => 6,
                'name' => 'Selesai',
                'percentage' => 100,
                'default_description' => 'Hasil layanan resmi telah diteruskan oleh Document Officer dan dapat diunduh oleh Pelanggan.',
            ],
        ];
    }

    /**
     * Cari metadata tahap berdasarkan stage_code atau nama tahap.
     *
     * @return array{code: string, order: int, name: string, percentage: int, default_description: string}
     */
    public function resolveStage(string $stageCodeOrName): array
    {
        $stages = self::stages();
        $needle = strtolower(trim($stageCodeOrName));

        // Pemetaan khusus untuk tahapan penerbitan, revisi, dan pencabutan hasil layanan
        if (in_array($needle, ['in_progress', 'processing', 'proses pengerjaan', 'proses_pengerjaan'], true)) {
            return [
                'code' => 'in_progress',
                'order' => 4,
                'name' => 'Proses Pengerjaan',
                'percentage' => 70,
                'default_description' => 'Berkas lengkap diproses oleh tim Legal & Compliance ke instansi pemerintah / kementerian terkait.',
            ];
        }

        if (in_array($needle, ['hasil_layanan_diterbitkan', 'hasil layanan diterbitkan', 'service_result_issued', 'diteruskan_ke_pelanggan', 'diteruskan ke pelanggan'], true)) {
            return [
                'code' => 'completed',
                'order' => 6,
                'name' => 'Hasil Layanan Diterbitkan',
                'percentage' => 100,
                'default_description' => 'Dokumen hasil layanan resmi telah diteruskan oleh Document Officer kepada Pelanggan dan siap diunduh.',
            ];
        }

        if (in_array($needle, ['revisi_hasil_layanan', 'revisi hasil layanan', 'service_result_revised', 'revised'], true)) {
            return [
                'code' => 'completed',
                'order' => 6,
                'name' => 'Revisi Hasil Layanan Diterbitkan',
                'percentage' => 100,
                'default_description' => 'Pembaruan/revisi dokumen hasil layanan telah diterbitkan dan dapat diunduh.',
            ];
        }

        if (in_array($needle, ['hasil_diterima_dari_legal', 'hasil diterima dari legal', 'hasil_diserahkan_ke_dokumen', 'hasil diserahkan ke dokumen', 'submitted_to_officer'], true)) {
            return [
                'code' => 'awaiting_approval',
                'order' => 5,
                'name' => 'Hasil Diterima dari Legal',
                'percentage' => 85,
                'default_description' => 'Dokumen hasil resmi dari instansi pemerintah telah diunggah oleh Legal dan diterima oleh Bagian Dokumen untuk diteruskan ke Pelanggan.',
            ];
        }

        if (in_array($needle, ['menunggu_proses_legal', 'menunggu proses legal', 'berkas_divalidasi', 'berkas divalidasi', 'diteruskan_ke_legal', 'diteruskan ke legal'], true)) {
            return [
                'code' => 'in_progress',
                'order' => 4,
                'name' => 'Menunggu Proses Legal',
                'percentage' => 60,
                'default_description' => 'Berkas persyaratan telah divalidasi oleh Document Officer dan diteruskan untuk Menunggu Proses Legal.',
            ];
        }

        if (in_array($needle, ['diproses_ke_pemerintah', 'diproses ke pemerintah', 'diproses_ke_instansi', 'diproses ke instansi', 'sedang diproses ke instansi', 'menunggu_hasil', 'menunggu hasil', 'menunggu_hasil_instansi', 'menunggu hasil instansi'], true)) {
            return [
                'code' => 'in_progress',
                'order' => 4,
                'name' => 'Diproses ke Instansi Terkait',
                'percentage' => 70,
                'default_description' => 'Berkas sedang diproses oleh Tim Legal ke instansi pemerintah dan menunggu keputusan hasil resmi.',
            ];
        }

        if (in_array($needle, ['ditolak_instansi', 'ditolak instansi', 'penolakan_instansi', 'penolakan instansi'], true)) {
            return [
                'code' => 'document_review',
                'order' => 3,
                'name' => 'Catatan Penolakan Instansi Diterima',
                'percentage' => 45,
                'default_description' => 'Instansi mengembalikan atau menolak berkas, informasi disampaikan oleh Legal ke Dokumen & Officer untuk dikoordinasikan.',
            ];
        }

        if (in_array($needle, ['disetujui_instansi', 'disetujui instansi', 'persetujuan_instansi', 'persetujuan instansi'], true)) {
            return [
                'code' => 'awaiting_approval',
                'order' => 5,
                'name' => 'Disetujui Instansi (Menunggu Hasil)',
                'percentage' => 85,
                'default_description' => 'Instansi telah menyetujui pengajuan berkas resmi, diserahkan ke Bagian Dokumen untuk diteruskan ke Pelanggan.',
            ];
        }

        if (in_array($needle, ['perlu_revisi', 'perlu revisi', 'revisi_dokumen', 'revisi dokumen'], true)) {
            return [
                'code' => 'document_review',
                'order' => 3,
                'name' => 'Perlu Revisi',
                'percentage' => 40,
                'default_description' => 'Terdapat kekurangan atau perbaikan berkas persyaratan yang harus diperbaiki oleh Pelanggan.',
            ];
        }

        if (in_array($needle, ['revokasi_hasil_layanan', 'hasil layanan dicabut', 'service_result_revoked', 'revoked'], true)) {
            return [
                'code' => 'awaiting_approval',
                'order' => 5,
                'name' => 'Hasil Layanan Dicabut / Ditinjau Ulang',
                'percentage' => 85,
                'default_description' => 'Penerbitan hasil layanan ditarik atau dibatalkan untuk peninjauan ulang.',
            ];
        }

        foreach ($stages as $stage) {
            if (strtolower($stage['code']) === $needle || strtolower($stage['name']) === $needle) {
                return $stage;
            }
        }

        return [
            'code' => 'custom',
            'order' => 4,
            'name' => $stageCodeOrName,
            'percentage' => 70,
            'default_description' => $stageCodeOrName,
        ];
    }

    /**
     * Catat tahapan progres baru dan sinkronkan persentase & status pada tabel orders.
     */
    public function recordStage(
        Order $order,
        string $stageCodeOrName,
        string $status = 'completed',
        ?string $description = null,
        ?int $updatedBy = null,
        ?int $clientDocumentId = null,
        ?string $actorRole = null,
        ?string $notes = null
    ): ProjectTracking {
        if ($order->isCancelled() && $stageCodeOrName !== 'order_cancelled') {
            throw new \DomainException('Pesanan telah dibatalkan dan linimasa tidak dapat diperbarui.');
        }

        $stage = $this->resolveStage($stageCodeOrName);
        $percentage = $this->calculateStagePercentage($stage, $status, $order);

        $tracking = ProjectTracking::create([
            'order_id' => $order->id,
            'client_document_id' => $clientDocumentId,
            'stage_code' => $stage['code'],
            'stage_order' => $stage['order'],
            'stage_name' => $stage['name'],
            'description' => $description ?: $stage['default_description'],
            'notes' => $notes,
            'status' => $status,
            'progress_percentage' => $percentage,
            'date_recorded' => now(),
            'updated_by' => $updatedBy,
            'actor_role' => $actorRole,
        ]);

        // Hitung persentase konsisten tertinggi yang pernah dicapai order
        $highestPercent = max((int) $order->progress_percentage, $percentage);
        if ($stage['code'] === 'completed' && $status === 'completed') {
            $highestPercent = 100;
        }

        $orderUpdate = [
            'current_stage' => $stage['name'],
            'progress_percentage' => $highestPercent,
        ];

        if ($stage['code'] === 'completed' && $status === 'completed') {
            $orderUpdate['status'] = 'completed';
            $orderUpdate['completed_at'] = $order->completed_at ?? now();
        } elseif ($stage['order'] >= 3 && $order->status === 'pending') {
            $orderUpdate['status'] = 'processing';
        } elseif ($stage['code'] === 'payment_verification' && $status === 'completed' && $order->status === 'pending') {
            $orderUpdate['status'] = 'processing';
        }

        $order->update($orderUpdate);

        return $tracking;
    }

    /**
     * Catat linimasa otomatis pelanggan dari event workflow berkas secara berurutan.
     * Alur: Pelanggan -> Dokumen & Officer -> Validasi -> Legal -> Instansi -> Legal -> Dokumen & Officer -> Pelanggan.
     */
    public function recordWorkflowTimeline(
        Order $order,
        string $eventKey,
        ?\App\Models\ClientDocument $document = null,
        ?string $customNotes = null,
        ?int $actorId = null,
        ?string $actorRole = null
    ): ProjectTracking {
        if ($order->isCancelled()) {
            throw new \DomainException('Pesanan telah dibatalkan dan linimasa tidak dapat diperbarui.');
        }

        $event = match (strtolower(trim($eventKey))) {
            'berkas_diterima', 'dokumen_diterima', 'upload' => [
                'stage_name' => 'Dokumen Diterima',
                'description' => 'Berkas Anda telah diterima dan menunggu pemeriksaan.',
                'stage_code' => 'document_review',
                'stage_order' => 3,
                'status' => 'completed',
                'percentage' => 35,
                'actor_role' => $actorRole ?: 'klien',
            ],
            'sedang_diperiksa' => [
                'stage_name' => 'Berkas Sedang Diperiksa',
                'description' => 'Berkas Anda sedang diperiksa oleh tim Dokumen & Officer.',
                'stage_code' => 'document_review',
                'stage_order' => 3,
                'status' => 'in_progress',
                'percentage' => 45,
                'actor_role' => $actorRole ?: 'officer',
            ],
            'perlu_revisi', 'rejected' => [
                'stage_name' => 'Perlu Revisi',
                'description' => 'Berkas memerlukan perbaikan. Silakan periksa catatan revisi.',
                'stage_code' => 'document_review',
                'stage_order' => 3,
                'status' => 'in_progress',
                'percentage' => 40,
                'actor_role' => $actorRole ?: 'officer',
            ],
            'revisi_diterima', 'revisi_upload', 'upload_revisi' => [
                'stage_name' => 'Revisi Diterima',
                'description' => 'Revisi berkas telah diterima dan menunggu pemeriksaan kembali.',
                'stage_code' => 'document_review',
                'stage_order' => 3,
                'status' => 'completed',
                'percentage' => 45,
                'actor_role' => $actorRole ?: 'klien',
            ],
            'valid', 'berkas_valid', 'lolos_validasi', 'approved' => [
                'stage_name' => 'Berkas Lolos Validasi',
                'description' => 'Seluruh dokumen telah diperiksa dan dinyatakan valid.',
                'stage_code' => 'document_review',
                'stage_order' => 3,
                'status' => 'completed',
                'percentage' => 55,
                'actor_role' => $actorRole ?: 'officer',
            ],
            'diteruskan_ke_legal' => [
                'stage_name' => 'Berkas Diteruskan ke Legal',
                'description' => 'Berkas Anda telah diteruskan kepada tim Legal untuk proses selanjutnya.',
                'stage_code' => 'in_progress',
                'stage_order' => 4,
                'status' => 'in_progress',
                'percentage' => 65,
                'actor_role' => $actorRole ?: 'officer',
            ],
            'diproses_ke_instansi' => [
                'stage_name' => 'Sedang Diproses ke Instansi',
                'description' => 'Berkas sedang diproses oleh tim Legal ke Instansi terkait.',
                'stage_code' => 'in_progress',
                'stage_order' => 4,
                'status' => 'in_progress',
                'percentage' => 75,
                'actor_role' => $actorRole ?: 'legal',
            ],
            'menunggu_hasil_instansi' => [
                'stage_name' => 'Menunggu Hasil Instansi',
                'description' => 'Proses sedang menunggu hasil dari Instansi.',
                'stage_code' => 'awaiting_approval',
                'stage_order' => 5,
                'status' => 'in_progress',
                'percentage' => 85,
                'actor_role' => $actorRole ?: 'legal',
            ],
            'ditolak_instansi', 'perlu_perbaikan' => [
                'stage_name' => 'Perlu Perbaikan',
                'description' => 'Pengajuan mendapatkan catatan/perbaikan dari Instansi.',
                'stage_code' => 'document_review',
                'stage_order' => 3,
                'status' => 'in_progress',
                'percentage' => 40,
                'actor_role' => $actorRole ?: 'officer',
            ],
            'disetujui_instansi' => [
                'stage_name' => 'Disetujui Instansi',
                'description' => 'Pengajuan Anda telah disetujui oleh Instansi.',
                'stage_code' => 'awaiting_approval',
                'stage_order' => 5,
                'status' => 'completed',
                'percentage' => 90,
                'actor_role' => $actorRole ?: 'legal',
            ],
            'selesai', 'hasil_layanan_diterbitkan' => [
                'stage_name' => 'Hasil Layanan Diterbitkan',
                'description' => 'Hasil layanan resmi telah diterbitkan dan dapat diunduh oleh Pelanggan.',
                'stage_code' => 'completed',
                'stage_order' => 6,
                'status' => 'completed',
                'percentage' => 100,
                'actor_role' => $actorRole ?: 'officer',
            ],
            default => [
                'stage_name' => ucwords(str_replace('_', ' ', $eventKey)),
                'description' => $customNotes ?: 'Pembaruan linimasa otomatis pengerjaan proyek.',
                'stage_code' => 'in_progress',
                'stage_order' => 4,
                'status' => 'in_progress',
                'percentage' => max(15, (int) $order->progress_percentage),
                'actor_role' => $actorRole ?: 'system',
            ],
        };

        $effectivePercentage = max((int) $order->progress_percentage, $event['percentage']);

        $tracking = ProjectTracking::create([
            'order_id' => $order->id,
            'client_document_id' => $document?->id,
            'stage_code' => $event['stage_code'],
            'stage_order' => $event['stage_order'],
            'stage_name' => $event['stage_name'],
            'description' => $event['description'],
            'notes' => $customNotes,
            'status' => $event['status'],
            'progress_percentage' => $effectivePercentage,
            'date_recorded' => now(),
            'updated_by' => $actorId,
            'actor_role' => $event['actor_role'],
        ]);

        $orderUpdate = [
            'current_stage' => $event['stage_name'],
            'progress_percentage' => $effectivePercentage,
        ];

        if ($event['stage_code'] === 'completed' && $event['status'] === 'completed') {
            $orderUpdate['status'] = 'completed';
            $orderUpdate['completed_at'] = $order->completed_at ?? now();
        } elseif ($order->status === 'pending') {
            $orderUpdate['status'] = 'processing';
        }

        $order->update($orderUpdate);

        return $tracking;
    }

    /**
     * Bangun struktur timeline 6 tahapan untuk UI pelanggan dan staf.
     *
     * @return array<int, array{code: string, order: int, name: string, status: string, description: string, updated_at: ?string, percentage: int}>
     */
    public function buildTimeline(Order $order): array
    {
        $trackings = $order->relationLoaded('trackings')
            ? $order->trackings
            : $order->trackings()->get();

        $byCode = [];
        $highestCompletedOrder = 0;

        foreach ($trackings as $track) {
            $code = $track->stage_code ?: $this->resolveStage($track->stage_name)['code'];
            $byCode[$code] = $track;
            $stageOrder = (int) ($track->stage_order ?: $this->resolveStage($track->stage_name)['order']);
            if ($track->status === 'completed' && $stageOrder > $highestCompletedOrder) {
                $highestCompletedOrder = $stageOrder;
            }
        }

        if ($order->status === 'completed') {
            $highestCompletedOrder = 6;
        }

        $serviceResult = $order->relationLoaded('serviceResult')
            ? $order->serviceResult
            : $order->serviceResult()->first();

        $timeline = [];
        foreach (self::stages() as $stage) {
            $matched = $byCode[$stage['code']] ?? null;
            $status = 'pending';

            if ($matched) {
                $status = in_array($matched->status, ['completed', 'in_progress', 'pending'], true)
                    ? $matched->status
                    : 'completed';
            } elseif ($stage['order'] <= $highestCompletedOrder) {
                $status = 'completed';
            }

            $stageName = $stage['name'];
            $stageDescription = $matched?->description ?? $stage['default_description'];
            $stageUpdatedAt = $matched?->date_recorded?->format('d M Y, H:i') ?? null;

            // Jika hasil layanan resmi telah diterbitkan, sesuaikan informasi pada tahapan akhir (Stage 6)
            if ($stage['code'] === 'completed' && $serviceResult && in_array($serviceResult->status, ['issued', 'revised'], true)) {
                $stageName = 'Hasil Layanan Diterbitkan';
                $stageDescription = 'Dokumen hasil layanan resmi ('.$serviceResult->result_title.') telah diverifikasi dan resmi diteruskan oleh Document Officer kepada Pelanggan.';
                $stageUpdatedAt = $serviceResult->issued_at?->format('d M Y, H:i') ?? $stageUpdatedAt;
                $status = 'completed';
            } elseif ($stage['code'] === 'awaiting_approval' && $serviceResult && !empty($serviceResult->file_path)) {
                $stageName = 'Hasil Diterima dari Legal';
                $stageDescription = 'Dokumen hasil resmi dari instansi pemerintah telah diterima dari Legal dan siap diteruskan oleh Document Officer kepada Pelanggan.';
                $stageUpdatedAt = $serviceResult->updated_at?->format('d M Y, H:i') ?? $stageUpdatedAt;
                $status = 'completed';
            }

            $timeline[] = [
                'code' => $stage['code'],
                'order' => $stage['order'],
                'name' => $stageName,
                'status' => $status,
                'description' => $stageDescription,
                'updated_at' => $stageUpdatedAt,
                'percentage' => $stage['percentage'],
            ];
        }

        return $timeline;
    }

    /**
     * Hitung persentase progres untuk tahapan tertentu.
     *
     * @param  array{code: string, order: int, name: string, percentage: int, default_description: string}  $stage
     */
    protected function calculateStagePercentage(array $stage, string $status, Order $order): int
    {
        if ($status === 'completed') {
            return $stage['percentage'];
        }

        if ($status === 'in_progress') {
            $prevOrder = max(1, $stage['order'] - 1);
            $prevPercent = self::stages()[$prevOrder]['percentage'] ?? 15;
            $inProgressPercent = (int) round(($prevPercent + $stage['percentage']) / 2);

            return max((int) $order->progress_percentage, $inProgressPercent);
        }

        return max(0, (int) $order->progress_percentage);
    }
}
