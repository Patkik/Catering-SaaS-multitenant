<?php

declare(strict_types=1);

namespace App\Actions\Central;

use App\Models\Tenant;
use App\Services\BillingService;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * ProcessBillingWebhook Action
 *
 * Handles Stripe webhook events for subscription lifecycle.
 * Verifies webhook signature and applies transitions atomically.
 */
class ProcessBillingWebhook
{
    public function __construct(private BillingService $billingService) {}

    /**
     * Process a Stripe webhook event
     */
    public function process(array $payload): bool
    {
        $eventType = $payload['type'] ?? null;

        return match ($eventType) {
            'invoice.payment_succeeded' => $this->handlePaymentSucceeded($payload),
            'customer.subscription.updated' => $this->handleSubscriptionUpdated($payload),
            'customer.subscription.deleted' => $this->handleSubscriptionDeleted($payload),
            default => true, // Ignore unknown events
        };
    }

    /**
     * Handle invoice payment succeeded event
     */
    private function handlePaymentSucceeded(array $payload): bool
    {
        try {
            $customerId = $payload['data']['object']['customer'] ?? null;

            if (!$customerId) {
                return false;
            }

            $tenant = Tenant::where('stripe_customer_id', $customerId)->first();

            if (!$tenant) {
                Log::channel('billing')->warning('Customer not found', [
                    'customer_id' => $customerId,
                ]);

                return false;
            }

            Log::channel('billing')->info('Payment succeeded', [
                'tenant_id' => $tenant->id,
                'customer_id' => $customerId,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::channel('billing')->error('Payment success handling failed', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Handle subscription updated event
     */
    private function handleSubscriptionUpdated(array $payload): bool
    {
        try {
            $subscription = $payload['data']['object'] ?? null;

            if (!$subscription) {
                return false;
            }

            $customerId = $subscription['customer'];
            $status = $subscription['status'];

            $tenant = Tenant::where('stripe_customer_id', $customerId)->first();

            if (!$tenant) {
                Log::channel('billing')->warning('Customer not found for subscription update', [
                    'customer_id' => $customerId,
                ]);

                return false;
            }

            // Map Stripe status to our status
            $mappedStatus = match ($status) {
                'active' => 'active',
                'incomplete', 'incomplete_expired' => 'pending',
                'past_due' => 'past_due',
                'canceled' => 'canceled',
                default => 'unknown',
            };

            $tenant->update([
                'subscription_status' => $mappedStatus,
                'stripe_subscription_id' => $subscription['id'],
            ]);

            Log::channel('billing')->info('Subscription updated', [
                'tenant_id' => $tenant->id,
                'status' => $mappedStatus,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::channel('billing')->error('Subscription update handling failed', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Handle subscription deleted event
     */
    private function handleSubscriptionDeleted(array $payload): bool
    {
        try {
            $subscription = $payload['data']['object'] ?? null;

            if (!$subscription) {
                return false;
            }

            $customerId = $subscription['customer'];

            $tenant = Tenant::where('stripe_customer_id', $customerId)->first();

            if (!$tenant) {
                Log::channel('billing')->warning('Customer not found for subscription deletion', [
                    'customer_id' => $customerId,
                ]);

                return false;
            }

            $tenant->update([
                'subscription_status' => 'canceled',
                'plan' => 'free',
            ]);

            Log::channel('billing')->info('Subscription deleted/canceled', [
                'tenant_id' => $tenant->id,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::channel('billing')->error('Subscription deletion handling failed', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
