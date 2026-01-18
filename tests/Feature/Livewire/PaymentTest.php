<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Invoices\InvoiceShow;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Organization $organization;
    protected Client $client;
    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->organization = Organization::factory()->create([
            'owner_id' => $this->user->id,
        ]);
        $this->user->organizations()->attach($this->organization->id, ['role' => 'owner']);
        $this->user->update(['current_organization_id' => $this->organization->id]);

        $this->client = Client::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        $this->invoice = Invoice::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'status' => 'sent',
            'total' => 1000,
        ]);
    }

    public function test_payment_can_be_recorded(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $this->invoice])
            ->set('paymentAmount', 500)
            ->set('paymentDate', now()->format('Y-m-d'))
            ->set('paymentMethod', 'bank_transfer')
            ->set('paymentNotes', 'Partial payment received')
            ->call('recordPayment');

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $this->invoice->id,
            'amount' => 500,
            'payment_method' => 'bank_transfer',
            'notes' => 'Partial payment received',
        ]);
    }

    public function test_partial_payment_does_not_mark_invoice_as_paid(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $this->invoice])
            ->set('paymentAmount', 500)
            ->set('paymentDate', now()->format('Y-m-d'))
            ->set('paymentMethod', 'bank_transfer')
            ->call('recordPayment');

        $this->invoice->refresh();
        $this->assertNotEquals('paid', $this->invoice->status);
    }

    public function test_full_payment_marks_invoice_as_paid(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $this->invoice])
            ->set('paymentAmount', 1000)
            ->set('paymentDate', now()->format('Y-m-d'))
            ->set('paymentMethod', 'card')
            ->call('recordPayment');

        $this->invoice->refresh();
        $this->assertEquals('paid', $this->invoice->status);
        $this->assertNotNull($this->invoice->paid_at);
    }

    public function test_multiple_partial_payments_can_pay_invoice(): void
    {
        // First payment
        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $this->invoice])
            ->set('paymentAmount', 600)
            ->set('paymentDate', now()->format('Y-m-d'))
            ->set('paymentMethod', 'bank_transfer')
            ->call('recordPayment');

        $this->invoice->refresh();
        $this->assertNotEquals('paid', $this->invoice->status);

        // Second payment
        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $this->invoice])
            ->set('paymentAmount', 400)
            ->set('paymentDate', now()->format('Y-m-d'))
            ->set('paymentMethod', 'card')
            ->call('recordPayment');

        $this->invoice->refresh();
        $this->assertEquals('paid', $this->invoice->status);
    }

    public function test_payment_requires_amount(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $this->invoice])
            ->set('paymentAmount', '')
            ->set('paymentDate', now()->format('Y-m-d'))
            ->set('paymentMethod', 'bank_transfer')
            ->call('recordPayment')
            ->assertHasErrors(['paymentAmount']);
    }

    public function test_payment_requires_valid_date(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $this->invoice])
            ->set('paymentAmount', 500)
            ->set('paymentDate', '')
            ->set('paymentMethod', 'bank_transfer')
            ->call('recordPayment')
            ->assertHasErrors(['paymentDate']);
    }

    public function test_payment_requires_payment_method(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $this->invoice])
            ->set('paymentAmount', 500)
            ->set('paymentDate', now()->format('Y-m-d'))
            ->set('paymentMethod', '')
            ->call('recordPayment')
            ->assertHasErrors(['paymentMethod']);
    }

    public function test_payment_amount_must_be_positive(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $this->invoice])
            ->set('paymentAmount', -100)
            ->set('paymentDate', now()->format('Y-m-d'))
            ->set('paymentMethod', 'bank_transfer')
            ->call('recordPayment')
            ->assertHasErrors(['paymentAmount']);
    }

    public function test_invoice_amount_due_is_calculated_correctly(): void
    {
        Payment::factory()->create([
            'invoice_id' => $this->invoice->id,
            'amount' => 300,
        ]);

        $this->invoice->refresh();
        $this->assertEquals(700, $this->invoice->getAmountDue());
    }

    public function test_total_paid_is_calculated_correctly(): void
    {
        Payment::factory()->create([
            'invoice_id' => $this->invoice->id,
            'amount' => 300,
        ]);
        Payment::factory()->create([
            'invoice_id' => $this->invoice->id,
            'amount' => 200,
        ]);

        $this->invoice->refresh();
        $this->assertEquals(500, $this->invoice->getTotalPaid());
    }
}
