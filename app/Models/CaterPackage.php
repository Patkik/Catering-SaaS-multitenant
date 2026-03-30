<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * CaterPackage Model
 *
 * Represents a catering package/menu offering within a tenant's business.
 * Packages define pricing per head and minimum guest requirements.
 *
 * @property int $id
 * @property string $tenant_id
 * @property string $name
 * @property string|null $description
 * @property float $price_per_head
 * @property int $min_guests
 * @property bool $includes_staffing
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class CaterPackage extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'description',
        'price_per_head',
        'min_guests',
        'includes_staffing',
    ];

    protected $casts = [
        'price_per_head' => 'float',
        'min_guests' => 'integer',
        'includes_staffing' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get all events using this package.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function events(): HasMany
    {
        return $this->hasMany(CaterEvent::class, 'package_id');
    }

    /**
     * Calculate the total cost for a specific guest count.
     *
     * @param int $guestCount
     * @return float
     */
    public function calculateCost(int $guestCount): float
    {
        // Use minimum guests if provided count is less
        $billableGuests = max($guestCount, $this->min_guests);

        return $billableGuests * $this->price_per_head;
    }

    /**
     * Get the number of events using this package.
     *
     * @return int
     */
    public function getEventCount(): int
    {
        return $this->events()->count();
    }

    /**
     * Get total revenue from this package.
     *
     * @return float
     */
    public function getTotalRevenue(): float
    {
        return $this->events()
            ->where('payment_status', 'Fully Paid')
            ->sum('total_amount') ?? 0;
    }
}
