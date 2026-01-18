<?php

namespace App\Livewire\Invoices;

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class InvoiceForm extends Component
{
    public ?Invoice $invoice = null;

    public ?int $client_id = null;
    public string $invoice_number = '';
    public string $issue_date = '';
    public string $due_date = '';
    public string $currency = 'THB';
    public string $notes = '';
    public string $terms = '';
    public string $discount_amount = '0';

    public array $items = [];

    protected function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'invoice_number' => ['required', 'string', 'max:50'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:issue_date'],
            'currency' => ['required', 'string', 'size:3'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'terms' => ['nullable', 'string', 'max:1000'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    protected $messages = [
        'items.required' => 'At least one line item is required.',
        'items.min' => 'At least one line item is required.',
        'items.*.description.required' => 'Description is required.',
        'items.*.quantity.required' => 'Quantity is required.',
        'items.*.unit_price.required' => 'Unit price is required.',
    ];

    public function mount(?Invoice $invoice = null): void
    {
        $organization = auth()->user()->currentOrganization;

        if ($invoice && $invoice->exists) {
            if ($invoice->organization_id !== $organization->id) {
                abort(403);
            }

            $this->invoice = $invoice;
            $this->client_id = $invoice->client_id;
            $this->invoice_number = $invoice->invoice_number;
            $this->issue_date = $invoice->issue_date->format('Y-m-d');
            $this->due_date = $invoice->due_date->format('Y-m-d');
            $this->currency = $invoice->currency;
            $this->notes = $invoice->notes ?? '';
            $this->terms = $invoice->terms ?? '';
            $this->discount_amount = (string) $invoice->discount_amount;

            $this->items = $invoice->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'description' => $item->description,
                    'quantity' => (string) $item->quantity,
                    'unit_price' => (string) $item->unit_price,
                    'tax_rate' => (string) $item->tax_rate,
                ];
            })->toArray();
        } else {
            $this->invoice_number = $organization->generateInvoiceNumber();
            $this->issue_date = now()->format('Y-m-d');
            $this->due_date = now()->addDays(30)->format('Y-m-d');
            $this->currency = $organization->default_currency;
            $this->client_id = request()->query('client');
            $this->addItem();
        }
    }

    public function addItem(): void
    {
        $this->items[] = [
            'description' => '',
            'quantity' => '1',
            'unit_price' => '0',
            'tax_rate' => '0',
        ];
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) > 1) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function getSubtotalProperty(): float
    {
        return collect($this->items)->sum(function ($item) {
            return (float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0);
        });
    }

    public function getTaxTotalProperty(): float
    {
        return collect($this->items)->sum(function ($item) {
            $amount = (float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0);
            return $amount * ((float) ($item['tax_rate'] ?? 0) / 100);
        });
    }

    public function getTotalProperty(): float
    {
        return $this->subtotal + $this->taxTotal - (float) $this->discount_amount;
    }

    public function save(): void
    {
        $validated = $this->validate();

        $client = Client::where('organization_id', auth()->user()->current_organization_id)
            ->find($validated['client_id']);

        if (!$client) {
            $this->addError('client_id', 'Selected client does not exist.');
            return;
        }

        $invoiceData = [
            'organization_id' => auth()->user()->current_organization_id,
            'client_id' => $validated['client_id'],
            'invoice_number' => $validated['invoice_number'],
            'issue_date' => $validated['issue_date'],
            'due_date' => $validated['due_date'],
            'currency' => $validated['currency'],
            'notes' => $validated['notes'],
            'terms' => $validated['terms'],
            'discount_amount' => (float) $validated['discount_amount'],
            'subtotal' => $this->subtotal,
            'tax_amount' => $this->taxTotal,
            'total' => $this->total,
        ];

        if ($this->invoice) {
            $this->invoice->update($invoiceData);
            $invoice = $this->invoice;

            $existingIds = collect($this->items)->pluck('id')->filter()->toArray();
            $invoice->items()->whereNotIn('id', $existingIds)->delete();
        } else {
            $invoiceData['status'] = 'draft';
            $invoice = Invoice::create($invoiceData);
        }

        foreach ($validated['items'] as $index => $item) {
            $itemData = [
                'description' => $item['description'],
                'quantity' => (float) $item['quantity'],
                'unit_price' => (float) $item['unit_price'],
                'tax_rate' => (float) ($item['tax_rate'] ?? 0),
            ];

            if (isset($this->items[$index]['id'])) {
                $invoice->items()->where('id', $this->items[$index]['id'])->update($itemData);
            } else {
                $invoice->items()->create($itemData);
            }
        }

        session()->flash('message', $this->invoice ? 'Invoice updated successfully.' : 'Invoice created successfully.');
        $this->redirect(route('invoices.show', $invoice), navigate: true);
    }

    public function getClientsProperty()
    {
        return Client::where('organization_id', auth()->user()->current_organization_id)
            ->orderBy('name')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.invoices.invoice-form');
    }
}
