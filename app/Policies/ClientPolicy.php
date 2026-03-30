<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\TenantUser;
use App\Models\User;

/**
 * ClientPolicy
 *
 * Authorization policy for Client CRUD operations.
 * Enforces role-based access control:
 * - Admin: Full access (create, read, update, delete)
 * - Manager: Full access (manage clients)
 * - Staff: Read-only access
 * - Cashier: No access (cashier only handles payments)
 *
 * @uses \App\Models\TenantUser for role information
 */
class ClientPolicy
{
    /**
     * Determine if the user is a tenant admin.
     *
     * @param \App\Models\User $user
     * @return bool
     */
    private function isAdmin(User $user): bool
    {
        $tenant = app('tenant');
        if (! $tenant) {
            return false;
        }

        return $user->roleInTenant($tenant) === TenantUser::ROLE_ADMIN;
    }

    /**
     * Determine if the user is a tenant manager.
     *
     * @param \App\Models\User $user
     * @return bool
     */
    private function isManager(User $user): bool
    {
        $tenant = app('tenant');
        if (! $tenant) {
            return false;
        }

        return $user->roleInTenant($tenant) === TenantUser::ROLE_MANAGER;
    }

    /**
     * Determine whether the user can view any client.
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        // Admin, Manager, and Staff can view clients
        $tenant = app('tenant');
        if (! $tenant) {
            return false;
        }

        $role = $user->roleInTenant($tenant);

        return in_array($role, [
            TenantUser::ROLE_ADMIN,
            TenantUser::ROLE_MANAGER,
            TenantUser::ROLE_STAFF,
        ]);
    }

    /**
     * Determine whether the user can view the client.
     *
     * @param \App\Models\User $user
     * @param \App\Models\Client $client
     * @return bool
     */
    public function view(User $user, Client $client): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can create clients.
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function create(User $user): bool
    {
        // Only Admin and Manager can create clients
        return $this->isAdmin($user) || $this->isManager($user);
    }

    /**
     * Determine whether the user can update the client.
     *
     * @param \App\Models\User $user
     * @param \App\Models\Client $client
     * @return bool
     */
    public function update(User $user, Client $client): bool
    {
        // Only Admin and Manager can update clients
        return $this->isAdmin($user) || $this->isManager($user);
    }

    /**
     * Determine whether the user can delete the client.
     *
     * @param \App\Models\User $user
     * @param \App\Models\Client $client
     * @return bool
     */
    public function delete(User $user, Client $client): bool
    {
        // Only Admin can delete clients
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can restore the client.
     *
     * @param \App\Models\User $user
     * @param \App\Models\Client $client
     * @return bool
     */
    public function restore(User $user, Client $client): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can permanently delete the client.
     *
     * @param \App\Models\User $user
     * @param \App\Models\Client $client
     * @return bool
     */
    public function forceDelete(User $user, Client $client): bool
    {
        return $this->isAdmin($user);
    }
}
