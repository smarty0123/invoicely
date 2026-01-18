<?php

namespace App\Livewire;

use App\Models\Organization;
use Illuminate\Support\Collection;
use Livewire\Component;

class OrganizationSwitcher extends Component
{
    public function switch(int $organizationId): void
    {
        $user = auth()->user();
        $organization = Organization::find($organizationId);

        if ($organization && $user->organizations->contains($organization)) {
            $user->switchOrganization($organization);
            $this->redirect(request()->header('Referer') ?? route('dashboard'), navigate: true);
        }
    }

    public function getOrganizationsProperty(): Collection
    {
        return auth()->user()->organizations;
    }

    public function getCurrentOrganizationProperty(): ?Organization
    {
        return auth()->user()->currentOrganization;
    }

    public function render()
    {
        return view('livewire.organization-switcher');
    }
}
