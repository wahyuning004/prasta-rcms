<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('registration_logs')) {
            Schema::create('registration_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('email', 255)->index();
                $table->string('phone', 30)->index();
                $table->string('device_fingerprint', 64)->index();
                $table->string('device_name', 150)->nullable();
                $table->string('ip_address', 45)->index();
                $table->text('user_agent')->nullable();
                $table->date('registered_date')->index();
                $table->timestamp('created_at')->nullable()->index();

                $table->index(['device_fingerprint', 'registered_date'], 'reg_logs_device_date_idx');
                $table->index(['device_fingerprint', 'email', 'registered_date'], 'reg_logs_device_email_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_logs');
    }
};
