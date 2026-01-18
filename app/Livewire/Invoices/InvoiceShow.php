<?php

namespace App\Livewire\Invoices;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class InvoiceShow extends Component
{
    use AuthorizesRequests;

    public Invoice $invoice;

    public bool $showPaymentModal = false;
    public string $paymentAmount = '';
    public string $paymentDate = '';
    public string $paymentMethod = 'bank_transfer';
    public string $paymentNotes = '';

    public function mount(Invoice $invoice): void
    {
        $this->authorize('view', $invoice);

        $this->invoice = $invoice->load(['client', 'items', 'payments']);
        $this->paymentAmount = (string) $this->invoice->getAmountDue();
        $this->paymentDate = now()->format('Y-m-d');
    }

    public function markAsSent(): void
    {
        $this->invoice->markAsSent();
        $this->invoice->refresh();
        session()->flash('message', 'Invoice marked as sent.');
    }

    public function send(): void
    {
        if ($this->invoice->status !== 'draft') {
            return;
        }

        $this->invoice->markAsSent();
        $this->invoice->client->notify(new \App\Notifications\InvoiceSent($this->invoice));
        $this->invoice->refresh();
        session()->flash('message', 'Invoice sent successfully.');
    }

    public function markAsPaid(): void
    {
        $this->invoice->markAsPaid();
        $this->invoice->refresh();
        session()->flash('message', 'Invoice marked as paid.');
    }

    public function cancel(): void
    {
        if ($this->invoice->status !== 'paid') {
            $this->invoice->update(['status' => 'cancelled']);
            $this->invoice->refresh();
            session()->flash('message', 'Invoice cancelled.');
        }
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->invoice);
        $this->invoice->delete();
        session()->flash('message', 'Invoice deleted successfully.');
        $this->redirect(route('invoices.index'), navigate: true);
    }

    public function openPaymentModal(): void
    {
        $this->paymentAmount = (string) $this->invoice->getAmountDue();
        $this->paymentDate = now()->format('Y-m-d');
        $this->paymentMethod = 'bank_transfer';
        $this->paymentNotes = '';
        $this->showPaymentModal = true;
    }

    public function recordPayment(): void
    {
        $this->validate([
            'paymentAmount' => ['required', 'numeric', 'min:0.01', 'max:' . $this->invoice->getAmountDue()],
            'paymentDate' => ['required', 'date'],
            'paymentMethod' => ['required', 'in:cash,bank_transfer,card,other'],
            'paymentNotes' => ['nullable', 'string', 'max:500'],
        ]);

        Payment::create([
            'invoice_id' => $this->invoice->id,
            'amount' => (float) $this->paymentAmount,
            'payment_date' => $this->paymentDate,
            'payment_method' => $this->paymentMethod,
            'notes' => $this->paymentNotes ?: null,
        ]);

        $this->invoice->refresh();
        $this->showPaymentModal = false;
        session()->flash('message', 'Payment recorded successfully.');
    }

    public function deletePayment(int $paymentId): void
    {
        $payment = $this->invoice->payments()->find($paymentId);

        if ($payment) {
            $payment->delete();
            $this->invoice->refresh();
            session()->flash('message', 'Payment deleted.');
        }
    }

    public function getPublicUrl(): string
    {
        return URL::signedRoute('invoices.public', ['invoice' => $this->invoice]);
    }

    public function render(): View
    {
        return view('livewire.invoices.invoice-show');
    }
}
