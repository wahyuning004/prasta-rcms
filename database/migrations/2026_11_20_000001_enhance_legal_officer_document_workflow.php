<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom alur pemisahan Legal dan Dokumen pada client_documents
        Schema::table('client_documents', function (Blueprint $table) {
            if (! Schema::hasColumn('client_documents', 'forwarded_to_legal_at')) {
                $table->timestamp('forwarded_to_legal_at')->nullable()->after('verified_at');
            }
            if (! Schema::hasColumn('client_documents', 'forwarded_to_legal_by')) {
                $table->unsignedBigInteger('forwarded_to_legal_by')->nullable()->after('forwarded_to_legal_at');
            }
            if (! Schema::hasColumn('client_documents', 'legal_processed_at')) {
                $table->timestamp('legal_processed_at')->nullable()->after('forwarded_to_legal_by');
            }
            if (! Schema::hasColumn('client_documents', 'legal_processed_by')) {
                $table->unsignedBigInteger('legal_processed_by')->nullable()->after('legal_processed_at');
            }
            if (! Schema::hasColumn('client_documents', 'instansi_status')) {
                $table->string('instansi_status', 50)->nullable()->after('legal_processed_by');
            }
            if (! Schema::hasColumn('client_documents', 'instansi_notes')) {
                $table->text('instansi_notes')->nullable()->after('instansi_status');
            }
            if (! Schema::hasColumn('client_documents', 'legal_notes')) {
                $table->text('legal_notes')->nullable()->after('instansi_notes');
            }
            if (! Schema::hasColumn('client_documents', 'officer_notes')) {
                $table->text('officer_notes')->nullable()->after('legal_notes');
            }
            if (! Schema::hasColumn('client_documents', 'returned_to_officer_at')) {
                $table->timestamp('returned_to_officer_at')->nullable()->after('officer_notes');
            }
            if (! Schema::hasColumn('client_documents', 'communicated_to_client_at')) {
                $table->timestamp('communicated_to_client_at')->nullable()->after('returned_to_officer_at');
            }
        });

        // 2. Buat tabel audit trail alur perpindahan berkas (document_workflow_logs)
        if (! Schema::hasTable('document_workflow_logs')) {
            Schema::create('document_workflow_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('client_document_id')->constrained('client_documents')->onDelete('cascade');
                $table->foreignId('order_id')->constrained('orders')->onDelete('cascade');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('actor_role', 50); // officer, legal, klien, admin
                $table->string('action', 60); // upload, revisi_upload, periksa, validasi, minta_revisi, tidak_valid, teruskan_ke_legal, proses_instansi, catat_hasil_instansi, kembalikan_ke_officer, teruskan_ke_klien
                $table->string('from_status', 50)->nullable();
                $table->string('to_status', 50);
                $table->text('notes')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index(['client_document_id', 'created_at']);
                $table->index(['order_id', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_workflow_logs');

        Schema::table('client_documents', function (Blueprint $table) {
            $table->dropColumn([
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
            ]);
        });
    }
};
