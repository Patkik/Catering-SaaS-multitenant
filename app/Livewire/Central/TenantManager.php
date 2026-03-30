<?php

declare(strict_types=1);

namespace App\Livewire\Central;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Stancl\Tenancy\Events\TenantCreated;
use Stancl\Tenancy\Database\Models\Domain;

class TenantManager extends Component
{
    public string $tenantId = '';

    public string $domain = '';

    protected $listeners = ['tenant-created' => 'refreshTenants'];

    public function rules(): array
    {
        return [
            'tenantId' => 'required|string|min:3|max:50|regex:/^[a-z0-9\-]+$/|unique:tenants,id',
            'domain' => [
                'required',
                'string',
                'lowercase',
                'min:5',
                'max:255',
                'unique:domains,domain',
                function ($attribute, $value, $fail) {
                    // Accept domains ending with .localhost or standard TLDs
                    $isLocalhost = preg_match('/^[a-z0-9][a-z0-9\-]*[a-z0-9](\.localhost)$/', $value);
                    $isStandard = preg_match('/^[a-z0-9][a-z0-9\-]*[a-z0-9](\.[a-z0-9][a-z0-9\-]*[a-z0-9])*\.[a-z]{2,}$/', $value);

                    if (! $isLocalhost && ! $isStandard) {
                        $fail('Please enter a valid domain name (e.g., example.com or app.localhost).');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'tenantId.regex' => 'Tenant ID must contain only lowercase letters, numbers, and hyphens.',
            'tenantId.unique' => 'This Tenant ID already exists.',
            'domain.regex' => 'Please enter a valid domain name (e.g., example.com).',
            'domain.unique' => 'This domain is already in use.',
        ];
    }

    public function createTenant(): void
    {
        // Normalize BEFORE validation to prevent duplicates with different casing
        $this->tenantId = strtolower(trim($this->tenantId));
        $this->domain = strtolower(trim($this->domain));

        $createdTenantId = null;

        $validated = $this->validate();

        try {
            $tenantId = strtolower(trim((string) $validated['tenantId']));
            $domainValue = strtolower(trim((string) $validated['domain']));

            // Re-validate after normalization (idempotency check)
            if (Tenant::where('id', $tenantId)->exists()) {
                $this->addError('tenantId', 'This Tenant ID already exists.');

                return;
            }

            if (Domain::where('domain', $domainValue)->exists()) {
                $this->addError('domain', 'This domain is already in use.');

                return;
            }

            $tenantData = [
                'id' => $tenantId,
                'provisioning_status' => Tenant::STATUS_PENDING,
                'company_name' => $tenantId, // Can be updated later
                'is_active' => true,
            ];

            $tenant = DB::transaction(function () use ($tenantData, $domainValue): Tenant {
                $createdTenant = Tenant::withoutEvents(fn (): Tenant => Tenant::create($tenantData));
                $createdTenant->domains()->create(['domain' => $domainValue]);

                return $createdTenant;
            });

            $createdTenantId = $tenant->id;

            if (! app()->runningUnitTests() && ! defined('PHPUNIT_COMPOSER_INSTALL')) {
                event(new TenantCreated($tenant));
            }

            $this->reset(['tenantId', 'domain']);
            $this->dispatch('tenant-created', tenantId: $tenantId);
            session()->flash('success', "Tenant '{$tenantId}' created successfully and is provisioning.");
        } catch (\Throwable $e) {
            Log::channel('tenancy')->error('Tenant creation failed', [
                'tenant_id' => $this->tenantId,
                'domain' => $this->domain,
                'error' => $e->getMessage(),
            ]);

            $tenant = $createdTenantId
                ? Tenant::where('id', $createdTenantId)->first()
                : null;

            if ($tenant) {
                $tenant->markFailed('Creation failed during onboarding.');
            }

            session()->flash('error', 'Failed to create tenant. Please try again.');
        }
    }

    public function activateTenant(string $tenantId): void
    {
        $this->updateTenantActivationState($tenantId, true);
    }

    public function deactivateTenant(string $tenantId): void
    {
        $this->updateTenantActivationState($tenantId, false);
    }

    public function refreshTenants(): void
    {
        // Simply being called triggers a re-render in the render() method
        // which will fetch fresh tenant data
    }

    private function updateTenantActivationState(string $tenantId, bool $isActive): void
    {
        try {
            $tenant = Tenant::query()->whereKey($tenantId)->firstOrFail();

            $isActive ? $tenant->activate() : $tenant->deactivate();

            session()->flash('success', sprintf(
                "Tenant '%s' is now %s.",
                $tenantId,
                $isActive ? 'active' : 'disabled'
            ));
        } catch (\Throwable $e) {
            Log::channel('tenancy')->error('Tenant activation update failed', [
                'tenant_id' => $tenantId,
                'is_active' => $isActive,
                'error' => $e->getMessage(),
            ]);

            session()->flash('error', 'Failed to update tenant activation state.');
        }
    }

    public function render()
    {
        return view('livewire.central.tenant-manager', [
            'tenants' => Tenant::with('domains')
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }
}
