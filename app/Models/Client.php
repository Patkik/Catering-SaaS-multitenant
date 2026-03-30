<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Client Model
 *
 * Represents a catering client/customer within a tenant's database.
 * Clients are tenant-scoped and automatically filtered by the BelongsToTenant trait.
 *
 * @property int $id
 * @property string $tenant_id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $notes
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Client extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'phone',
        'notes',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get all events for this client.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function events(): HasMany
    {
        return $this->hasMany(CaterEvent::class);
    }

    /**
     * Get the total revenue from all events.
     *
     * @return float
     */
    public function getTotalRevenue(): float
    {
        return $this->events()
            ->where('payment_status', 'Fully Paid')
            ->sum('total_amount') ?? 0;
    }

    /**
     * Get the count of completed events.
     *
     * @return int
     */
    public function getCompletedEventsCount(): int
    {
        return $this->events()
            ->where('status', 'Completed')
            ->count();
    }
}
