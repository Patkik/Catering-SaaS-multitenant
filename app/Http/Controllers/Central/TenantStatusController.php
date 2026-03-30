<?php

declare(strict_types=1);

namespace App\Http\Controllers\Central;

use App\Models\Tenant;
use Illuminate\Http\JsonResponse;

class TenantStatusController
{
    public function __invoke(Tenant $tenant): JsonResponse
    {
        return response()->json([
            'id' => $tenant->id,
            'status' => $tenant->provisioning_status,
            'is_active' => $tenant->isActive(),
            'is_available_for_requests' => $tenant->isAvailableForRequests(),
            'database_name' => $tenant->database_name,
            'provisioned_at' => $tenant->provisioned_at?->toIso8601String(),
            'domains' => $tenant->domains->pluck('domain')->toArray(),
            'created_at' => $tenant->created_at->toIso8601String(),
        ]);
    }
}
