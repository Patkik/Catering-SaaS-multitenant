<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    /** @use HasFactory<TenantFactory> */
    use HasDatabase, HasDomains, HasFactory;

    protected $fillable = [
        'id',
        'company_name',
        'logo_url',
        'theme_color',
        'is_active',
        'max_users',
        'database_name',
        'provisioning_status',
        'provisioned_at',
        'provisioning_error',
        'plan',
        'stripe_customer_id',
        'stripe_subscription_id',
        'stripe_customer_created_at',
        'subscription_status',
    ];

    // Provisioning status constants
    public const STATUS_PENDING = 'pending';

    public const STATUS_PROVISIONING = 'provisioning';

    public const STATUS_READY = 'ready';

    public const STATUS_FAILED = 'failed';

    // Plan constants
    public const PLAN_FREE = 'free';

    public const PLAN_BASIC = 'basic';

    public const PLAN_PREMIUM = 'premium';

    protected $casts = [
        'is_active' => 'boolean',
        'provisioned_at' => 'datetime',
        'stripe_customer_created_at' => 'datetime',
    ];

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'plan', // 'free', 'basic', 'premium'
            'company_name',
            'logo_url',
            'theme_color',
            'is_active',
            // Pricing limits
            'max_users',
            // Provisioning state tracking
            'database_name',
            'provisioning_status',
            'provisioned_at',
            'provisioning_error',
            // Billing
            'stripe_customer_id',
            'stripe_subscription_id',
            'stripe_customer_created_at',
            'subscription_status', // active, canceled
        ];
    }

    /**
     * Get users associated with this tenant.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get tenant users (pivot) for this tenant.
     */
    public function tenantUsers(): HasMany
    {
        return $this->hasMany(TenantUser::class);
    }

    public function markProvisioning(): self
    {
        $this->update([
            'provisioning_status' => self::STATUS_PROVISIONING,
            'provisioning_error' => null,
        ]);

        return $this->fresh();
    }

    public function markReady(): self
    {
        $this->update([
            'provisioning_status' => self::STATUS_READY,
            'provisioned_at' => now(),
            'provisioning_error' => null,
        ]);

        return $this->fresh();
    }

    public function markFailed(string $message): self
    {
        $this->update([
            'provisioning_status' => self::STATUS_FAILED,
            'provisioning_error' => $message,
        ]);

        return $this->fresh();
    }

    public function activate(): self
    {
        $this->update([
            'is_active' => true,
        ]);

        return $this->fresh();
    }

    public function deactivate(): self
    {
        $this->update([
            'is_active' => false,
        ]);

        return $this->fresh();
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function isAvailableForRequests(): bool
    {
        return $this->isActive() && $this->provisioning_status === self::STATUS_READY;
    }

    /**
     * Check if tenant is on premium plan.
     */
    public function isPremium(): bool
    {
        return $this->plan === self::PLAN_PREMIUM;
    }

    /**
     * Check if tenant is on basic plan.
     */
    public function isBasic(): bool
    {
        return $this->plan === self::PLAN_BASIC;
    }

    /**
     * Check if tenant is on free plan.
     */
    public function isFree(): bool
    {
        return $this->plan === self::PLAN_FREE;
    }

    /**
     * Check if tenant has an active subscription.
     */
    public function hasActiveSubscription(): bool
    {
        return $this->subscription_status === 'active' && $this->stripe_subscription_id !== null;
    }

    /**
     * Get feature entitlements based on plan.
     */
    public function getEntitlements(): array
    {
        return match ($this->plan) {
            self::PLAN_FREE => [
                'max_users' => 5,
                'max_events_per_month' => 10,
                'can_use_branding' => false,
                'can_use_analytics' => false,
                'can_export_reports' => false,
            ],
            self::PLAN_BASIC => [
                'max_users' => 8,
                'max_events_per_month' => null, // unlimited
                'can_use_branding' => true,
                'can_use_analytics' => false,
                'can_export_reports' => false,
            ],
            self::PLAN_PREMIUM => [
                'max_users' => null, // unlimited
                'max_events_per_month' => null, // unlimited
                'can_use_branding' => true,
                'can_use_analytics' => true,
                'can_export_reports' => true,
            ],
            default => [],
        };
    }

    /**
     * Check if tenant has a specific feature.
     */
    public function hasFeature(string $feature): bool
    {
        $entitlements = $this->getEntitlements();

        return $entitlements[$feature] ?? false;
    }

    /**
     * Check if tenant can add more users.
     */
    public function canAddUsers(): bool
    {
        $entitlements = $this->getEntitlements();
        $maxUsers = $entitlements['max_users'];

        if ($maxUsers === null) {
            return true; // unlimited
        }

        $currentUserCount = $this->tenantUsers()->active()->count();

        return $currentUserCount < $maxUsers;
    }
}
