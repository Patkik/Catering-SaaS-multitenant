<?php

namespace App\Models;

use App\Models\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * CaterEvent Model
 *
 * Represents a booking/event within a tenant's catering business.
 * Tracks event status, payment information, and client details.
 *
 * Status: Pending, Confirmed, Completed, Cancelled
 * Payment Status: Unpaid, Partial, Fully Paid
 *
 * @property int $id
 * @property string $tenant_id
 * @property int $client_id
 * @property int|null $package_id
 * @property string $title
 * @property \Carbon\Carbon $event_date
 * @property string $location
 * @property int $guest_count
 * @property string $status
 * @property float $total_amount
 * @property float $downpayment_amount
 * @property string $payment_status
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class CaterEvent extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'client_id',
        'package_id',
        'title',
        'event_date',
        'location',
        'guest_count',
        'status',
        'total_amount',
        'downpayment_amount',
        'payment_status',
    ];

    protected $casts = [
        'event_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'total_amount' => 'float',
        'downpayment_amount' => 'float',
        'guest_count' => 'integer',
    ];

    // Status constants
    public const STATUS_PENDING = 'Pending';
    public const STATUS_CONFIRMED = 'Confirmed';
    public const STATUS_COMPLETED = 'Completed';
    public const STATUS_CANCELLED = 'Cancelled';

    // Payment status constants
    public const PAYMENT_UNPAID = 'Unpaid';
    public const PAYMENT_PARTIAL = 'Partial';
    public const PAYMENT_FULLY_PAID = 'Fully Paid';

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function package()
    {
        return $this->belongsTo(CaterPackage::class);
    }

    /**
     * Calculate the remaining balance to be paid.
     *
     * @return float
     */
    public function getRemainingBalance(): float
    {
        return ($this->total_amount - $this->downpayment_amount);
    }

    /**
     * Check if payment is overdue.
     *
     * @return bool
     */
    public function isPaymentOverdue(): bool
    {
        return $this->event_date->isPast()
            && $this->payment_status !== self::PAYMENT_FULLY_PAID;
    }

    /**
     * Scope upcoming events.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('event_date', '>=', now())
            ->orderBy('event_date', 'asc');
    }

    /**
     * Scope completed events.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope unpaid events.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('payment_status', '!=', self::PAYMENT_FULLY_PAID);
    }
}
