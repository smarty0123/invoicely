<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->current_organization_id !== null;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->current_organization_id === $invoice->organization_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->current_organization_id !== null;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Invoice $invoice): bool
    {
        return $user->current_organization_id === $invoice->organization_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->current_organization_id === $invoice->organization_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Invoice $invoice): bool
    {
        return $user->current_organization_id === $invoice->organization_id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Invoice $invoice): bool
    {
        // Only organization owners can permanently delete
        $organization = $user->currentOrganization;
        return $organization && $organization->owner_id === $user->id
            && $user->current_organization_id === $invoice->organization_id;
    }

    /**
     * Determine whether the user can send the invoice.
     */
    public function send(User $user, Invoice $invoice): bool
    {
        return $user->current_organization_id === $invoice->organization_id
            && $invoice->status === 'draft';
    }

    /**
     * Determine whether the user can record a payment on the invoice.
     */
    public function recordPayment(User $user, Invoice $invoice): bool
    {
        return $user->current_organization_id === $invoice->organization_id
            && !in_array($invoice->status, ['draft', 'cancelled', 'paid']);
    }
}
