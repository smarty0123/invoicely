<?php

namespace App\Livewire\Settings;

use App\Models\Organization;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class OrganizationSettings extends Component
{
    public string $name = '';
    public string $address = '';
    public string $city = '';
    public string $country = '';
    public string $postal_code = '';
    public string $tax_number = '';
    public string $default_currency = 'THB';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'tax_number' => ['nullable', 'string', 'max:50'],
            'default_currency' => ['required', 'string', 'size:3'],
        ];
    }

    public function mount(): void
    {
        $organization = auth()->user()->currentOrganization;

        $this->name = $organization->name;
        $this->address = $organization->address ?? '';
        $this->city = $organization->city ?? '';
        $this->country = $organization->country ?? '';
        $this->postal_code = $organization->postal_code ?? '';
        $this->tax_number = $organization->tax_number ?? '';
        $this->default_currency = $organization->default_currency;
    }

    public function save(): void
    {
        $validated = $this->validate();

        $organization = auth()->user()->currentOrganization;

        $validated['slug'] = Str::slug($validated['name']);
        $existingSlug = Organization::where('slug', $validated['slug'])
            ->where('id', '!=', $organization->id)
            ->exists();

        if ($existingSlug) {
            $validated['slug'] .= '-' . $organization->id;
        }

        $organization->update($validated);

        session()->flash('message', 'Organization settings updated successfully.');
    }

    public function render(): View
    {
        return view('livewire.settings.organization-settings');
    }
}
