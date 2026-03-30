<?php

namespace App\Policies;

use App\Models\User;

use App\Models\CaterEvent;
use App\Models\TenantUser;

/**
 * EventPolicy
 *
 * Authorization policy for Event CRUD operations.
 * Enforces role-based access control:
 * - Admin: Full access (create, read, update, delete)
 * - Manager: Full access (manage events)
 * - Staff: Can create and read events, limited update
 * - Cashier: Can only view and update payment fields
 */
class EventPolicy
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
     * Get the user's role in the current tenant.
     *
     * @param \App\Models\User $user
     * @return string|null
     */
    private function getUserRole(User $user): ?string
    {
        $tenant = app('tenant');
        if (! $tenant) {
            return null;
        }

        return $user->roleInTenant($tenant);
    }

    /**
     * Determine whether the user can view any event.
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        $role = $this->getUserRole($user);

        return in_array($role, [
            TenantUser::ROLE_ADMIN,
            TenantUser::ROLE_MANAGER,
            TenantUser::ROLE_STAFF,
            TenantUser::ROLE_CASHIER,
        ]);
    }

    /**
     * Determine whether the user can view the event.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterEvent $event
     * @return bool
     */
    public function view(User $user, CaterEvent $event): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can create events.
     *
     * @param \App\Models\User $user
     * @return bool
     */
    public function create(User $user): bool
    {
        $role = $this->getUserRole($user);

        // Admin, Manager, and Staff can create events
        return in_array($role, [
            TenantUser::ROLE_ADMIN,
            TenantUser::ROLE_MANAGER,
            TenantUser::ROLE_STAFF,
        ]);
    }

    /**
     * Determine whether the user can update the event.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterEvent $event
     * @return bool
     */
    public function update(User $user, CaterEvent $event): bool
    {
        $role = $this->getUserRole($user);

        // Admin and Manager can fully update events
        if (in_array($role, [TenantUser::ROLE_ADMIN, TenantUser::ROLE_MANAGER])) {
            return true;
        }

        // Staff can update events
        if ($role === TenantUser::ROLE_STAFF) {
            return true;
        }

        // Cashier cannot update events
        return false;
    }

    /**
     * Determine whether the user can update payment fields of the event.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterEvent $event
     * @return bool
     */
    public function updatePayment(User $user, CaterEvent $event): bool
    {
        $role = $this->getUserRole($user);

        // Admin, Manager, and Cashier can update payment information
        return in_array($role, [
            TenantUser::ROLE_ADMIN,
            TenantUser::ROLE_MANAGER,
            TenantUser::ROLE_CASHIER,
        ]);
    }

    /**
     * Determine whether the user can delete the event.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterEvent $event
     * @return bool
     */
    public function delete(User $user, CaterEvent $event): bool
    {
        // Only Admin can delete events
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can restore the event.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterEvent $event
     * @return bool
     */
    public function restore(User $user, CaterEvent $event): bool
    {
        return $this->isAdmin($user);
    }

    /**
     * Determine whether the user can permanently delete the event.
     *
     * @param \App\Models\User $user
     * @param \App\Models\CaterEvent $event
     * @return bool
     */
    public function forceDelete(User $user, CaterEvent $event): bool
    {
        return $this->isAdmin($user);
    }
}
