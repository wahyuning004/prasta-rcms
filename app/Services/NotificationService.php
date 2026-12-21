<?php

namespace App\Services;

use App\Models\ClientDocument;
use App\Models\FreeConsultation;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Collection;

class NotificationService
{
    /**
     * Kirim notifikasi ke satu pengguna tertentu.
     */
    public function sendToUser(
        int|User $user,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        string $icon = 'bell',
        string $color = 'sky'
    ): Notification {
        $userId = $user instanceof User ? $user->id : $user;

        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'action_url' => $actionUrl,
            'icon' => $icon,
            'color' => $color,
            'is_read' => false,
        ]);
    }

    /**
     * Kirim notifikasi ke seluruh pengguna dengan role tertentu.
     *
     * @param array<string>|string $roles
     */
    public function sendToRoles(
        array|string $roles,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        string $icon = 'bell',
        string $color = 'sky'
    ): Collection {
        $rolesList = is_array($roles) ? $roles : [$roles];
        $users = User::whereIn('role', $rolesList)->get();

        $notifications = collect();
        foreach ($users as $u) {
            $notifications->push(
                $this->sendToUser(
                    $u,
                    $type,
                    $title,
                    $message,
                    $actionUrl,
                    $referenceType,
                    $referenceId,
                    $icon,
                    $color
                )
            );
        }

        return $notifications;
    }

    /**
     * 1. Pelanggan mengirim dokumen -> Notifikasi ke Dokumen / Licensing Officer.
     */
    public function notifyDocumentUploaded(ClientDocument $doc, User $uploader): Collection
    {
        $order = $doc->order;
        $orderNumber = $order ? $order->order_number : ('ORD-'.$doc->order_id);
        $clientName = $uploader->name;

        return $this->sendToRoles(
            ['officer', 'petugas'],
            'document_uploaded',
            'Dokumen Baru Perlu Divalidasi',
            "Pelanggan {$clientName} mengunggah berkas \"{$doc->document_name}\" untuk pesanan {$orderNumber}.",
            route('officer.documents.show', $doc->id),
            'client_document',
            $doc->id,
            'file-text',
            'blue'
        );
    }

    /**
     * Pelanggan mengunggah revisi dokumen -> Notifikasi ke Dokumen / Licensing Officer.
     */
    public function notifyDocumentRevisionUploaded(ClientDocument $doc, User $uploader): Collection
    {
        $order = $doc->order;
        $orderNumber = $order ? $order->order_number : ('ORD-'.$doc->order_id);
        $clientName = $uploader->name;

        return $this->sendToRoles(
            ['officer', 'petugas'],
            'document_revision_uploaded',
            'Revisi Dokumen Masuk dari Pelanggan',
            "Pelanggan {$clientName} telah mengunggah revisi berkas \"{$doc->document_name}\" (v{$doc->version}) untuk pesanan {$orderNumber}.",
            route('officer.documents.show', $doc->id),
            'client_document',
            $doc->id,
            'refresh-cw',
            'indigo'
        );
    }

    /**
     * Dokumen & Officer mulai memeriksa dokumen -> Notifikasi ke Pelanggan.
     */
    public function notifyDocumentUnderReview(ClientDocument $doc): ?Notification
    {
        $order = $doc->order;
        if (! $order || ! $order->user) {
            return null;
        }

        return $this->sendToUser(
            $order->user,
            'document_under_review',
            'Dokumen Sedang Diperiksa',
            "Berkas \"{$doc->document_name}\" pada pesanan {$order->order_number} sedang dalam proses pemeriksaan kelengkapan oleh tim Dokumen & Officer.",
            route('klien.orders.show', $order->id),
            'client_document',
            $doc->id,
            'clock',
            'sky'
        );
    }

    /**
     * 2. Dokumen & Officer meminta revisi -> Notifikasi ke Pelanggan.
     */
    public function notifyDocumentRevision(ClientDocument $doc, string $revisionNotes): ?Notification
    {
        $order = $doc->order;
        if (! $order || ! $order->user) {
            return null;
        }

        return $this->sendToUser(
            $order->user,
            'document_revision',
            'Dokumen Memerlukan Revisi',
            "Dokumen \"{$doc->document_name}\" pada pesanan {$order->order_number} memerlukan perbaikan dari tim Dokumen & Officer: {$revisionNotes}",
            route('klien.orders.show', $order->id),
            'client_document',
            $doc->id,
            'alert-circle',
            'rose'
        );
    }

    /**
     * Dokumen & Officer menyatakan dokumen tidak valid -> Notifikasi ke Pelanggan.
     */
    public function notifyDocumentInvalid(ClientDocument $doc, string $reason): ?Notification
    {
        $order = $doc->order;
        if (! $order || ! $order->user) {
            return null;
        }

        return $this->sendToUser(
            $order->user,
            'document_invalid',
            'Dokumen Dinyatakan Tidak Valid',
            "Dokumen \"{$doc->document_name}\" pada pesanan {$order->order_number} dinyatakan tidak valid: {$reason}",
            route('klien.orders.show', $order->id),
            'client_document',
            $doc->id,
            'x-circle',
            'red'
        );
    }

    /**
     * Dokumen persyaratan disetujui Dokumen & Officer -> Notifikasi ke Pelanggan.
     */
    public function notifyDocumentApproved(ClientDocument $doc): ?Notification
    {
        $order = $doc->order;
        if (! $order || ! $order->user) {
            return null;
        }

        return $this->sendToUser(
            $order->user,
            'document_approved',
            'Dokumen Berhasil Divalidasi',
            "Dokumen \"{$doc->document_name}\" pada pesanan {$order->order_number} telah diverifikasi lengkap dan valid oleh Dokumen & Officer.",
            route('klien.orders.show', $order->id),
            'client_document',
            $doc->id,
            'check-circle',
            'emerald'
        );
    }

    /**
     * 3. Dokumen & Officer meneruskan berkas valid ke Legal -> Notifikasi ke Tim Legal & Compliance.
     */
    public function notifyDocumentForwardedToLegal(ClientDocument $doc): Collection
    {
        $order = $doc->order;
        $orderNumber = $order ? $order->order_number : ('ORD-'.$doc->order_id);

        return $this->sendToRoles(
            ['legal', 'konsultan'],
            'document_forwarded_to_legal',
            'Berkas Valid Diteruskan dari Dokumen & Officer',
            "Berkas \"{$doc->document_name}\" untuk pesanan {$orderNumber} telah lolos validasi Dokumen & Officer dan diteruskan untuk diproses ke instansi terkait.",
            route('legal.dashboard'),
            'client_document',
            $doc->id,
            'file-check-2',
            'indigo'
        );
    }

    /**
     * Dokumen & Officer meneruskan berkas ke Legal -> Notifikasi ke Pelanggan.
     */
    public function notifyDocumentForwardedToLegalClient(ClientDocument $doc): ?Notification
    {
        $order = $doc->order;
        if (! $order || ! $order->user) {
            return null;
        }

        return $this->sendToUser(
            $order->user,
            'document_forwarded_to_legal_client',
            'Dokumen Diteruskan ke Proses Legal',
            "Dokumen \"{$doc->document_name}\" pada pesanan {$order->order_number} telah lengkap diverifikasi dan diteruskan untuk proses pengajuan resmi ke instansi terkait.",
            route('klien.orders.show', $order->id),
            'client_document',
            $doc->id,
            'send',
            'indigo'
        );
    }

    /**
     * Seluruh dokumen pesanan lengkap diverifikasi -> Notifikasi ke Legal & Compliance.
     */
    public function notifyAllDocumentsApproved(Order $order): Collection
    {
        return $this->sendToRoles(
            ['legal', 'konsultan'],
            'legal_process',
            'Berkas Lengkap Siap Diproses',
            "Seluruh berkas persyaratan pesanan {$order->order_number} telah lengkap diverifikasi oleh Dokumen & Officer dan siap diproses ke instansi terkait.",
            route('legal.dashboard'),
            'order',
            $order->id,
            'scale',
            'sky'
        );
    }

    /**
     * Tim Legal memperbarui tahapan proses ke Instansi -> Notifikasi ke Dokumen & Officer.
     */
    public function notifyLegalInstansiProcess(Order $order, string $stageDescription): Collection
    {
        return $this->sendToRoles(
            ['officer', 'petugas'],
            'legal_instansi_process',
            'Pembaruan Proses Instansi dari Legal',
            "Tim Legal & Compliance memperbarui proses instansi pesanan {$order->order_number}: {$stageDescription}",
            route('officer.documents.client', $order->user_id),
            'order',
            $order->id,
            'landmark',
            'blue'
        );
    }

    /**
     * 4a. Legal mengirim hasil/keputusan resmi ke Dokumen -> Notifikasi ke Document Officer.
     */
    public function notifyLegalResultSent(Order $order, string $resultTitle, string $notes = ''): Collection
    {
        return $this->sendToRoles(
            ['officer', 'petugas'],
            'legal_result_sent',
            'Hasil Resmi Diterima dari Legal',
            "Tim Legal & Compliance telah menyerahkan hasil resmi \"{$resultTitle}\" untuk pesanan {$order->order_number}. Silakan periksa dan teruskan hasil kepada Pelanggan.",
            route('officer.projects.results.show', $order->id),
            'order',
            $order->id,
            'award',
            'emerald'
        );
    }

    /**
     * 4b. Legal mencatat persetujuan dari instansi -> Notifikasi ke Document Officer.
     */
    public function notifyLegalGovApproval(Order $order, ?string $notes = null, ?ClientDocument $doc = null): Collection
    {
        $docInfo = $doc ? " untuk berkas \"{$doc->document_name}\"" : '';
        $noteText = $notes ? " Catatan: {$notes}" : '';

        return $this->sendToRoles(
            ['officer', 'petugas'],
            'legal_gov_approval',
            'Instansi Menyetujui Berkas (dari Legal)',
            "Tim Legal menginformasikan bahwa instansi terkait telah menyetujui pengajuan{$docInfo} pada pesanan {$order->order_number}.{$noteText} Silakan tindak lanjuti penerbitan hasil kepada Pelanggan.",
            route('officer.documents.client', $order->user_id),
            'order',
            $order->id,
            'check-circle-2',
            'emerald'
        );
    }

    /**
     * 4c. Legal menyampaikan catatan evaluasi/penolakan instansi ke Dokumen -> Notifikasi ke Document Officer.
     * DILARANG mengirim langsung ke Pelanggan (Instansi -> Legal -> Dokumen & Officer -> Pelanggan).
     */
    public function notifyLegalGovRevision(Order $order, string $notes, ?ClientDocument $doc = null): Collection
    {
        $docInfo = $doc ? " pada berkas \"{$doc->document_name}\"" : '';

        return $this->sendToRoles(
            ['officer', 'petugas'],
            'legal_gov_revision',
            'Penolakan / Catatan Instansi dari Legal',
            "Tim Legal mencatat penolakan/catatan evaluasi dari instansi{$docInfo} untuk pesanan {$order->order_number}: {$notes}. Silakan koordinasikan dan teruskan instruksi perbaikan kepada Pelanggan.",
            route('officer.documents.client', $order->user_id),
            'order',
            $order->id,
            'alert-triangle',
            'amber'
        );
    }

    /**
     * 5. Dokumen meneruskan hasil ke Pelanggan -> Notifikasi ke Pelanggan.
     */
    public function notifyServiceResultIssued(Order $order, string $resultTitle): ?Notification
    {
        if (! $order->user) {
            return null;
        }

        return $this->sendToUser(
            $order->user,
            'service_result_issued',
            'Hasil Layanan Resmi Diterbitkan',
            "Hasil layanan untuk pesanan {$order->order_number} (\"{$resultTitle}\") telah resmi diteruskan oleh Dokumen & Officer dan dapat diunduh sekarang.",
            route('klien.orders.show', $order->id),
            'order',
            $order->id,
            'file-check-2',
            'blue'
        );
    }

    /**
     * 6. Pembayaran masuk -> Notifikasi ke Finance & Admin / Direktur.
     */
    public function notifyPaymentSubmitted(Payment $payment): Collection
    {
        $order = $payment->order;
        $orderNumber = $order ? $order->order_number : ('ORD-'.$payment->order_id);
        $amountFmt = 'Rp '.number_format((float) $payment->amount, 0, ',', '.');
        $sender = $payment->sender_name ?: ($payment->user?->name ?? 'Pelanggan');

        // Notifikasi untuk Staf Finance
        $financeNotifs = $this->sendToRoles(
            ['finance'],
            'payment_submitted',
            'Pembayaran Menunggu Verifikasi',
            "Pembayaran sebesar {$amountFmt} ({$payment->payment_method}) dari {$sender} untuk pesanan {$orderNumber} menunggu verifikasi.",
            route('finance.payments'),
            'payment',
            $payment->id,
            'wallet',
            'amber'
        );

        // Notifikasi untuk Admin / Direktur
        $adminNotifs = $this->sendToRoles(
            ['admin', 'direktur'],
            'payment_submitted_admin',
            'Transaksi Pembayaran Masuk',
            "Pembayaran pesanan {$orderNumber} sebesar {$amountFmt} telah diunggah dan masuk antrean verifikasi Finance.",
            route('admin.dashboard', ['q' => $orderNumber]),
            'payment',
            $payment->id,
            'credit-card',
            'amber'
        );

        return $financeNotifs->merge($adminNotifs);
    }

    /**
     * Pembayaran diverifikasi Finance -> Notifikasi ke Pelanggan.
     */
    public function notifyPaymentVerified(Payment $payment): ?Notification
    {
        $order = $payment->order;
        if (! $order || ! $order->user) {
            return null;
        }

        return $this->sendToUser(
            $order->user,
            'payment_verified',
            'Pembayaran Berhasil Dikonfirmasi',
            "Pembayaran Anda untuk pesanan {$order->order_number} telah diverifikasi. Silakan unggah dokumen persyaratan perizinan.",
            route('klien.orders.show', $order->id),
            'payment',
            $payment->id,
            'check-circle',
            'emerald'
        );
    }

    /**
     * Pembayaran ditolak Finance -> Notifikasi ke Pelanggan.
     */
    public function notifyPaymentRejected(Payment $payment, string $reason = ''): ?Notification
    {
        $order = $payment->order;
        if (! $order || ! $order->user) {
            return null;
        }

        $reasonText = $reason ? ": {$reason}" : '.';

        return $this->sendToUser(
            $order->user,
            'payment_rejected',
            'Pembayaran Membutuhkan Perhatian',
            "Bukti pembayaran Anda untuk pesanan {$order->order_number} belum dapat diverifikasi{$reasonText} Silakan unggah bukti baru.",
            route('klien.orders.show', $order->id),
            'payment',
            $payment->id,
            'alert-triangle',
            'rose'
        );
    }

    /**
     * 7. Pengajuan penting masuk -> Notifikasi ke Direktur / Super Admin.
     */
    public function notifyOrderCreated(Order $order): Collection
    {
        $clientName = $order->user?->name ?? 'Klien';
        $serviceName = $order->service?->name ?? ($order->resolvedService()?->name ?? 'Layanan');
        $costFmt = 'Rp '.number_format((float) ($order->total_cost ?: $order->total_amount), 0, ',', '.');

        return $this->sendToRoles(
            ['admin', 'direktur'],
            'order_created',
            'Pengajuan Pesanan Baru',
            "Pesanan baru {$order->order_number} diajukan oleh {$clientName} untuk layanan {$serviceName} ({$costFmt}).",
            route('admin.dashboard', ['q' => $order->order_number]),
            'order',
            $order->id,
            'sparkles',
            'corporate'
        );
    }

    /**
     * 8. Pelanggan mengubah kata sandi -> Notifikasi ke Petugas Dokumen & Officer.
     */
    public function notifyClientPasswordChanged(User $client, string $source = 'halaman profil'): Collection
    {
        $company = $client->company_name ?: 'Perusahaan belum diisi';
        $time = now()->timezone('Asia/Jakarta')->format('d M Y, H:i');

        return $this->sendToRoles(
            ['officer', 'petugas'],
            'client_password_changed',
            'Perubahan Kata Sandi Pelanggan',
            "Pelanggan {$client->name} ({$company}) telah memperbarui kata sandi akunnya melalui {$source} pada {$time} WIB.",
            route('officer.clients.verifications', ['q' => $client->phone ?: $client->email]),
            'user',
            $client->id,
            'key-round',
            'amber'
        );
    }

    /**
     * 9. Pertanyaan konsultasi klien di web dijawab petugas -> Notifikasi ke Klien beserta link jawaban.
     */
    public function notifyConsultationReplied(FreeConsultation $consultation): ?Notification
    {
        if (! $consultation->user_id) {
            return null;
        }

        $subject = trim((string) ($consultation->subject ?: 'Pertanyaan Konsultasi'));
        $answerUrl = route('klien.consultations.index').'#konsultasi-'.$consultation->id;

        return $this->sendToUser(
            (int) $consultation->user_id,
            'consultation_replied',
            'Pertanyaan Anda Sudah Dijawab',
            "Pertanyaan \"{$subject}\" telah dijawab oleh petugas kami. Klik notifikasi ini untuk melihat jawabannya.",
            $answerUrl,
            'free_consultation',
            $consultation->id,
            'message-square-text',
            'sky'
        );
    }
}
