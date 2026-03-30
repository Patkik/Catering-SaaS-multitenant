<?php

namespace App\Livewire\Tenant;

use App\Models\CaterEvent;
use App\Models\Client;
use App\Models\CaterPackage;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * EventManager Component
 *
 * Manages event/booking CRUD with complex status and payment tracking.
 * Enforces payment update permissions for cashier role.
 */
class EventManager extends Component
{
    use WithPagination;

    // Form state
    public ?CaterEvent $editingEvent = null;
    public string $clientId = '';
    public string $packageId = '';
    public string $title = '';
    public string $eventDate = '';
    public string $location = '';
    public string $guestCount = '';
    public string $status = 'Pending';
    public string $totalAmount = '';
    public string $downpaymentAmount = '';
    public string $paymentStatus = 'Unpaid';

    // UI state
    public bool $showForm = false;
    public string $searchQuery = '';
    public string $filterStatus = '';

    protected function rules(): array
    {
        return [
            'clientId' => 'required|integer|exists:clients,id',
            'packageId' => 'nullable|integer|exists:cater_packages,id',
            'title' => 'required|string|min:2|max:255',
            'eventDate' => 'required|date_format:Y-m-d\TH:i',
            'location' => 'required|string|min:2|max:255',
            'guestCount' => 'required|integer|min:1|max:10000',
            'status' => 'required|in:Pending,Confirmed,Completed,Cancelled',
            'totalAmount' => 'required|numeric|min:0',
            'downpaymentAmount' => 'required|numeric|min:0',
            'paymentStatus' => 'required|in:Unpaid,Partial,Fully Paid',
        ];
    }

    public function render()
    {
        $user = auth()->user();
        
        if (! $user->can('viewAny', CaterEvent::class)) {
            return view('livewire.tenant.event-manager', [
                'events' => collect(),
                'clients' => collect(),
                'packages' => collect(),
                'canCreate' => false,
                'unauthorized' => true,
            ]);
        }

        $query = CaterEvent::query()
            ->with('client', 'package')
            ->when($this->searchQuery, fn ($q) => $q->where('title', 'like', "%{$this->searchQuery}%")
                ->orWhereHas('client', fn ($q) => $q->where('name', 'like', "%{$this->searchQuery}%")))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus));

        return view('livewire.tenant.event-manager', [
            'events' => $query->paginate(15),
            'clients' => Client::pluck('name', 'id'),
            'packages' => CaterPackage::pluck('name', 'id'),
            'statuses' => ['Pending', 'Confirmed', 'Completed', 'Cancelled'],
            'paymentStatuses' => ['Unpaid', 'Partial', 'Fully Paid'],
            'canCreate' => $user->can('create', CaterEvent::class),
            'canUpdate' => fn (CaterEvent $evt) => $user->can('update', $evt),
            'canUpdatePayment' => fn (CaterEvent $evt) => $user->can('updatePayment', $evt),
            'canDelete' => fn (CaterEvent $evt) => $user->can('delete', $evt),
        ]);
    }

    public function openCreateForm(): void
    {
        $this->authorize('create', CaterEvent::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function editEvent(CaterEvent $event): void
    {
        $this->authorize('update', $event);
        $this->editingEvent = $event;
        $this->clientId = (string) $event->client_id;
        $this->packageId = (string) ($event->package_id ?? '');
        $this->title = $event->title;
        $this->eventDate = $event->event_date->format('Y-m-d\TH:i');
        $this->location = $event->location;
        $this->guestCount = (string) $event->guest_count;
        $this->status = $event->status;
        $this->totalAmount = (string) $event->total_amount;
        $this->downpaymentAmount = (string) $event->downpayment_amount;
        $this->paymentStatus = $event->payment_status;
        $this->showForm = true;
    }

    public function saveEvent(): void
    {
        $validated = $this->validate();

        try {
            $data = [
                'client_id' => (int) $validated['clientId'],
                'package_id' => (int) $validated['packageId'] ?: null,
                'title' => $validated['title'],
                'event_date' => $validated['eventDate'],
                'location' => $validated['location'],
                'guest_count' => (int) $validated['guestCount'],
                'status' => $validated['status'],
                'total_amount' => (float) $validated['totalAmount'],
                'downpayment_amount' => (float) $validated['downpaymentAmount'],
                'payment_status' => $validated['paymentStatus'],
            ];

            if ($this->editingEvent) {
                $this->authorize('update', $this->editingEvent);
                $this->editingEvent->update($data);
                $this->dispatch('notify', message: 'Event updated', type: 'success');
            } else {
                $this->authorize('create', CaterEvent::class);
                CaterEvent::create([
                    'tenant_id' => app('tenant')->id,
                    ...$data,
                ]);
                $this->dispatch('notify', message: 'Event created', type: 'success');
            }

            $this->resetForm();
        } catch (\Throwable $e) {
            $this->dispatch('notify', message: 'Error: ' . $e->getMessage(), type: 'error');
        }
    }

    public function updatePaymentOnly(CaterEvent $event): void
    {
        $this->authorize('updatePayment', $event);
        
        try {
            $event->update([
                'total_amount' => (float) $this->totalAmount,
                'downpayment_amount' => (float) $this->downpaymentAmount,
                'payment_status' => $this->paymentStatus,
            ]);
            $this->dispatch('notify', message: 'Payment updated', type: 'success');
            $this->resetForm();
        } catch (\Throwable $e) {
            $this->dispatch('notify', message: 'Error: ' . $e->getMessage(), type: 'error');
        }
    }

    public function deleteEvent(CaterEvent $event): void
    {
        $this->authorize('delete', $event);

        try {
            $event->delete();
            $this->dispatch('notify', message: 'Event deleted', type: 'success');
        } catch (\Throwable $e) {
            $this->dispatch('notify', message: 'Error: ' . $e->getMessage(), type: 'error');
        }
    }

    public function resetForm(): void
    {
        $this->reset(['clientId', 'packageId', 'title', 'eventDate', 'location', 'guestCount', 'status', 'totalAmount', 'downpaymentAmount', 'paymentStatus', 'editingEvent']);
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

    public function updatedFilterStatus(): void
    {
        $this->resetPage();
    }
}
