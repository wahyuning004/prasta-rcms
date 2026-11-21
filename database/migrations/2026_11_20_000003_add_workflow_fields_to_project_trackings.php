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
        Schema::table('project_trackings', function (Blueprint $table) {
            if (! Schema::hasColumn('project_trackings', 'client_document_id')) {
                $table->unsignedBigInteger('client_document_id')->nullable()->after('order_id');
            }
            if (! Schema::hasColumn('project_trackings', 'actor_role')) {
                $table->string('actor_role', 50)->nullable()->after('updated_by');
            }
            if (! Schema::hasColumn('project_trackings', 'notes')) {
                $table->text('notes')->nullable()->after('description');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_trackings', function (Blueprint $table) {
            if (Schema::hasColumn('project_trackings', 'notes')) {
                $table->dropColumn('notes');
            }
            if (Schema::hasColumn('project_trackings', 'actor_role')) {
                $table->dropColumn('actor_role');
            }
            if (Schema::hasColumn('project_trackings', 'client_document_id')) {
                $table->dropColumn('client_document_id');
            }
        });
    }
};
