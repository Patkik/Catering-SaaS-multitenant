<?php

namespace App\Policies;

use App\Models\CaterPackage;
use App\Models\TenantUser;
use App\Models\User;

/**
 * PackagePolicy
 *
 * Authorization policy for Package CRUD operations.
 * Enforces role-based access control:
 * - Admin: Full access (create, read, update, delete)
 * - Manager: Full access (manage packages)
 * - Staff: Read-only access
 * - Cashier: Read-only access (for payment context analysis)
 */
class PackagePolicy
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
     * Determine whether the user can view any package.
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        $tenant = app('tenant');
        if (! $tenant) {
            return false;
        }

        $role = $user->roleInTenant($tenant);

        return in_array($role, [
            TenantUser::ROLE_ADMIN,
            TenantUser::ROLE_MANAGER,
            TenantUser::ROLE_STAFF,
            TenantUser::ROLE_CASHIER,
        ]);
    }

    /**
     * Determine whether the user can view the package.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterPackage $package
     * @return bool
     */
    public function view(User $user, CaterPackage $package): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can create packages.
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function create(User $user): bool
    {
        // Only Admin and Manager can create packages
        return $this->isAdmin($user) || $this->isManager($user);
    }

    /**
     * Determine whether the user can update the package.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterPackage $package
     * @return bool
     */
    public function update(User $user, CaterPackage $package): bool
    {
        // Only Admin and Manager can update packages
        return $this->isAdmin($user) || $this->isManager($user);
    }

    /**
     * Determine whether the user can delete the package.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterPackage $package
     * @return bool
     */
    public function delete(User $user, CaterPackage $package): bool
    {
        // Only Admin can delete packages
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can restore the package.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterPackage $package
     * @return bool
     */
    public function restore(User $user, CaterPackage $package): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can permanently delete the package.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterPackage $package
     * @return bool
     */
    public function forceDelete(User $user, CaterPackage $package): bool
    {
        return $this->isAdmin($user);
    }
}
