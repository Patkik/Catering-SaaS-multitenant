<div class="py-8">
    <!-- Header Section -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Tenant Management</h1>
        <p class="text-gray-600 mt-2">Create and manage multi-tenant instances</p>
    </div>

    <!-- Status Messages -->
    @if (session()->has('success'))
        <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
            <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
            <p class="text-sm font-medium text-red-800">{{ session('error') }}</p>
        </div>
    @endif

    <!-- Create Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-8">
        <h2 class="text-lg font-semibold text-gray-900 mb-6">Create New Tenant</h2>

        <form wire:submit="createTenant" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Tenant ID Input -->
            <div>
                <label for="tenantId" class="block text-sm font-medium text-gray-700 mb-2">
                    Tenant ID <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="tenantId"
                    wire:model="tenantId"
                    placeholder="e.g. acmecorp"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('tenantId') border-red-500 @enderror"
                />
                @error('tenantId')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Domain Input -->
            <div>
                <label for="domain" class="block text-sm font-medium text-gray-700 mb-2">
                    Domain <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="domain"
                    wire:model="domain"
                    placeholder="e.g. acmecorp.localhost"
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent @error('domain') border-red-500 @enderror"
                />
                @error('domain')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Submit Button -->
            <div class="flex items-end">
                <button
                    type="submit"
                    class="w-full px-6 py-2 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
                >
                    Create Tenant
                </button>
            </div>
        </form>
    </div>

    <!-- Tenants List -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h2 class="text-lg font-semibold text-gray-900">Existing Tenants</h2>
        </div>

        @forelse($tenants as $tenant)
            <div class="border-b border-gray-200 p-6 hover:bg-gray-50 transition-colors">
                <!-- Tenant Header -->
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">{{ $tenant->id }}</h3>
                        <p class="text-sm text-gray-500 mt-1">
                            {{ $tenant->domains->first()?->domain ?? 'No domain' }}
                        </p>
                    </div>

                    <!-- Status Badge -->
                    <div class="flex flex-wrap items-center gap-2 justify-end">
                        @if ($tenant->isActive())
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                                Active
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                Disabled
                            </span>
                        @endif

                        @if ($tenant->provisioning_status === 'pending')
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                Pending
                            </span>
                        @elseif ($tenant->provisioning_status === 'provisioning')
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                                <svg class="animate-spin w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Provisioning
                            </span>
                        @elseif ($tenant->provisioning_status === 'ready')
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700">
                                Ready
                            </span>
                        @elseif ($tenant->provisioning_status === 'failed')
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-700">
                                Failed
                            </span>
                        @endif
                    </div>
                </div>

                <div class="mb-4">
                    @if ($tenant->isActive())
                        <button
                            type="button"
                            wire:click="deactivateTenant('{{ $tenant->id }}')"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center px-4 py-2 rounded-lg border border-red-200 bg-red-50 text-sm font-medium text-red-700 hover:bg-red-100 transition-colors"
                        >
                            Deactivate
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="activateTenant('{{ $tenant->id }}')"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center px-4 py-2 rounded-lg border border-emerald-200 bg-emerald-50 text-sm font-medium text-emerald-700 hover:bg-emerald-100 transition-colors"
                        >
                            Activate
                        </button>
                    @endif
                </div>

                <!-- Metadata Row -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500">Database</p>
                        <p class="text-gray-900 font-medium">{{ $tenant->database_name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Created</p>
                        <p class="text-gray-900 font-medium">{{ $tenant->created_at?->format('M d, Y') ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Provisioned</p>
                        <p class="text-gray-900 font-medium">{{ $tenant->provisioned_at?->format('M d, Y H:i') ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Plan</p>
                        <p class="text-gray-900 font-medium">{{ $tenant->plan ?? 'free' }}</p>
                    </div>
                </div>

                <!-- Error Message if Failed -->
                @if ($tenant->provisioning_status === 'failed' && $tenant->provisioning_error)
                    <div class="mt-4 p-3 bg-red-50 border border-red-200 rounded">
                        <p class="text-xs font-medium text-red-800">Error:</p>
                        <p class="text-xs text-red-700 mt-1 break-words">{{ Str::limit($tenant->provisioning_error, 150) }}</p>
                    </div>
                @endif
            </div>
        @empty
            <div class="p-12 text-center">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                </svg>
                <h3 class="text-sm font-medium text-gray-900 mt-2">No tenants yet</h3>
                <p class="text-sm text-gray-500 mt-1">Get started by creating your first tenant above.</p>
            </div>
        @endforelse
    </div>
</div>
