<?php

namespace App\Livewire\Organizations;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class OrganizationForm extends Component
{
    public string $name = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function save(): void
    {
        $validated = $this->validate();

        $organization = auth()->user()->createOrganization($validated['name']);

        session()->flash('message', 'Organization created successfully.');
        $this->redirect(route('dashboard'), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.organizations.organization-form');
    }
}
