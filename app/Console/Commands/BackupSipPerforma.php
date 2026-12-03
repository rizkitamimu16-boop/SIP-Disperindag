<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

class BackupSipPerforma extends Command
{
    protected $signature = 'sip:backup {--keep=14 : Jumlah backup terjadwal terbaru yang disimpan}';

    protected $description = 'Cadangkan database MySQL dan lampiran privat storage/app/private beserta manifest SHA-256';

    public function handle(): int
    {
        $now = Carbon::now('Asia/Makassar');
        $stamp = $now->format('Ymd_His');
        $baseDir = storage_path('app/private/backups/scheduled/' . $stamp);
        File::ensureDirectoryExists($baseDir, 0755, true);

        $sqlFile = $baseDir . DIRECTORY_SEPARATOR . 'database_' . $stamp . '.sql';
        $zipFile = $baseDir . DIRECTORY_SEPARATOR . 'private_storage_' . $stamp . '.zip';
        $manifestFile = $baseDir . DIRECTORY_SEPARATOR . 'BACKUP_MANIFEST.txt';

        $dbOk = $this->dumpDatabase($sqlFile);
        if (!$dbOk) {
            File::deleteDirectory($baseDir);
            $this->error('Backup database gagal dilakukan.');
            return self::FAILURE;
        }

        $zipOk = $this->archivePrivateStorage($zipFile);
        if (!$zipOk) {
            File::deleteDirectory($baseDir);
            $this->error('Backup direktori storage/app/private gagal dilakukan.');
            return self::FAILURE;
        }

        $manifest = [
            'SIP-PERFORMA AUTOMATED BACKUP MANIFEST',
            'Timestamp (WITA) : ' . $now->toIso8601String(),
            'Database Driver  : ' . config('database.default'),
            'Files:',
            sprintf('  - %s | %d bytes | sha256:%s', basename($sqlFile), filesize($sqlFile), hash_file('sha256', $sqlFile)),
            sprintf('  - %s | %d bytes | sha256:%s', basename($zipFile), filesize($zipFile), hash_file('sha256', $zipFile)),
        ];
        File::put($manifestFile, implode(PHP_EOL, $manifest) . PHP_EOL);

        $keep = max(1, (int) $this->option('keep'));
        $this->pruneOldBackups(storage_path('app/private/backups/scheduled'), $keep);

        $this->info("Backup SIP-PERFORMA selesai di: {$baseDir}");
        return self::SUCCESS;
    }

    private function dumpDatabase(string $targetPath): bool
    {
        $connection = (string) config('database.default', 'mysql');
        if ($connection === 'sqlite') {
            $sqlitePath = (string) config('database.connections.sqlite.database');
            if ($sqlitePath !== '' && $sqlitePath !== ':memory:' && File::exists($sqlitePath)) {
                return File::copy($sqlitePath, $targetPath);
            }
            File::put($targetPath, "-- SQLite :memory: snapshot placeholder\n");
            return true;
        }

        $cfg = config("database.connections.{$connection}");
        $host = (string) ($cfg['host'] ?? '127.0.0.1');
        $port = (string) ($cfg['port'] ?? '3306');
        $database = (string) ($cfg['database'] ?? '');
        $username = (string) ($cfg['username'] ?? 'root');
        $password = (string) ($cfg['password'] ?? '');

        $mysqldump = $this->findMysqldumpBinary();
        if (!$mysqldump || $database === '') {
            return false;
        }

        $cmd = sprintf(
            '%s --host=%s --port=%s --user=%s --single-transaction --routines --triggers %s --result-file=%s',
            escapeshellarg($mysqldump),
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            escapeshellarg($database),
            escapeshellarg($targetPath)
        );

        $env = null;
        if ($password !== '') {
            $osEnv = getenv();
            $env = is_array($osEnv) ? $osEnv : $_ENV;
            $env['MYSQL_PWD'] = $password;
        }

        $descriptors = [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $process = proc_open($cmd, $descriptors, $pipes, base_path(), $env);
        if (!is_resource($process)) {
            return false;
        }

        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0 || !File::exists($targetPath) || filesize($targetPath) === 0) {
            if ($stderr) {
                $this->warn(trim($stderr));
            }
            return false;
        }

        return true;
    }

    private function findMysqldumpBinary(): ?string
    {
        $candidates = ['mysqldump'];
        if (DIRECTORY_SEPARATOR === '\\') {
            foreach (glob('C:\\laragon\\bin\\mysql\\*\\bin\\mysqldump.exe') ?: [] as $found) {
                array_unshift($candidates, $found);
            }
        } else {
            array_unshift($candidates, '/usr/bin/mysqldump', '/usr/local/bin/mysqldump');
        }

        foreach ($candidates as $bin) {
            if ($bin === 'mysqldump' || File::exists($bin)) {
                return $bin;
            }
        }

        return null;
    }

    private function archivePrivateStorage(string $zipPath): bool
    {
        $sourceRoot = storage_path('app/private');
        if (!File::isDirectory($sourceRoot)) {
            File::ensureDirectoryExists($sourceRoot, 0755, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        $realRoot = realpath($sourceRoot) ?: $sourceRoot;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($realRoot, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        $added = 0;
        foreach ($iterator as $item) {
            $itemPath = $item->getRealPath();
            if (!$itemPath) {
                continue;
            }
            $relative = ltrim(str_replace([$realRoot, '\\'], ['', '/'], $itemPath), '/');
            if ($relative === '' || $relative === 'backups' || str_starts_with($relative, 'backups/')) {
                continue;
            }
            if ($item->isDir()) {
                $zip->addEmptyDir($relative);
            } elseif ($item->isFile()) {
                $zip->addFile($itemPath, $relative);
                $added++;
            }
        }

        if ($added === 0) {
            $zip->addFromString('.keep', '');
        }

        return $zip->close();
    }

    private function pruneOldBackups(string $scheduledRoot, int $keep): void
    {
        if (!File::isDirectory($scheduledRoot)) {
            return;
        }

        $dirs = collect(File::directories($scheduledRoot))
            ->sortDesc()
            ->values();

        if ($dirs->count() <= $keep) {
            return;
        }

        foreach ($dirs->slice($keep) as $oldDir) {
            File::deleteDirectory($oldDir);
        }
    }
}
