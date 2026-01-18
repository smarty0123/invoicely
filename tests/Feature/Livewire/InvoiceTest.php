<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Invoices\InvoiceForm;
use App\Livewire\Invoices\InvoiceIndex;
use App\Livewire\Invoices\InvoiceShow;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\InvoiceSent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Organization $organization;
    protected Client $client;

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
    }

    public function test_invoice_index_page_can_be_rendered(): void
    {
        $response = $this->actingAs($this->user)->get(route('invoices.index'));

        $response->assertOk();
        $response->assertSeeLivewire(InvoiceIndex::class);
    }

    public function test_invoice_index_shows_invoices(): void
    {
        $invoice = Invoice::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'invoice_number' => 'INV-2024-0001',
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceIndex::class)
            ->assertSee('INV-2024-0001');
    }

    public function test_invoices_can_be_filtered_by_status(): void
    {
        Invoice::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'invoice_number' => 'INV-DRAFT-001',
            'status' => 'draft',
        ]);
        Invoice::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'invoice_number' => 'INV-SENT-001',
            'status' => 'sent',
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceIndex::class)
            ->set('status', 'draft')
            ->assertSee('INV-DRAFT-001')
            ->assertDontSee('INV-SENT-001');
    }

    public function test_invoice_create_page_can_be_rendered(): void
    {
        $response = $this->actingAs($this->user)->get(route('invoices.create'));

        $response->assertOk();
        $response->assertSeeLivewire(InvoiceForm::class);
    }

    public function test_invoice_can_be_created(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceForm::class)
            ->set('client_id', $this->client->id)
            ->set('issue_date', now()->format('Y-m-d'))
            ->set('due_date', now()->addDays(30)->format('Y-m-d'))
            ->set('items', [
                [
                    'description' => 'Test Service',
                    'quantity' => 1,
                    'unit_price' => 100,
                    'tax_rate' => 10,
                ],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('invoices', [
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'status' => 'draft',
        ]);
    }

    public function test_invoice_requires_client(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceForm::class)
            ->set('client_id', '')
            ->set('issue_date', now()->format('Y-m-d'))
            ->set('due_date', now()->addDays(30)->format('Y-m-d'))
            ->call('save')
            ->assertHasErrors(['client_id']);
    }

    public function test_invoice_requires_at_least_one_item(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceForm::class)
            ->set('client_id', $this->client->id)
            ->set('issue_date', now()->format('Y-m-d'))
            ->set('due_date', now()->addDays(30)->format('Y-m-d'))
            ->set('items', [])
            ->call('save')
            ->assertHasErrors(['items']);
    }

    public function test_invoice_show_page_can_be_rendered(): void
    {
        $invoice = Invoice::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('invoices.show', $invoice));

        $response->assertOk();
        $response->assertSeeLivewire(InvoiceShow::class);
    }

    public function test_invoice_can_be_sent(): void
    {
        Notification::fake();

        $invoice = Invoice::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'status' => 'draft',
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->call('send');

        $invoice->refresh();
        $this->assertEquals('sent', $invoice->status);

        Notification::assertSentTo($this->client, InvoiceSent::class);
    }

    public function test_invoice_can_be_marked_as_paid(): void
    {
        $invoice = Invoice::factory()->create([
            'organization_id' => $this->organization->id,
            'client_id' => $this->client->id,
            'status' => 'sent',
            'total' => 100,
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceShow::class, ['invoice' => $invoice])
            ->set('paymentAmount', 100)
            ->set('paymentDate', now()->format('Y-m-d'))
            ->set('paymentMethod', 'bank_transfer')
            ->call('recordPayment');

        $invoice->refresh();
        $this->assertEquals('paid', $invoice->status);
        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'amount' => 100,
        ]);
    }

    public function test_user_cannot_see_other_organization_invoices(): void
    {
        $otherOrganization = Organization::factory()->create();
        $otherClient = Client::factory()->create([
            'organization_id' => $otherOrganization->id,
        ]);
        $otherInvoice = Invoice::factory()->create([
            'organization_id' => $otherOrganization->id,
            'client_id' => $otherClient->id,
            'invoice_number' => 'OTHER-INV-001',
        ]);

        Livewire::actingAs($this->user)
            ->test(InvoiceIndex::class)
            ->assertDontSee('OTHER-INV-001');
    }

    public function test_invoice_number_is_generated_automatically(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceForm::class)
            ->set('client_id', $this->client->id)
            ->set('issue_date', now()->format('Y-m-d'))
            ->set('due_date', now()->addDays(30)->format('Y-m-d'))
            ->set('items', [
                [
                    'description' => 'Test Service',
                    'quantity' => 1,
                    'unit_price' => 100,
                    'tax_rate' => 0,
                ],
            ])
            ->call('save');

        $invoice = Invoice::where('organization_id', $this->organization->id)->first();
        $this->assertNotNull($invoice);
        $this->assertStringStartsWith('INV-' . now()->year . '-', $invoice->invoice_number);
    }

    public function test_invoice_totals_are_calculated_correctly(): void
    {
        Livewire::actingAs($this->user)
            ->test(InvoiceForm::class)
            ->set('client_id', $this->client->id)
            ->set('issue_date', now()->format('Y-m-d'))
            ->set('due_date', now()->addDays(30)->format('Y-m-d'))
            ->set('items', [
                [
                    'description' => 'Service 1',
                    'quantity' => 2,
                    'unit_price' => 100,
                    'tax_rate' => 10,
                ],
                [
                    'description' => 'Service 2',
                    'quantity' => 1,
                    'unit_price' => 50,
                    'tax_rate' => 10,
                ],
            ])
            ->call('save');

        $invoice = Invoice::where('organization_id', $this->organization->id)->first();
        $this->assertNotNull($invoice);

        // Subtotal: (2 * 100) + (1 * 50) = 250
        $this->assertEquals(250, $invoice->subtotal);
        // Tax: (200 * 0.10) + (50 * 0.10) = 25
        $this->assertEquals(25, $invoice->tax_amount);
        // Total: 250 + 25 = 275
        $this->assertEquals(275, $invoice->total);
    }
}
