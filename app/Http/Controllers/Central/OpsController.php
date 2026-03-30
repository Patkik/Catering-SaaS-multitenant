<?php

declare(strict_types=1);

namespace App\Http\Controllers\Central;

use App\Models\Tenant;
use App\Services\Ops\TenantBackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class OpsController
{
    public function __construct(private readonly TenantBackupService $tenantBackupService)
    {
    }

    public function health(): JsonResponse
    {
        $centralDatabaseOk = true;
        $centralDatabaseMessage = 'Central database connection is healthy.';

        try {
            DB::connection('central')->select('SELECT 1');
        } catch (\Throwable $exception) {
            $centralDatabaseOk = false;
            $centralDatabaseMessage = $exception->getMessage();
        }

        $backupWritable = true;
        $backupMessage = 'Backup directory is writable.';

        try {
            $disk = Storage::disk('local');
            $disk->makeDirectory('backups');
            $absoluteBackupPath = storage_path('app/backups');

            if (! is_dir($absoluteBackupPath) || ! is_writable($absoluteBackupPath)) {
                $backupWritable = false;
                $backupMessage = 'Backup directory is not writable.';
            }
        } catch (\Throwable $exception) {
            $backupWritable = false;
            $backupMessage = $exception->getMessage();
        }

        $status = $centralDatabaseOk && $backupWritable ? 'ok' : 'degraded';

        return response()->json([
            'success' => $centralDatabaseOk && $backupWritable,
            'status' => $status,
            'checks' => [
                'central_database' => [
                    'ok' => $centralDatabaseOk,
                    'message' => $centralDatabaseMessage,
                ],
                'backup_directory' => [
                    'ok' => $backupWritable,
                    'path' => storage_path('app/backups'),
                    'message' => $backupMessage,
                ],
            ],
        ]);
    }

    public function audit(): JsonResponse
    {
        $tenantCountsByStatus = Tenant::query()
            ->selectRaw('provisioning_status, COUNT(*) as count')
            ->groupBy('provisioning_status')
            ->pluck('count', 'provisioning_status')
            ->toArray();

        $recentFailedProvisioningCount = Tenant::query()
            ->where('provisioning_status', Tenant::STATUS_FAILED)
            ->where('updated_at', '>=', now()->subDay())
            ->count();

        $connectionErrorCount = $this->countConnectionErrorsFromLogs();

        return response()->json([
            'success' => true,
            'status' => 'ok',
            'metrics' => [
                'tenants_by_provisioning_status' => $tenantCountsByStatus,
                'recent_failed_provisioning_count' => $recentFailedProvisioningCount,
                'connection_error_count' => $connectionErrorCount,
            ],
        ]);
    }

    public function backupCentral(): JsonResponse
    {
        $result = $this->tenantBackupService->backupCentralDatabase();

        return response()->json([
            'success' => in_array($result['status'] ?? null, ['created', 'skipped'], true),
            'status' => $result['status'] ?? 'unknown',
            'result' => $result,
        ]);
    }

    public function backupTenant(Tenant $tenant): JsonResponse
    {
        $result = $this->tenantBackupService->backupTenantDatabase($tenant);

        return response()->json([
            'success' => in_array($result['status'] ?? null, ['created', 'skipped'], true),
            'status' => $result['status'] ?? 'unknown',
            'result' => $result,
        ]);
    }

    private function countConnectionErrorsFromLogs(): int
    {
        try {
            $logPath = storage_path('logs/tenancy.log');

            if (! file_exists($logPath)) {
                return 0;
            }

            $contents = file_get_contents($logPath);

            if ($contents === false) {
                return 0;
            }

            return preg_match_all('/not accessible|Failed to switch tenant database|SQLSTATE/i', $contents);
        } catch (\Throwable $exception) {
            Log::channel('stack')->warning('Unable to parse tenancy logs for connection errors', [
                'error' => $exception->getMessage(),
            ]);

            return 0;
        }
    }
}
