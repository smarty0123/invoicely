<?php

namespace App\Livewire\Invoices;

use App\Models\Invoice;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class InvoiceIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public ?int $clientId = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => ''],
        'clientId' => ['except' => null, 'as' => 'client'],
    ];

    public function mount(): void
    {
        $this->clientId = request()->query('client');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function delete(int $invoiceId): void
    {
        $invoice = Invoice::where('organization_id', auth()->user()->current_organization_id)
            ->find($invoiceId);

        if ($invoice) {
            $invoice->delete();
            session()->flash('message', 'Invoice deleted successfully.');
        }
    }

    protected function getInvoiceQuery()
    {
        $query = Invoice::with('client')
            ->where('organization_id', auth()->user()->current_organization_id);

        if ($this->clientId) {
            $query->where('client_id', $this->clientId);
        }

        if ($this->status) {
            $query->where('status', $this->status);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('invoice_number', 'like', '%' . $this->search . '%')
                    ->orWhereHas('client', function ($q) {
                        $q->where('name', 'like', '%' . $this->search . '%');
                    });
            });
        }

        return $query;
    }

    public function render(): View
    {
        return view('livewire.invoices.invoice-index', [
            'invoices' => $this->getInvoiceQuery()
                ->orderByDesc('issue_date')
                ->orderByDesc('id')
                ->paginate(10),
            'statusCounts' => Invoice::where('organization_id', auth()->user()->current_organization_id)
                ->selectRaw('status, count(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
        ]);
    }
}
