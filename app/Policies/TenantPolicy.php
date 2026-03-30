<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

/**
 * Authorization Policy for Tenant Operations
 *
 * Defines role-based access control for tenant resources.
 * Role hierarchy:
 * - Admin: Full access to all tenant operations
 * - Manager: Event/package/staff management
 * - Staff: Day-to-day operations only
 * - Cashier: Payment workflows only
 */
class TenantPolicy
{
    /**
     * Perform before checks - admins bypass all checks.
     */
    public function before(?User $user, string $ability): ?bool
    {
        if ($user && $this->isAdmin($user)) {
            return true;
        }

        return null;
    }

    /**
     * Determine if user can view tenant dashboard.
     */
    public function viewDashboard(?User $user): bool
    {
        return $user !== null && $this->isMember($user);
    }

    /**
     * Determine if user can create events.
     */
    public function createEvents(?User $user): bool
    {
        if (!$user || !$this->isMember($user)) {
            return false;
        }

        $role = $this->getUserRole($user);

        return in_array($role, ['admin', 'manager', 'staff']);
    }

    /**
     * Determine if user can edit events.
     */
    public function updateEvents(?User $user): bool
    {
        return $this->createEvents($user);
    }

    /**
     * Determine if user can delete events.
     */
    public function deleteEvents(?User $user): bool
    {
        if (!$user || !$this->isMember($user)) {
            return false;
        }

        $role = $this->getUserRole($user);

        return in_array($role, ['admin', 'manager']);
    }

    /**
     * Determine if user can manage packages.
     */
    public function managePackages(?User $user): bool
    {
        if (!$user || !$this->isMember($user)) {
            return false;
        }

        $role = $this->getUserRole($user);

        return in_array($role, ['admin', 'manager']);
    }

    /**
     * Determine if user can manage staff.
     */
    public function manageStaff(?User $user): bool
    {
        if (!$user || !$this->isMember($user)) {
            return false;
        }

        $role = $this->getUserRole($user);

        return in_array($role, ['admin', 'manager']);
    }

    /**
     * Determine if user can process payments.
     */
    public function processPayments(?User $user): bool
    {
        if (!$user || !$this->isMember($user)) {
            return false;
        }

        $role = $this->getUserRole($user);

        return in_array($role, ['admin', 'cashier', 'manager']);
    }

    /**
     * Determine if user can access billing and subscription settings.
     */
    public function manageBilling(?User $user): bool
    {
        if (!$user || !$this->isMember($user)) {
            return false;
        }

        return $this->isAdmin($user);
    }

    /**
     * Determine if user can access team management (add/remove users).
     */
    public function manageTeam(?User $user): bool
    {
        if (!$user || !$this->isMember($user)) {
            return false;
        }

        return $this->isAdmin($user);
    }

    /**
     * Determine if user can view analytics.
     */
    public function viewAnalytics(?User $user): bool
    {
        if (!$user || !$this->isMember($user)) {
            return false;
        }

        $role = $this->getUserRole($user);

        // Only admin and manager can view analytics
        return in_array($role, ['admin', 'manager']);
    }

    /**
     * Check if user is admin of current tenant.
     */
    private function isAdmin(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $tenant = tenant();

        if (!$tenant) {
            return false;
        }

        $membership = $user->tenants()
            ->where('tenant_id', $tenant->id)
            ->where('role', 'admin')
            ->exists();

        return $membership;
    }

    /**
     * Check if user is a member of current tenant.
     */
    private function isMember(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $tenant = tenant();

        if (!$tenant) {
            return false;
        }

        return $user->tenants()
            ->where('tenant_id', $tenant->id)
            ->exists();
    }

    /**
     * Get user's role in current tenant.
     */
    private function getUserRole(?User $user): ?string
    {
        if (!$user) {
            return null;
        }

        $tenant = tenant();

        if (!$tenant) {
            return null;
        }

        return $user->tenants()
            ->where('tenant_id', $tenant->id)
            ->value('role');
    }
}
