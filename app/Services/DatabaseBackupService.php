<?php

namespace App\Services;

use App\Models\DatabaseBackup;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class DatabaseBackupService
{
    /** Tabel sementara/sistem & audit trail permanen yang tidak di-overwrite saat restore. */
    private const SKIP_TABLES = [
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'migrations',
        'database_backups',
        'audit_logs',
    ];

    public static function storageDirectory(): string
    {
        $dir = storage_path('app/private/backups');
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0750, true);
        }

        return $dir;
    }

    /** Daftar seluruh nama tabel di database aktif (kompatibel MySQL & SQLite). @return array<int, string> */
    private static function listTables(): array
    {
        $driver = DB::getDriverName();
        $pdo = DB::connection()->getPdo();

        if ($driver === 'sqlite') {
            $rows = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
                ->fetchAll(\PDO::FETCH_COLUMN);

            return array_values(array_map('strval', $rows));
        }

        $rows = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

        return array_values(array_map('strval', $rows));
    }

    /** Buat backup database terenkripsi AES-256 (disimpan privat di storage/app/private/backups). */
    public static function createBackup(?User $actor = null, string $triggerType = 'manual', ?string $notes = null): DatabaseBackup
    {
        $tables = self::listTables();
        $data = [];
        $totalRows = 0;

        foreach ($tables as $table) {
            if (in_array($table, self::SKIP_TABLES, true)) {
                continue;
            }
            $rows = DB::table($table)->get()->map(fn ($r) => (array) $r)->all();
            $data[$table] = $rows;
            $totalRows += count($rows);
        }

        $payload = [
            'app' => config('app.name', 'Kenji Arena'),
            'driver' => DB::getDriverName(),
            'created_at' => now()->toIso8601String(),
            'table_count' => count($data),
            'row_count' => $totalRows,
            'tables' => $data,
        ];

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $checksum = hash('sha256', $json);
        $encrypted = Crypt::encryptString($json);

        $filename = 'kenji_backup_'.now()->format('Ymd_His').'_'.substr($checksum, 0, 8).'.bak.enc';
        $dir = self::storageDirectory();
        $fullPath = $dir.DIRECTORY_SEPARATOR.$filename;

        File::put($fullPath, $encrypted);

        $backup = DatabaseBackup::create([
            'filename' => $filename,
            'disk_path' => 'private/backups/'.$filename,
            'size_bytes' => strlen($encrypted),
            'is_encrypted' => true,
            'checksum_sha256' => $checksum,
            'status' => 'sukses',
            'trigger_type' => $triggerType,
            'created_by' => $actor?->id,
            'notes' => $notes ?: count($data)." tabel, {$totalRows} baris data",
            'created_at' => now(),
        ]);

        SecurityAuditService::logAudit(
            'database_backup',
            "Backup database terenkripsi ({$triggerType}) berhasil dibuat: {$filename} (".count($data)." tabel, {$totalRows} baris)",
            $actor,
            null,
            'sukses'
        );

        return $backup;
    }

    /** Uji integritas & dekripsi file backup tanpa mengubah data live. @return array{ok: bool, message: string, tables: int, rows: int, payload?: array<string, mixed>} */
    public static function verifyBackup(DatabaseBackup $backup): array
    {
        $fullPath = storage_path('app/'.ltrim($backup->disk_path, '/'));
        if (! is_file($fullPath)) {
            return ['ok' => false, 'message' => 'File backup tidak ditemukan di penyimpanan privat.', 'tables' => 0, 'rows' => 0];
        }

        try {
            $encrypted = File::get($fullPath);
            $json = Crypt::decryptString($encrypted);
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Gagal mendekripsi file backup (kunci/integritas tidak cocok).', 'tables' => 0, 'rows' => 0];
        }

        $actualChecksum = hash('sha256', $json);
        if (! hash_equals($backup->checksum_sha256, $actualChecksum)) {
            return ['ok' => false, 'message' => 'Checksum SHA-256 tidak cocok! File backup terindikasi rusak atau dimodifikasi.', 'tables' => 0, 'rows' => 0];
        }

        $payload = json_decode($json, true);
        if (! is_array($payload) || ! isset($payload['tables']) || ! is_array($payload['tables'])) {
            return ['ok' => false, 'message' => 'Struktur isi backup tidak valid.', 'tables' => 0, 'rows' => 0];
        }

        $tableCount = count($payload['tables']);
        $rowCount = array_sum(array_map('count', $payload['tables']));

        return [
            'ok' => true,
            'message' => "Integritas backup terverifikasi (AES-256 + SHA-256 valid: {$tableCount} tabel, {$rowCount} baris).",
            'tables' => $tableCount,
            'rows' => $rowCount,
            'payload' => $payload,
        ];
    }

    /** Pulihkan database dari file backup terenkripsi yang sudah terverifikasi. @return array{ok: bool, message: string, tables: int, rows: int} */
    public static function restoreBackup(DatabaseBackup $backup, ?User $actor = null): array
    {
        $check = self::verifyBackup($backup);
        if (! $check['ok'] || empty($check['payload'])) {
            return ['ok' => false, 'message' => $check['message'], 'tables' => 0, 'rows' => 0];
        }

        $tablesData = $check['payload']['tables'];
        $driver = DB::getDriverName();
        $restoredTables = 0;
        $restoredRows = 0;

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        }

        try {
            foreach ($tablesData as $table => $rows) {
                if (in_array($table, self::SKIP_TABLES, true) || ! Schema::hasTable($table)) {
                    continue;
                }

                DB::table($table)->delete();
                foreach (array_chunk($rows, 100) as $chunk) {
                    if (count($chunk) > 0) {
                        DB::table($table)->insert($chunk);
                        $restoredRows += count($chunk);
                    }
                }
                $restoredTables++;
            }
        } finally {
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            } else {
                DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            }
        }

        SecurityAuditService::logAudit(
            'database_restore',
            "Database dipulihkan dari backup {$backup->filename} ({$restoredTables} tabel, {$restoredRows} baris)",
            $actor,
            null,
            'sukses',
            true
        );

        return [
            'ok' => true,
            'message' => "Database berhasil dipulihkan dari {$backup->filename} ({$restoredTables} tabel, {$restoredRows} baris).",
            'tables' => $restoredTables,
            'rows' => $restoredRows,
        ];
    }

    public static function deleteBackup(DatabaseBackup $backup, ?User $actor = null): void
    {
        $fullPath = storage_path('app/'.ltrim($backup->disk_path, '/'));
        if (is_file($fullPath)) {
            File::delete($fullPath);
        }

        $name = $backup->filename;
        $backup->delete();

        SecurityAuditService::logAudit(
            'database_backup_hapus',
            "Menghapus file backup database: {$name}",
            $actor,
            null,
            'sukses',
            true
        );
    }
}
