<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'account_status')) {
                $table->string('account_status', 30)->default('approved')->index()->after('is_staff_verified');
            }
            if (! Schema::hasColumn('users', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('account_status');
            }
            if (! Schema::hasColumn('users', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('users', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('verified_by');
            }
            if (! Schema::hasColumn('users', 'failed_login_attempts')) {
                $table->unsignedSmallInteger('failed_login_attempts')->default(0)->after('rejection_reason');
            }
            if (! Schema::hasColumn('users', 'locked_until')) {
                $table->timestamp('locked_until')->nullable()->after('failed_login_attempts');
            }
        });

        // Sinkronisasi status awal dari kolom lama tanpa menghapus data pengguna yang ada.
        if (Schema::hasColumn('users', 'is_staff_verified') && Schema::hasColumn('users', 'account_status')) {
            DB::table('users')
                ->whereIn('role', ['klien', 'klient', 'client'])
                ->where('is_staff_verified', false)
                ->update(['account_status' => 'pending_verification']);

            DB::table('users')
                ->whereIn('role', ['klien', 'klient', 'client'])
                ->where('is_staff_verified', true)
                ->whereNull('account_status')
                ->update(['account_status' => 'approved']);
        }

        // Tambahkan UNIQUE constraint pada kolom phone jika belum ada dan tidak ada duplikat data lama.
        $hasDuplicatePhones = DB::table('users')
            ->select('phone')
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->groupBy('phone')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if (! $hasDuplicatePhones && ! $this->hasUniqueIndexOnPhone()) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('phone', 'users_phone_unique');
            });
        }

        if (! Schema::hasTable('login_attempts')) {
            Schema::create('login_attempts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('identifier', 255)->index();
                $table->string('ip_address', 45)->index();
                $table->text('user_agent')->nullable();
                $table->boolean('successful')->default(false);
                $table->string('failure_reason', 100)->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }

        if (! Schema::hasTable('client_verification_logs')) {
            Schema::create('client_verification_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('client_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 40)->index();
                $table->string('previous_status', 30)->nullable();
                $table->string('new_status', 30);
                $table->text('reason')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_verification_logs');
        Schema::dropIfExists('login_attempts');

        if ($this->hasUniqueIndexOnPhone()) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique('users_phone_unique');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'verified_by')) {
                $table->dropConstrainedForeignId('verified_by');
            }
            foreach (['locked_until', 'failed_login_attempts', 'rejection_reason', 'verified_at', 'account_status'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    private function hasUniqueIndexOnPhone(): bool
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $indexes = DB::select("PRAGMA index_list('users')");
            foreach ($indexes as $index) {
                if (! ($index->unique ?? false)) {
                    continue;
                }
                $info = DB::select("PRAGMA index_info('{$index->name}')");
                if (count($info) === 1 && ($info[0]->name ?? '') === 'phone') {
                    return true;
                }
            }

            return false;
        }

        if ($driver === 'mysql') {
            $indexes = DB::select("SHOW INDEX FROM users WHERE Column_name = 'phone' AND Non_unique = 0");

            return count($indexes) > 0;
        }

        return false;
    }
};
