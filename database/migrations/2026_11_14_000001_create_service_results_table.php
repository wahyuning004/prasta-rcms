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
        // Cegah eksekusi ganda jika tabel service_results sudah ada di database MySQL
        if (! Schema::hasTable('service_results')) {
            Schema::create('service_results', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id')->unique();
                $table->string('result_title');
                $table->string('result_type', 100)->nullable();
                $table->string('result_number', 100)->nullable();
                $table->text('result_description')->nullable();
                $table->string('file_path')->nullable();
                $table->string('original_filename')->nullable();
                $table->string('file_size', 50)->nullable();
                $table->string('mime_type', 120)->nullable();
                $table->enum('status', ['draft', 'issued', 'revised', 'revoked'])->default('draft');
                $table->unsignedBigInteger('issued_by')->nullable();
                $table->timestamp('issued_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
                $table->foreign('issued_by')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Jangan hapus tabel di database produksi
    }
};
