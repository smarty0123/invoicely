<?php

namespace App\Livewire\Clients;

use App\Models\Client;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class ClientIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $showDeleted = false;

    protected $queryString = [
        'search' => ['except' => ''],
        'showDeleted' => ['except' => false],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function delete(int $clientId): void
    {
        $client = $this->getClientQuery()->find($clientId);

        if ($client) {
            $client->delete();
            session()->flash('message', 'Client deleted successfully.');
        }
    }

    public function restore(int $clientId): void
    {
        $client = Client::withTrashed()
            ->where('organization_id', auth()->user()->current_organization_id)
            ->find($clientId);

        if ($client) {
            $client->restore();
            session()->flash('message', 'Client restored successfully.');
        }
    }

    public function forceDelete(int $clientId): void
    {
        $client = Client::withTrashed()
            ->where('organization_id', auth()->user()->current_organization_id)
            ->find($clientId);

        if ($client) {
            $client->forceDelete();
            session()->flash('message', 'Client permanently deleted.');
        }
    }

    protected function getClientQuery()
    {
        $query = Client::where('organization_id', auth()->user()->current_organization_id);

        if ($this->showDeleted) {
            $query->withTrashed();
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%')
                    ->orWhere('phone', 'like', '%' . $this->search . '%');
            });
        }

        return $query;
    }

    public function render(): View
    {
        return view('livewire.clients.client-index', [
            'clients' => $this->getClientQuery()
                ->orderBy('name')
                ->paginate(10),
        ]);
    }
}
