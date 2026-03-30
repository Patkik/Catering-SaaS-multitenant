<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * BillingService - Manages tenant subscriptions and entitlements
 *
 * Handles subscription lifecycle, plan updates, and feature entitlement mapping.
 * Integrates with Stripe for payment processing (webhook handling in separate action).
 */
class BillingService
{
    /**
     * Plan and feature entitlements mapping
     */
    private const PLAN_ENTITLEMENTS = [
        'free' => [
            'max_users' => 5,
            'max_events_per_month' => 10,
            'features' => ['core'],
        ],
        'basic' => [
            'max_users' => 8,
            'max_events_per_month' => null, // unlimited
            'features' => ['core', 'branding'],
        ],
        'premium' => [
            'max_users' => null, // unlimited
            'max_events_per_month' => null, // unlimited
            'features' => ['core', 'branding', 'analytics', 'staffing', 'advanced_reporting'],
        ],
    ];

    /**
     * Subscribe a tenant to a plan
     */
    public function subscribe(Tenant $tenant, string $plan, ?array $stripeData = null): Tenant
    {
        if (!isset(self::PLAN_ENTITLEMENTS[$plan])) {
            throw new RuntimeException("Invalid plan: {$plan}");
        }

        try {
            $tenant->update([
                'plan' => $plan,
                'subscription_status' => 'active',
                'stripe_customer_id' => $stripeData['customer_id'] ?? null,
                'stripe_subscription_id' => $stripeData['subscription_id'] ?? null,
                'stripe_customer_created_at' => now(),
            ]);

            Log::channel('billing')->info('Tenant subscribed', [
                'tenant_id' => $tenant->id,
                'plan' => $plan,
            ]);

            return $tenant->fresh();
        } catch (\Exception $e) {
            Log::channel('billing')->error('Subscription failed', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException("Failed to subscribe tenant: {$e->getMessage()}");
        }
    }

    /**
     * Update tenant to new plan
     */
    public function updatePlan(Tenant $tenant, string $newPlan): Tenant
    {
        if (!isset(self::PLAN_ENTITLEMENTS[$newPlan])) {
            throw new RuntimeException("Invalid plan: {$newPlan}");
        }

        try {
            $oldPlan = $tenant->plan;

            $tenant->update(['plan' => $newPlan]);

            Log::channel('billing')->info('Plan updated', [
                'tenant_id' => $tenant->id,
                'from' => $oldPlan,
                'to' => $newPlan,
            ]);

            return $tenant->fresh();
        } catch (\Exception $e) {
            Log::channel('billing')->error('Plan update failed', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException("Failed to update plan: {$e->getMessage()}");
        }
    }

    /**
     * Cancel subscription
     */
    public function cancel(Tenant $tenant): Tenant
    {
        try {
            $tenant->update([
                'subscription_status' => 'canceled',
                'plan' => 'free',
            ]);

            Log::channel('billing')->info('Subscription canceled', [
                'tenant_id' => $tenant->id,
            ]);

            return $tenant->fresh();
        } catch (\Exception $e) {
            Log::channel('billing')->error('Cancellation failed', [
                'tenant_id' => $tenant->id,
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException("Failed to cancel subscription: {$e->getMessage()}");
        }
    }

    /**
     * Get entitlements for a plan
     */
    public function getEntitlements(string $plan): array
    {
        return self::PLAN_ENTITLEMENTS[$plan] ?? self::PLAN_ENTITLEMENTS['free'];
    }

    /**
     * Get entitlements for a tenant
     */
    public function getTenantEntitlements(Tenant $tenant): array
    {
        $plan = $tenant->plan ?? 'free';

        return $this->getEntitlements($plan);
    }

    /**
     * Check if tenant has feature
     */
    public function hasFeature(Tenant $tenant, string $feature): bool
    {
        $entitlements = $this->getTenantEntitlements($tenant);

        return in_array($feature, $entitlements['features'] ?? []);
    }

    /**
     * Check if tenant can add more users
     */
    public function canAddUsers(Tenant $tenant, int $count = 1): bool
    {
        $entitlements = $this->getTenantEntitlements($tenant);
        $maxUsers = $entitlements['max_users'];

        if ($maxUsers === null) {
            return true; // unlimited
        }

        $currentCount = $tenant->users()->count();

        return ($currentCount + $count) <= $maxUsers;
    }

    /**
     * Check if tenant can create more events this month
     */
    public function canCreateEvents(Tenant $tenant, int $count = 1): bool
    {
        $entitlements = $this->getTenantEntitlements($tenant);
        $maxEvents = $entitlements['max_events_per_month'];

        if ($maxEvents === null) {
            return true; // unlimited
        }

        // Count events created this month
        $monthStart = now()->startOfMonth();
        $currentCount = $tenant->caterEvents()
            ->where('created_at', '>=', $monthStart)
            ->count();

        return ($currentCount + $count) <= $maxEvents;
    }
}

