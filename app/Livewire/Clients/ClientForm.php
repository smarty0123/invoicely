<?php

namespace App\Livewire\Clients;

use App\Models\Client;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ClientForm extends Component
{
    use AuthorizesRequests;

    public ?Client $client = null;

    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $address = '';
    public string $city = '';
    public string $country = '';
    public string $postal_code = '';
    public string $tax_number = '';
    public string $currency = '';
    public string $notes = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'tax_number' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'size:3'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function mount(?Client $client = null): void
    {
        if ($client && $client->exists) {
            $this->authorize('update', $client);

            $this->client = $client;
            $this->name = $client->name;
            $this->email = $client->email ?? '';
            $this->phone = $client->phone ?? '';
            $this->address = $client->address ?? '';
            $this->city = $client->city ?? '';
            $this->country = $client->country ?? '';
            $this->postal_code = $client->postal_code ?? '';
            $this->tax_number = $client->tax_number ?? '';
            $this->currency = $client->getRawOriginal('currency') ?? '';
            $this->notes = $client->notes ?? '';
        } else {
            $this->authorize('create', Client::class);
        }
    }

    public function save(): void
    {
        $validated = $this->validate();

        $validated['organization_id'] = auth()->user()->current_organization_id;

        if (empty($validated['currency'])) {
            $validated['currency'] = null;
        }

        if ($this->client) {
            $this->authorize('update', $this->client);
            $this->client->update($validated);
            session()->flash('message', 'Client updated successfully.');
            $this->redirect(route('clients.show', $this->client), navigate: true);
        } else {
            $this->authorize('create', Client::class);
            Client::create($validated);
            session()->flash('message', 'Client created successfully.');
            $this->redirect(route('clients.index'), navigate: true);
        }
    }

    public function render(): View
    {
        return view('livewire.clients.client-form');
    }
}
