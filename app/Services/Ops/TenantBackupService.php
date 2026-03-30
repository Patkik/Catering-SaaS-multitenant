<?php

declare(strict_types=1);

namespace App\Services\Ops;

use App\Models\Tenant;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TenantBackupService
{
    private const BACKUP_ROOT = 'backups';

    public function backupTenantDatabase(Tenant $tenant): array
    {
        $tenantConnection = config('database.connections.tenant', []);
        $database = (string) ($tenant->database_name ?: ($tenantConnection['database'] ?? ''));

        $result = $this->backupMysqlDatabase(
            scope: 'tenants/'.$tenant->id,
            connectionConfig: array_merge($tenantConnection, ['database' => $database]),
            context: [
                'scope' => 'tenant',
                'tenant_id' => $tenant->id,
                'database' => $database,
            ]
        );

        Log::channel('stack')->info('Tenant backup finished', [
            'tenant_id' => $tenant->id,
            'status' => $result['status'],
            'metadata_path' => $result['metadata_path'] ?? null,
        ]);

        return $result;
    }

    public function backupCentralDatabase(): array
    {
        $result = $this->backupMysqlDatabase(
            scope: 'central',
            connectionConfig: config('database.connections.central', []),
            context: [
                'scope' => 'central',
            ]
        );

        Log::channel('stack')->info('Central backup finished', [
            'status' => $result['status'],
            'metadata_path' => $result['metadata_path'] ?? null,
        ]);

        return $result;
    }

    public function listBackups(string $scope): array
    {
        $disk = $this->backupDisk();
        $directory = $this->resolveScopeDirectory($scope);

        if (! $disk->directoryExists($directory)) {
            return [];
        }

        $metadataFiles = array_values(array_filter(
            $disk->files($directory),
            static fn (string $file): bool => str_ends_with($file, '.json')
        ));

        rsort($metadataFiles);

        return array_values(array_filter(array_map(function (string $file) use ($disk): ?array {
            $decoded = json_decode($disk->get($file), true);

            return is_array($decoded) ? $decoded : null;
        }, $metadataFiles)));
    }

    private function backupMysqlDatabase(string $scope, array $connectionConfig, array $context): array
    {
        $driver = (string) ($connectionConfig['driver'] ?? '');

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return $this->writeMetadata($scope, [
                'status' => 'skipped',
                'reason' => sprintf('Driver "%s" is not supported for mysqldump.', $driver ?: 'unknown'),
                'driver' => $driver,
                'context' => $context,
            ]);
        }

        if (! $this->isMysqldumpAvailable()) {
            return $this->writeMetadata($scope, [
                'status' => 'skipped',
                'reason' => 'mysqldump command is not available on this host.',
                'driver' => $driver,
                'context' => $context,
            ]);
        }

        $database = (string) ($connectionConfig['database'] ?? '');
        $host = (string) ($connectionConfig['host'] ?? '127.0.0.1');
        $port = (string) ($connectionConfig['port'] ?? '3306');
        $username = (string) ($connectionConfig['username'] ?? 'root');
        $password = (string) ($connectionConfig['password'] ?? '');

        if ($database === '') {
            return $this->writeMetadata($scope, [
                'status' => 'skipped',
                'reason' => 'Database name is missing for backup.',
                'driver' => $driver,
                'context' => $context,
            ]);
        }

        $timestamp = Carbon::now()->format('Ymd_His');
        $basePath = self::BACKUP_ROOT.'/'.$scope.'/'.$timestamp;
        $dumpPath = $basePath.'.sql';

        $command = [
            'mysqldump',
            '--host='.$host,
            '--port='.$port,
            '--user='.$username,
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            $database,
        ];

        if ($password !== '') {
            $command[] = '--password='.$password;
        }

        $processResult = Process::timeout(300)->run($command);

        if (! $processResult->successful()) {
            Log::channel('stack')->error('Backup command failed', [
                'scope' => $scope,
                'database' => $database,
                'error' => $processResult->errorOutput(),
                'exit_code' => $processResult->exitCode(),
            ]);

            return $this->writeMetadata($scope, [
                'status' => 'failed',
                'reason' => trim($processResult->errorOutput()) ?: 'mysqldump command failed.',
                'driver' => $driver,
                'database' => $database,
                'context' => $context,
            ]);
        }

        $disk = $this->backupDisk();
        $disk->put($dumpPath, $processResult->output());

        return $this->writeMetadata($scope, [
            'status' => 'created',
            'driver' => $driver,
            'database' => $database,
            'dump_path' => $dumpPath,
            'context' => $context,
        ]);
    }

    private function writeMetadata(string $scope, array $metadata): array
    {
        $disk = $this->backupDisk();
        $directory = self::BACKUP_ROOT.'/'.$scope;

        $disk->makeDirectory($directory);

        $metadataPayload = array_merge($metadata, [
            'id' => (string) Str::uuid(),
            'scope' => $scope,
            'created_at' => Carbon::now()->toIso8601String(),
        ]);

        $metadataFile = $directory.'/'.Carbon::now()->format('Ymd_His_u').'.json';
        $disk->put($metadataFile, json_encode($metadataPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $metadataPayload['metadata_path'] = $metadataFile;

        return $metadataPayload;
    }

    private function backupDisk(): Filesystem
    {
        return Storage::disk('local');
    }

    private function resolveScopeDirectory(string $scope): string
    {
        if ($scope === 'central') {
            return self::BACKUP_ROOT.'/central';
        }

        if (str_starts_with($scope, 'tenants/')) {
            return self::BACKUP_ROOT.'/'.$scope;
        }

        return self::BACKUP_ROOT.'/tenants/'.$scope;
    }

    private function isMysqldumpAvailable(): bool
    {
        $availabilityCommand = DIRECTORY_SEPARATOR === '\\'
            ? ['where.exe', 'mysqldump']
            : ['which', 'mysqldump'];

        return Process::timeout(10)->run($availabilityCommand)->successful();
    }
}
