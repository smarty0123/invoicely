<?php

namespace App\Livewire\Clients;

use App\Models\Client;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ClientShow extends Component
{
    use AuthorizesRequests;

    public Client $client;

    public function mount(Client $client): void
    {
        $this->authorize('view', $client);
        $this->client = $client;
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->client);
        $this->client->delete();
        session()->flash('message', 'Client deleted successfully.');
        $this->redirect(route('clients.index'), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.clients.client-show', [
            'invoices' => $this->client->invoices()
                ->orderByDesc('issue_date')
                ->limit(10)
                ->get(),
            'totalOutstanding' => $this->client->getTotalOutstanding(),
        ]);
    }
}
