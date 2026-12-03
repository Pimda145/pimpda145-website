<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Backup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Backup database + file privat (REQ-OPS-03; U-015 menunggu keputusan
 * hosting/produksi — backup di sini adalah backup lingkungan
 * pengembangan/hosting saat ini, bukan janji RPO/RTO produksi).
 *
 * - Scope `database`: mysqldump (hanya bila driver MySQL).
 * - Scope `files`: arsip ZIP dari storage privat.
 * - Scope `full`: ZIP berisi dump SQL + salinan file privat.
 *
 * Restore TIDAK disediakan lewat UI (destruktif) — prosedur restore
 * CLI didokumentasikan di docs/admin/ADMIN-GUIDE.md dan halaman backup.
 */
class BackupService
{
    public function createBackup(Account $creator, string $scope): Backup
    {
        if (! in_array($scope, Backup::SCOPES, true)) {
            abort(422, 'Scope backup tidak dikenal.');
        }

        $version = 'backup-'.now()->format('Ymd-His');
        $backup = Backup::query()->create([
            'created_by' => $creator->id,
            'scope' => $scope,
            'version' => $version,
            'status' => Backup::STATUS_RUNNING,
        ]);

        try {
            $path = match ($scope) {
                Backup::SCOPE_DATABASE => $this->dumpDatabase($version),
                Backup::SCOPE_FILES => $this->archiveFiles($version),
                default => $this->archiveFull($version),
            };

            $size = Storage::disk('local')->size($path);

            $backup->update([
                'storage_path' => $path,
                'size_bytes' => $size,
                'status' => Backup::STATUS_COMPLETED,
            ]);
        } catch (\Throwable $e) {
            $backup->update([
                'status' => Backup::STATUS_FAILED,
                'failure_reason' => mb_substr($e->getMessage(), 0, 500),
            ]);
        }

        return $backup->refresh();
    }

    /** Tandai backup terverifikasi bila file masih ada dan ukurannya cocok. */
    public function verify(Backup $backup): Backup
    {
        if ($backup->storage_path === null
            || ! Storage::disk('local')->exists($backup->storage_path)
        ) {
            $backup->update([
                'status' => Backup::STATUS_FAILED,
                'failure_reason' => 'File backup tidak ditemukan di storage privat.',
            ]);

            return $backup->refresh();
        }

        $size = Storage::disk('local')->size($backup->storage_path);

        if ($backup->size_bytes !== null && $backup->size_bytes !== $size) {
            $backup->update([
                'status' => Backup::STATUS_FAILED,
                'failure_reason' => 'Ukuran file backup tidak cocok dengan catatan.',
            ]);

            return $backup->refresh();
        }

        $backup->update([
            'size_bytes' => $size,
            'status' => Backup::STATUS_VERIFIED,
            'verified_at' => now(),
        ]);

        return $backup->refresh();
    }

    /** Dump database MySQL ke storage privat. Gagal bila driver bukan MySQL. */
    private function dumpDatabase(string $version): string
    {
        if (DB::getDriverName() !== 'mysql') {
            throw new \RuntimeException('Backup database hanya didukung untuk driver MySQL (driver saat ini: '.DB::getDriverName().').');
        }

        $config = config('database.connections.mysql');
        $filename = 'backups/'.$version.'.sql';
        $fullPath = Storage::disk('local')->path($filename);
        @mkdir(dirname($fullPath), 0755, true);

        $result = Process::env(['MYSQL_PWD' => $config['password']])
            ->run([
                'mysqldump',
                '--host='.$config['host'],
                '--port='.(string) ($config['port'] ?? 3306),
                '--user='.$config['username'],
                '--single-transaction',
                '--routines',
                $config['database'],
            ]);

        if (! $result->successful()) {
            throw new \RuntimeException('mysqldump gagal: '.mb_substr(trim($result->errorOutput()), 0, 300));
        }

        Storage::disk('local')->put($filename, $result->output());

        return $filename;
    }

    /** Arsip ZIP dari seluruh storage privat. */
    private function archiveFiles(string $version): string
    {
        $filename = 'backups/'.$version.'-files.zip';
        $fullPath = Storage::disk('local')->path($filename);
        @mkdir(dirname($fullPath), 0755, true);

        $zip = new ZipArchive;
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak dapat membuat arsip ZIP backup.');
        }

        // Disk `local` berakar di storage/app/private — arsipkan seluruh
        // isinya kecuali folder `backups` itu sendiri (agar arsip tidak
        // memasukkan dirinya sendiri).
        $this->addDirectoryToZip($zip, Storage::disk('local')->path(''), '', ['backups']);
        $zip->close();

        return $filename;
    }

    /** Backup penuh: dump SQL + file privat dalam satu ZIP. */
    private function archiveFull(string $version): string
    {
        $sqlPath = $this->dumpDatabase($version);
        $filename = 'backups/'.$version.'-full.zip';
        $fullPath = Storage::disk('local')->path($filename);
        @mkdir(dirname($fullPath), 0755, true);

        $zip = new ZipArchive;
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak dapat membuat arsip ZIP backup.');
        }

        $zip->addFile(Storage::disk('local')->path($sqlPath), 'database.sql');
        $this->addDirectoryToZip($zip, Storage::disk('local')->path(''), '', ['backups']);
        $zip->close();

        Storage::disk('local')->delete($sqlPath);

        return $filename;
    }

    /** @param  array<int, string>  $skipTopLevel */
    private function addDirectoryToZip(ZipArchive $zip, string $dir, string $zipPrefix, array $skipTopLevel = []): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $base = rtrim($dir, '/');
        $directory = new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS);
        $filter = new \RecursiveCallbackFilterIterator($directory, function (\SplFileInfo $file) use ($base, $skipTopLevel): bool {
            $relative = ltrim(str_replace($base, '', $file->getPathname()), '/');
            $top = explode('/', $relative)[0];

            return ! in_array($top, $skipTopLevel, true);
        });
        $iterator = new \RecursiveIteratorIterator($filter, \RecursiveIteratorIterator::SELF_FIRST);

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $relative = ltrim(str_replace($base, '', $file->getPathname()), '/');

            if ($zipPrefix !== '') {
                $relative = $zipPrefix.'/'.$relative;
            }

            if ($file->isDir()) {
                $zip->addEmptyDir($relative);
            } else {
                $zip->addFile($file->getPathname(), $relative);
            }
        }
    }
}
