<?php

namespace App\Livewire\Tenant;

use App\Models\CaterPackage;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * PackageManager Component
 *
 * Manages package CRUD operations within the tenant context.
 * Handles package creation, editing, deletion with role-based access.
 */
class PackageManager extends Component
{
    use WithPagination;

    // Form state
    public ?CaterPackage $editingPackage = null;
    public string $name = '';
    public string $description = '';
    public string $pricePerHead = '';
    public string $minGuests = '1';
    public bool $includesStaffing = false;

    // UI state
    public bool $showForm = false;
    public string $searchQuery = '';

    protected function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:255',
            'description' => 'nullable|string|max:1000',
            'pricePerHead' => 'required|numeric|min:0.01|max:10000',
            'minGuests' => 'required|integer|min:1|max:1000',
            'includesStaffing' => 'boolean',
        ];
    }

    public function render()
    {
        $user = auth()->user();
        
        if (! $user->can('viewAny', CaterPackage::class)) {
            return view('livewire.tenant.package-manager', [
                'packages' => collect(),
                'canCreate' => false,
                'unauthorized' => true,
            ]);
        }

        $query = CaterPackage::query()
            ->when($this->searchQuery, fn ($q) => $q->where('name', 'like', "%{$this->searchQuery}%"));

        return view('livewire.tenant.package-manager', [
            'packages' => $query->paginate(15),
            'canCreate' => $user->can('create', CaterPackage::class),
            'canUpdate' => fn (CaterPackage $pkg) => $user->can('update', $pkg),
            'canDelete' => fn (CaterPackage $pkg) => $user->can('delete', $pkg),
        ]);
    }

    public function openCreateForm(): void
    {
        $this->authorize('create', CaterPackage::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function editPackage(CaterPackage $package): void
    {
        $this->authorize('update', $package);
        $this->editingPackage = $package;
        $this->name = $package->name;
        $this->description = $package->description ?? '';
        $this->pricePerHead = (string) $package->price_per_head;
        $this->minGuests = (string) $package->min_guests;
        $this->includesStaffing = $package->includes_staffing;
        $this->showForm = true;
    }

    public function savePackage(): void
    {
        $validated = $this->validate();

        try {
            $data = [
                'name' => $validated['name'],
                'description' => $validated['description'],
                'price_per_head' => (float) $validated['pricePerHead'],
                'min_guests' => (int) $validated['minGuests'],
                'includes_staffing' => $validated['includesStaffing'],
            ];

            if ($this->editingPackage) {
                $this->authorize('update', $this->editingPackage);
                $this->editingPackage->update($data);
                $this->dispatch('notify', message: 'Package updated', type: 'success');
            } else {
                $this->authorize('create', CaterPackage::class);
                CaterPackage::create([
                    'tenant_id' => app('tenant')->id,
                    ...$data,
                ]);
                $this->dispatch('notify', message: 'Package created', type: 'success');
            }

            $this->resetForm();
        } catch (\Throwable $e) {
            $this->dispatch('notify', message: 'Error: ' . $e->getMessage(), type: 'error');
        }
    }

    public function deletePackage(CaterPackage $package): void
    {
        $this->authorize('delete', $package);

        try {
            $package->delete();
            $this->dispatch('notify', message: 'Package deleted', type: 'success');
        } catch (\Throwable $e) {
            $this->dispatch('notify', message: 'Error: ' . $e->getMessage(), type: 'error');
        }
    }

    public function resetForm(): void
    {
        $this->reset('name', 'description', 'pricePerHead', 'minGuests', 'includesStaffing', 'editingPackage');
        $this->showForm = false;
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    public function updatedSearchQuery(): void
    {
        $this->resetPage();
    }
}
