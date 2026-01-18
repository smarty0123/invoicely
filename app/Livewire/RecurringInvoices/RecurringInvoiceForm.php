<?php

namespace App\Livewire\RecurringInvoices;

use App\Models\Client;
use App\Models\RecurringInvoice;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class RecurringInvoiceForm extends Component
{
    public ?RecurringInvoice $recurringInvoice = null;

    public ?int $client_id = null;
    public string $frequency = 'monthly';
    public string $next_issue_date = '';
    public bool $is_active = true;
    public string $currency = 'THB';
    public string $notes = '';
    public string $terms = '';
    public int $payment_terms = 30;

    public array $items = [];

    protected function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'frequency' => ['required', 'in:weekly,monthly,quarterly,yearly'],
            'next_issue_date' => ['required', 'date', 'after_or_equal:today'],
            'is_active' => ['boolean'],
            'currency' => ['required', 'string', 'size:3'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'terms' => ['nullable', 'string', 'max:1000'],
            'payment_terms' => ['required', 'integer', 'min:1', 'max:365'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function mount(?RecurringInvoice $recurringInvoice = null): void
    {
        $organization = auth()->user()->currentOrganization;

        if ($recurringInvoice && $recurringInvoice->exists) {
            if ($recurringInvoice->organization_id !== $organization->id) {
                abort(403);
            }

            $this->recurringInvoice = $recurringInvoice;
            $this->client_id = $recurringInvoice->client_id;
            $this->frequency = $recurringInvoice->frequency;
            $this->next_issue_date = $recurringInvoice->next_issue_date->format('Y-m-d');
            $this->is_active = $recurringInvoice->is_active;
            $this->currency = $recurringInvoice->template_data['currency'] ?? $organization->default_currency;
            $this->notes = $recurringInvoice->template_data['notes'] ?? '';
            $this->terms = $recurringInvoice->template_data['terms'] ?? '';
            $this->payment_terms = $recurringInvoice->template_data['payment_terms'] ?? 30;
            $this->items = $recurringInvoice->template_data['items'] ?? [];
        } else {
            $this->next_issue_date = now()->format('Y-m-d');
            $this->currency = $organization->default_currency;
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

    public function save(): void
    {
        $validated = $this->validate();

        $client = Client::where('organization_id', auth()->user()->current_organization_id)
            ->find($validated['client_id']);

        if (!$client) {
            $this->addError('client_id', 'Selected client does not exist.');
            return;
        }

        $templateData = [
            'currency' => $validated['currency'],
            'notes' => $validated['notes'],
            'terms' => $validated['terms'],
            'payment_terms' => $validated['payment_terms'],
            'items' => array_map(function ($item) {
                return [
                    'description' => $item['description'],
                    'quantity' => (float) $item['quantity'],
                    'unit_price' => (float) $item['unit_price'],
                    'tax_rate' => (float) ($item['tax_rate'] ?? 0),
                ];
            }, $validated['items']),
        ];

        $data = [
            'organization_id' => auth()->user()->current_organization_id,
            'client_id' => $validated['client_id'],
            'frequency' => $validated['frequency'],
            'next_issue_date' => $validated['next_issue_date'],
            'is_active' => $validated['is_active'],
            'template_data' => $templateData,
        ];

        if ($this->recurringInvoice) {
            $this->recurringInvoice->update($data);
            session()->flash('message', 'Recurring invoice updated successfully.');
        } else {
            RecurringInvoice::create($data);
            session()->flash('message', 'Recurring invoice created successfully.');
        }

        $this->redirect(route('recurring-invoices.index'), navigate: true);
    }

    public function getClientsProperty()
    {
        return Client::where('organization_id', auth()->user()->current_organization_id)
            ->orderBy('name')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.recurring-invoices.recurring-invoice-form');
    }
}
