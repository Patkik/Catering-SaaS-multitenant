<?php

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Trait to automatically append tenant constraints for a Single Database Multi-Tenant App
 */
trait BelongsToTenant
{
    protected static function bootBelongsToTenant()
    {
        // Automatically append tenant_id where clause to all queries
        static::addGlobalScope('tenant', function (Builder $builder) {
            if ($tenant = app('tenant')) {
                $builder->where('tenant_id', $tenant->id);
            }
        });

        // Automatically set the tenant_id when creating new tenant models
        static::creating(function (Model $model) {
            if (! $model->getAttribute('tenant_id') && ! $model->relationLoaded('tenant')) {
                if ($tenant = app('tenant')) {
                    $model->setAttribute('tenant_id', $tenant->id);
                }
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
