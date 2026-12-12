<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('role');
            }
            if (! Schema::hasColumn('users', 'permissions')) {
                $table->json('permissions')->nullable()->after('is_active');
            }
            if (! Schema::hasColumn('users', 'two_factor_enabled')) {
                $table->boolean('two_factor_enabled')->default(false)->after('permissions');
            }
            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('two_factor_enabled');
            }
            if (! Schema::hasColumn('users', 'last_login_ip')) {
                $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            }
        });

        if (! Schema::hasTable('login_logs')) {
            Schema::create('login_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('identitas', 150);
                $table->string('status', 30)->index(); // berhasil, gagal, otp_pending, otp_gagal, diblokir
                $table->boolean('is_suspicious')->default(false)->index();
                $table->string('suspicious_reason', 255)->nullable();
                $table->string('ip_address', 45)->nullable()->index();
                $table->string('user_agent', 500)->nullable();
                $table->string('device', 60)->nullable();
                $table->string('browser', 60)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (! Schema::hasTable('security_otps')) {
            Schema::create('security_otps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('code_hash', 64);
                $table->string('purpose', 30)->default('login_2fa');
                $table->timestamp('expires_at')->index();
                $table->timestamp('used_at')->nullable();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name', 120)->default('Sistem');
                $table->string('user_role', 30)->default('sistem')->index();
                $table->string('activity_type', 60)->index();
                $table->text('description');
                $table->string('status', 30)->default('sukses');
                $table->boolean('is_alert')->default(false)->index();
                $table->string('ip_address', 45)->nullable();
                $table->string('device_info', 255)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (! Schema::hasTable('database_backups')) {
            Schema::create('database_backups', function (Blueprint $table) {
                $table->id();
                $table->string('filename', 255);
                $table->string('disk_path', 255);
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->boolean('is_encrypted')->default(true);
                $table->string('checksum_sha256', 64);
                $table->string('status', 30)->default('sukses');
                $table->string('trigger_type', 30)->default('manual'); // manual, terjadwal
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('database_backups');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('security_otps');
        Schema::dropIfExists('login_logs');

        Schema::table('users', function (Blueprint $table) {
            foreach (['last_login_ip', 'last_login_at', 'two_factor_enabled', 'permissions', 'is_active'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
