<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get all tenants the user belongs to.
     */
    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_users')
            ->withPivot('role', 'is_active', 'invited_at', 'accepted_at')
            ->withTimestamps();
    }

    /**
     * Get the role for a specific tenant.
     */
    public function roleInTenant(Tenant $tenant): ?string
    {
        $tenantUser = TenantUser::where('user_id', $this->id)
            ->where('tenant_id', $tenant->id)
            ->active()
            ->first();

        return $tenantUser?->role;
    }

    /**
     * Check if user is member of a tenant.
     */
    public function isMemberOf(Tenant $tenant): bool
    {
        return TenantUser::where('user_id', $this->id)
            ->where('tenant_id', $tenant->id)
            ->active()
            ->exists();
    }
}
