<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `client_documents` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'uploaded'");
            DB::statement("ALTER TABLE `client_document_versions` MODIFY COLUMN `review_status` VARCHAR(50) NOT NULL DEFAULT 'uploaded'");
        } else {
            Schema::table('client_documents', function (Blueprint $table) {
                $table->string('status', 50)->default('uploaded')->change();
            });
            if (Schema::hasTable('client_document_versions')) {
                Schema::table('client_document_versions', function (Blueprint $table) {
                    $table->string('review_status', 50)->default('uploaded')->change();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `client_documents` MODIFY COLUMN `status` ENUM('uploaded', 'approved', 'rejected') NOT NULL DEFAULT 'uploaded'");
        } else {
            Schema::table('client_documents', function (Blueprint $table) {
                $table->string('status', 30)->default('uploaded')->change();
            });
        }
    }
};
