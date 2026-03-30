<?php

declare(strict_types=1);

namespace App\Livewire\Tenant;

use App\Models\Client;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * ClientManager Component
 *
 * Manages client CRUD operations within the tenant context.
 * Enforces role-based access through policies.
 * Handles form validation, creation, editing, and deletion of clients.
 */
class ClientManager extends Component
{
    use WithPagination;

    // Form state
    public ?Client $editingClient = null;
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $notes = '';

    // UI state
    public bool $showForm = false;
    public string $searchQuery = '';

    protected function rules(): array
    {
        return [
            'name' => 'required|string|min:2|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function render()
    {
        $user = auth()->user();
        
        // Check if user can view clients
        if (! $user->can('viewAny', Client::class)) {
            return view('livewire.tenant.client-manager', [
                'clients' => collect(),
                'canCreate' => false,
                'unauthorized' => true,
            ]);
        }

        $query = Client::query()
            ->when($this->searchQuery, fn ($q) => $q->where('name', 'like', "%{$this->searchQuery}%")
                ->orWhere('email', 'like', "%{$this->searchQuery}%"));

        return view('livewire.tenant.client-manager', [
            'clients' => $query->paginate(15),
            'canCreate' => $user->can('create', Client::class),
            'canUpdate' => fn (Client $client) => $user->can('update', $client),
            'canDelete' => fn (Client $client) => $user->can('delete', $client),
        ]);
    }

    /**
     * Open the creation form
     */
    public function openCreateForm(): void
    {
        $this->authorize('create', Client::class);
        $this->resetForm();
        $this->showForm = true;
        $this->editingClient = null;
    }

    /**
     * Open the edit form for a client
     */
    public function editClient(Client $client): void
    {
        $this->authorize('update', $client);
        $this->editingClient = $client;
        $this->name = $client->name;
        $this->email = $client->email ?? '';
        $this->phone = $client->phone ?? '';
        $this->notes = $client->notes ?? '';
        $this->showForm = true;
    }

    /**
     * Save the client (create or update)
     */
    public function saveClient(): void
    {
        $validated = $this->validate();

        try {
            if ($this->editingClient) {
                $this->authorize('update', $this->editingClient);
                $this->editingClient->update($validated);
                $this->dispatch('notify', message: 'Client updated successfully', type: 'success');
            } else {
                $this->authorize('create', Client::class);
                Client::create([
                    'tenant_id' => app('tenant')->id,
                    ...$validated,
                ]);
                $this->dispatch('notify', message: 'Client created successfully', type: 'success');
            }

            $this->resetForm();
        } catch (\Throwable $exception) {
            $this->dispatch('notify', message: 'Error saving client: ' . $exception->getMessage(), type: 'error');
        }
    }

    /**
     * Delete a client
     */
    public function deleteClient(Client $client): void
    {
        $this->authorize('delete', $client);

        try {
            $client->delete();
            $this->dispatch('notify', message: 'Client deleted successfully', type: 'success');
        } catch (\Throwable $exception) {
            $this->dispatch('notify', message: 'Error deleting client: ' . $exception->getMessage(), type: 'error');
        }
    }

    /**
     * Reset the form state
     */
    public function resetForm(): void
    {
        $this->reset('name', 'email', 'phone', 'notes', 'editingClient');
        $this->showForm = false;
    }

    /**
     * Close the form
     */
    public function closeForm(): void
    {
        $this->resetForm();
    }

    /**
     * Update search query and reset pagination
     */
    public function updatedSearchQuery(): void
    {
        $this->resetPage();
    }
}
