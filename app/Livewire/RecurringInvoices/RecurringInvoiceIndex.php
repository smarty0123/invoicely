<?php

namespace App\Livewire\RecurringInvoices;

use App\Models\RecurringInvoice;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class RecurringInvoiceIndex extends Component
{
    use WithPagination;

    public function toggle(int $id): void
    {
        $recurring = RecurringInvoice::where('organization_id', auth()->user()->current_organization_id)
            ->find($id);

        if ($recurring) {
            $recurring->update(['is_active' => !$recurring->is_active]);
            session()->flash('message', $recurring->is_active ? 'Recurring invoice activated.' : 'Recurring invoice paused.');
        }
    }

    public function delete(int $id): void
    {
        $recurring = RecurringInvoice::where('organization_id', auth()->user()->current_organization_id)
            ->find($id);

        if ($recurring) {
            $recurring->delete();
            session()->flash('message', 'Recurring invoice deleted.');
        }
    }

    public function generateNow(int $id): void
    {
        $recurring = RecurringInvoice::where('organization_id', auth()->user()->current_organization_id)
            ->find($id);

        if ($recurring) {
            $invoice = $recurring->generateInvoice();
            session()->flash('message', 'Invoice ' . $invoice->invoice_number . ' generated successfully.');
        }
    }

    public function render(): View
    {
        return view('livewire.recurring-invoices.recurring-invoice-index', [
            'recurringInvoices' => RecurringInvoice::with('client')
                ->where('organization_id', auth()->user()->current_organization_id)
                ->orderByDesc('created_at')
                ->paginate(10),
        ]);
    }
}
