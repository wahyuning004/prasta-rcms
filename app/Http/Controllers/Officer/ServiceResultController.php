<?php

namespace App\Http\Controllers\Officer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ServiceRequirement;
use App\Models\ServiceResult;
use App\Services\OrderProgressService;
use App\Services\SecureDocumentStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServiceResultController extends Controller
{
    /**
     * Tampilkan detail pesanan internal bagian Hasil Layanan & Formulir Penerbitan.
     * Hanya dapat diakses oleh pihak internal berwenang: Admin, Direktur, Officer, Petugas, Legal, Konsultan.
     */
    public function show(Order $order): View
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || $user->isOfficer() || $user->isLegal()), 403, 'Akses ditolak (RBAC). Hanya petugas internal berwenang yang dapat mengelola hasil layanan.');

        $order->load([
            'user',
            'service.category',
            'items.service',
            'documents.requirement',
            'documents.versions',
            'trackings.updater',
            'serviceResult.issuer',
        ]);

        $service = $order->resolvedService();
        $allRequirements = $service ? ServiceRequirement::where('service_id', $service->id)->get() : collect();
        $mandatoryRequirements = $allRequirements->where('is_mandatory', true)->values();
        $docsByRequirement = $order->documents->keyBy('service_requirement_id');
        $isDocsApproved = $order->areDocumentsApproved();
        $isPureLegal = $user->isLegal() && ! $user->isOfficer() && ! $user->isAdmin();

        return view('officer.results.manage', [
            'user' => $user,
            'isPureLegal' => $isPureLegal,
            'order' => $order,
            'service' => $service,
            'serviceResult' => $order->serviceResult,
            'allRequirements' => $allRequirements,
            'mandatoryRequirements' => $mandatoryRequirements,
            'docsByRequirement' => $docsByRequirement,
            'isDocsApproved' => $isDocsApproved,
        ]);
    }

    /**
     * Simpan Draft, Terbitkan (Issued), Revisi, atau Revokasi Hasil Layanan.
     */
    public function storeOrUpdate(
        Request $request,
        Order $order,
        SecureDocumentStorageService $storageService,
        OrderProgressService $progressService
    ): RedirectResponse {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || $user->isOfficer() || $user->isLegal()), 403, 'Akses ditolak (RBAC). Hanya petugas internal berwenang yang dapat menerbitkan hasil layanan.');

        $validated = $request->validate([
            'result_title' => ['required', 'string', 'max:255'],
            'result_type' => ['nullable', 'string', 'max:100'],
            'result_number' => ['nullable', 'string', 'max:100'],
            'result_description' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', 'in:draft,issued,revised,revoked'],
            'file_result' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            'gov_decision' => ['nullable', 'string', 'in:issued_by_gov,revision_requested'],
        ], [
            'result_title.required' => 'Judul hasil layanan wajib diisi.',
            'status.required' => 'Status hasil layanan wajib dipilih.',
            'status.in' => 'Status hasil layanan tidak valid.',
            'file_result.mimes' => 'Format berkas harus berupa PDF, JPG, JPEG, PNG, DOC, DOCX, XLS, atau XLSX.',
            'file_result.max' => 'Ukuran berkas hasil layanan maksimal 10 MB.',
        ]);

        $targetStatus = $validated['status'];
        $isDocsApproved = $order->areDocumentsApproved();
        $existingResult = $order->serviceResult;
        $isPureLegal = $user->isLegal() && ! $user->isOfficer() && ! $user->isAdmin();
        $govDecision = $request->input('gov_decision', 'issued_by_gov');

        // ATURAN KEWENANGAN ALUR BISNIS:
        // Legal bertugas mengurus proses ke Pemerintah/Instansi dan menyerahkan hasil/keputusan resmi kepada Dokumen.
        // HANYA Document & Licensing Officer (atau Administrator) yang berwenang meneruskan dan menerbitkan hasil resmi kepada Pelanggan.
        if ($isPureLegal && in_array($targetStatus, ['issued', 'revised'], true)) {
            return back()->withInput()->with('error', 'Sesuai alur kewenangan (SOP), tim Legal & Compliance bertugas mengurus proses ke Pemerintah/Instansi dan menyerahkan hasil resmi kepada Bagian Dokumen. Hanya Document & Licensing Officer (atau Administrator) yang berwenang meneruskan dan menerbitkan hasil resmi kepada Pelanggan. Silakan simpan berkas dengan status Draft / Serahkan ke Dokumen.');
        }

        // Jika Legal melaporkan permintaan revisi atau penolakan dari instansi: Legal -> Dokumen
        if ($isPureLegal && $govDecision === 'revision_requested') {
            $rawNotes = trim((string) ($validated['notes'] ?? 'Pemerintah / Instansi terkait meminta perbaikan atau kelengkapan dokumen persyaratan.'));
            $formattedNote = str_starts_with($rawNotes, '[Catatan Instansi via Legal ke Dokumen]')
                ? $rawNotes
                : '[Catatan Instansi via Legal ke Dokumen]: '.$rawNotes;

            $serviceResult = ServiceResult::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'result_title' => trim($validated['result_title']),
                    'result_type' => trim((string) ($validated['result_type'] ?? '')),
                    'result_number' => trim((string) ($validated['result_number'] ?? '')),
                    'result_description' => trim((string) ($validated['result_description'] ?? '')),
                    'notes' => $formattedNote,
                    'status' => 'draft',
                ]
            );

            try {
                $progressService->recordStage(
                    $order,
                    'in_progress',
                    'in_progress',
                    'Tim Legal & Compliance menyampaikan catatan perbaikan/penolakan dari Pemerintah/Instansi kepada Bagian Dokumen: '.$formattedNote,
                    $user->id
                );
            } catch (\Throwable) {
            }

            try {
                app(\App\Services\NotificationService::class)->notifyLegalGovRevision($order, $formattedNote);
            } catch (\Throwable) {
            }

            return redirect()->route('officer.projects.results.show', $order->id)
                ->with('success', 'Catatan penolakan atau permintaan revisi dari instansi pemerintah berhasil disimpan dan disampaikan kepada Bagian Dokumen untuk dikoordinasikan ke Pelanggan.');
        }

        // ATURAN 1: Hasil layanan HANYA dapat diterbitkan (issued / revised) setelah dokumen pelanggan selesai diverifikasi/approved
        if (in_array($targetStatus, ['issued', 'revised'], true) && ! $isDocsApproved) {
            return back()->withInput()->with('error', 'Hasil layanan TIDAK DAPAT DITERBITKAN (Issued / Revised). Seluruh dokumen persyaratan pelanggan harus diverifikasi/disetujui (approved) terlebih dahulu sesuai alur sistem. Silakan simpan sebagai Draft terlebih dahulu.');
        }

        // ATURAN 2: Berkas hasil wajib ada saat status diterbitkan (issued / revised)
        $hasExistingFile = $existingResult && ! empty($existingResult->file_path);
        if (in_array($targetStatus, ['issued', 'revised'], true) && ! $request->hasFile('file_result') && ! $hasExistingFile) {
            return back()->withInput()->with('error', 'Status "Issued" hanya boleh digunakan ketika dokumen resmi memang sudah diterbitkan oleh Pemerintah/Instansi dan hasil resminya sudah diterima oleh Legal (berkas hasil resmi wajib ada).');
        }

        // ATURAN KHUSUS STATUS ISSUED:
        // Status "Issued" hanya boleh digunakan ketika dokumen resmi memang sudah diterbitkan oleh Pemerintah/Instansi dan hasil resminya sudah diterima oleh Legal.
        // Jangan gunakan "Issued" untuk dokumen yang masih Draft, masih diproses, atau masih menunggu hasil.
        if ($targetStatus === 'issued') {
            if ($existingResult && str_contains($existingResult->notes ?? '', '[Catatan Instansi via Legal ke Dokumen]') && ! $request->hasFile('file_result')) {
                return back()->withInput()->with('error', 'Status "Issued" tidak dapat digunakan: Instansi pemerintah masih meminta perbaikan dokumen persyaratan.');
            }
        }

        // ATURAN 6 & 7: Simpan berkas ke penyimpanan privat aman
        $fileAttributes = [];
        if ($request->hasFile('file_result')) {
            try {
                $stored = $storageService->storeServiceResultFile($request->file('file_result'), $order);
                $fileAttributes = [
                    'file_path' => $stored['stored_path'],
                    'original_filename' => $stored['original_filename'],
                    'file_size' => $stored['file_size'],
                    'mime_type' => $stored['mime_type'],
                ];
            } catch (\InvalidArgumentException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
        }

        $attributes = [
            'result_title' => trim($validated['result_title']),
            'result_type' => trim((string) ($validated['result_type'] ?? '')),
            'result_number' => trim((string) ($validated['result_number'] ?? '')),
            'result_description' => trim((string) ($validated['result_description'] ?? '')),
            'notes' => trim((string) ($validated['notes'] ?? '')),
            'status' => $targetStatus,
        ];

        if (! empty($fileAttributes)) {
            $attributes = array_merge($attributes, $fileAttributes);
        }

        // ATURAN 5: Saat diterbitkan, simpan issued_by, simpan issued_at, ubah status menjadi issued
        if ($targetStatus === 'issued') {
            $attributes['issued_by'] = $user->id;
            $attributes['issued_at'] = now();
        } elseif ($targetStatus === 'revised' && (! $existingResult || ! $existingResult->issued_at)) {
            $attributes['issued_by'] = $user->id;
            $attributes['issued_at'] = now();
        } elseif ($targetStatus === 'draft' && $existingResult && in_array($existingResult->status, ['issued', 'revised'], true)) {
            // Jika sebelumnya issued lalu dikembalikan ke draft, batalkan tanggal terbit dan status selesai pesanan
            $attributes['issued_by'] = null;
            $attributes['issued_at'] = null;
            $order->update([
                'current_stage' => 'Proses Pengerjaan',
                'progress_percentage' => 70,
                'status' => 'processing',
                'completed_at' => null,
            ]);
        }

        $serviceResult = ServiceResult::updateOrCreate(
            ['order_id' => $order->id],
            $attributes
        );

        // Sinkronisasi status pengerjaan proyek dan pencatatan riwayat aktivitas pelacakan (project_trackings)
        $regNumber = $serviceResult->result_number ? ' (No: '.$serviceResult->result_number.')' : '';

        // Kasus A: Legal mengunggah hasil resmi dan menyerahkannya ke Dokumen
        if ($isPureLegal) {
            try {
                $progressService->recordStage(
                    $order,
                    'hasil_diterima_dari_legal',
                    'completed',
                    'Dokumen hasil resmi dari Pemerintah/Instansi ("'.$serviceResult->result_title.'")'.$regNumber.' telah diunggah oleh Legal & Compliance ('.$user->name.') dan diterima oleh Bagian Dokumen untuk diteruskan ke Pelanggan.',
                    $user->id
                );
            } catch (\Throwable) {
            }

            // Notifikasi ke Bagian Dokumen: Hasil Resmi Diterima dari Legal
            try {
                app(\App\Services\NotificationService::class)->notifyLegalResultSent($order, $serviceResult->result_title, (string) $serviceResult->notes);
            } catch (\Throwable) {
            }

            return redirect()->route('officer.projects.results.show', $order->id)
                ->with('success', 'Dokumen hasil resmi dari Pemerintah/Instansi untuk pesanan '.$order->order_number.' berhasil disimpan dan diserahkan kepada Bagian Dokumen untuk diteruskan ke Pelanggan.');
        }

        // Kasus B: Document Officer (atau Admin) memproses hasil (Issued / Revised / Revoked / Draft)
        if ($targetStatus === 'issued') {
            try {
                $progressService->recordWorkflowTimeline(
                    $order,
                    'selesai',
                    null,
                    'Dokumen hasil resmi ('.$serviceResult->result_title.') telah diverifikasi dan diterbitkan kepada Pelanggan.',
                    $user->id,
                    'officer'
                );
            } catch (\Throwable) {
                // Jangan gagalkan penerbitan jika ada kendala pencatatan linimasa
            }

            // Notifikasi ke Pelanggan: Hasil Layanan Resmi Diterbitkan
            try {
                app(\App\Services\NotificationService::class)->notifyServiceResultIssued($order, $serviceResult->result_title);
            } catch (\Throwable) {
            }
        } elseif ($targetStatus === 'revised') {
            try {
                $progressService->recordStage(
                    $order,
                    'revisi_hasil_layanan',
                    'completed',
                    'Pembaruan / revisi hasil layanan untuk pesanan '.$order->order_number.' ("'.$serviceResult->result_title.'")'.$regNumber.' telah diteruskan oleh Document & Licensing Officer ('.$user->name.') kepada Pelanggan.',
                    $user->id
                );
            } catch (\Throwable) {
            }
        } elseif ($targetStatus === 'revoked') {
            try {
                \App\Models\ProjectTracking::create([
                    'order_id' => $order->id,
                    'stage_code' => 'awaiting_approval',
                    'stage_order' => 5,
                    'stage_name' => 'Hasil Layanan Dicabut',
                    'description' => 'Penerbitan hasil layanan untuk pesanan '.$order->order_number.' telah dicabut oleh Document & Licensing Officer ('.$user->name.'). Catatan: '.($serviceResult->notes ?: 'Hasil layanan ditarik untuk peninjauan kembali.'),
                    'status' => 'in_progress',
                    'progress_percentage' => 85,
                    'date_recorded' => now(),
                    'updated_by' => $user->id,
                ]);

                $order->update([
                    'current_stage' => 'Menunggu Persetujuan',
                    'progress_percentage' => 85,
                    'status' => 'processing',
                ]);
            } catch (\Throwable) {
            }
        }

        $statusMessage = match ($targetStatus) {
            'draft' => 'Draft hasil layanan untuk pesanan '.$order->order_number.' berhasil disimpan.',
            'issued' => 'Hasil layanan untuk pesanan '.$order->order_number.' berhasil RESMI DITERUSKAN & DITERBITKAN kepada Pelanggan.',
            'revised' => 'Hasil layanan untuk pesanan '.$order->order_number.' berhasil diperbarui dan diteruskan kepada Pelanggan (Revisi).',
            'revoked' => 'Hasil layanan untuk pesanan '.$order->order_number.' telah DIREVOKASI / DIBATALKAN.',
        };

        return redirect()->route('officer.projects.results.show', $order->id)
            ->with('success', $statusMessage);
    }

    /**
     * Unduh berkas dokumen hasil layanan untuk keperluan staf internal (Admin/Officer/Legal).
     */
    public function download(ServiceResult $result, SecureDocumentStorageService $storageService): BinaryFileResponse
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || $user->isOfficer() || $user->isLegal()), 403, 'Akses ditolak (RBAC). Hanya petugas internal berwenang yang dapat mengunduh dokumen hasil.');

        return $storageService->serveServiceResultDownload($result, $user, true);
    }
}
