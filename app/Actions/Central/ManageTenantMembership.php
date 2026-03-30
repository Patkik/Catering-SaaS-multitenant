<?php

declare(strict_types=1);

namespace App\Actions\Central;

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * ManageTenantMembership Action
 *
 * Handles adding, removing, and updating user memberships in tenants.
 * All operations are audited and transaction-safe.
 */
class ManageTenantMembership
{
    /**
     * Add a user to a tenant with specified role
     */
    public function add(Tenant $tenant, User $user, string $role): TenantUser
    {
        return DB::transaction(function () use ($tenant, $user, $role) {
            // Check if already a member
            $existing = TenantUser::where('user_id', $user->id)
                ->where('tenant_id', $tenant->id)
                ->first();

            if ($existing) {
                Log::channel('audit')->info('User already member', [
                    'user_id' => $user->id,
                    'tenant_id' => $tenant->id,
                ]);

                return $existing;
            }

            $membership = TenantUser::create([
                'user_id' => $user->id,
                'tenant_id' => $tenant->id,
                'role' => $role,
                'is_active' => false,
                'invited_at' => now(),
            ]);

            Log::channel('audit')->info('User invited to tenant', [
                'user_id' => $user->id,
                'tenant_id' => $tenant->id,
                'role' => $role,
            ]);

            return $membership;
        });
    }

    /**
     * Remove a user from a tenant
     */
    public function remove(Tenant $tenant, User $user): bool
    {
        return DB::transaction(function () use ($tenant, $user) {
            $deleted = TenantUser::where('user_id', $user->id)
                ->where('tenant_id', $tenant->id)
                ->delete();

            if ($deleted) {
                Log::channel('audit')->info('User removed from tenant', [
                    'user_id' => $user->id,
                    'tenant_id' => $tenant->id,
                ]);
            }

            return (bool) $deleted;
        });
    }

    /**
     * Update user's role in tenant
     */
    public function updateRole(Tenant $tenant, User $user, string $newRole): TenantUser
    {
        $membership = TenantUser::where('user_id', $user->id)
            ->where('tenant_id', $tenant->id)
            ->firstOrFail();

        $oldRole = $membership->role;

        $membership->update(['role' => $newRole]);

        Log::channel('audit')->info('User role updated', [
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'from_role' => $oldRole,
            'to_role' => $newRole,
        ]);

        return $membership;
    }

    /**
     * Accept an invitation
     */
    public function acceptInvitation(TenantUser $membership): TenantUser
    {
        $membership->update([
            'accepted_at' => now(),
            'is_active' => true,
        ]);

        Log::channel('audit')->info('Invitation accepted', [
            'user_id' => $membership->user_id,
            'tenant_id' => $membership->tenant_id,
        ]);

        return $membership;
    }

    /**
     * Decline an invitation
     */
    public function declineInvitation(TenantUser $membership): bool
    {
        return (bool) $membership->delete();
    }

    /**
     * Check if user can manage members (must be admin)
     */
    public function canManage(User $user, Tenant $tenant): bool
    {
        $membership = TenantUser::where('user_id', $user->id)
            ->where('tenant_id', $tenant->id)
            ->where('role', 'admin')
            ->exists();

        return $membership;
    }
}
