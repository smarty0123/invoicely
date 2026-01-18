<?php

namespace Tests\Feature\Livewire;

use App\Livewire\Clients\ClientForm;
use App\Livewire\Clients\ClientIndex;
use App\Livewire\Clients\ClientShow;
use App\Models\Client;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->organization = Organization::factory()->create([
            'owner_id' => $this->user->id,
        ]);
        $this->user->organizations()->attach($this->organization->id, ['role' => 'owner']);
        $this->user->update(['current_organization_id' => $this->organization->id]);
    }

    public function test_client_index_page_can_be_rendered(): void
    {
        $response = $this->actingAs($this->user)->get(route('clients.index'));

        $response->assertOk();
        $response->assertSeeLivewire(ClientIndex::class);
    }

    public function test_client_index_shows_clients(): void
    {
        $client = Client::factory()->create([
            'organization_id' => $this->organization->id,
            'name' => 'Acme Corp',
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientIndex::class)
            ->assertSee('Acme Corp');
    }

    public function test_client_can_be_searched(): void
    {
        Client::factory()->create([
            'organization_id' => $this->organization->id,
            'name' => 'Acme Corp',
        ]);
        Client::factory()->create([
            'organization_id' => $this->organization->id,
            'name' => 'Beta Inc',
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientIndex::class)
            ->set('search', 'Acme')
            ->assertSee('Acme Corp')
            ->assertDontSee('Beta Inc');
    }

    public function test_client_create_page_can_be_rendered(): void
    {
        $response = $this->actingAs($this->user)->get(route('clients.create'));

        $response->assertOk();
        $response->assertSeeLivewire(ClientForm::class);
    }

    public function test_client_can_be_created(): void
    {
        Livewire::actingAs($this->user)
            ->test(ClientForm::class)
            ->set('name', 'New Client')
            ->set('email', 'newclient@example.com')
            ->set('phone', '123-456-7890')
            ->set('address', '123 Main St')
            ->set('city', 'New York')
            ->set('country', 'USA')
            ->set('postal_code', '10001')
            ->call('save')
            ->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clients', [
            'organization_id' => $this->organization->id,
            'name' => 'New Client',
            'email' => 'newclient@example.com',
        ]);
    }

    public function test_client_requires_name(): void
    {
        Livewire::actingAs($this->user)
            ->test(ClientForm::class)
            ->set('name', '')
            ->set('email', 'test@example.com')
            ->call('save')
            ->assertHasErrors(['name' => 'required']);
    }

    public function test_client_requires_valid_email(): void
    {
        Livewire::actingAs($this->user)
            ->test(ClientForm::class)
            ->set('name', 'Test Client')
            ->set('email', 'not-an-email')
            ->call('save')
            ->assertHasErrors(['email' => 'email']);
    }

    public function test_client_show_page_can_be_rendered(): void
    {
        $client = Client::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('clients.show', $client));

        $response->assertOk();
        $response->assertSeeLivewire(ClientShow::class);
    }

    public function test_client_can_be_updated(): void
    {
        $client = Client::factory()->create([
            'organization_id' => $this->organization->id,
            'name' => 'Original Name',
            'email' => 'original@example.com',
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientForm::class, ['client' => $client])
            ->set('name', 'Updated Name')
            ->call('save')
            ->assertRedirect(route('clients.show', $client));

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_client_can_be_deleted(): void
    {
        $client = Client::factory()->create([
            'organization_id' => $this->organization->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientShow::class, ['client' => $client])
            ->call('delete')
            ->assertRedirect(route('clients.index'));

        $this->assertSoftDeleted('clients', [
            'id' => $client->id,
        ]);
    }

    public function test_user_cannot_see_other_organization_clients(): void
    {
        $otherOrganization = Organization::factory()->create();
        $otherClient = Client::factory()->create([
            'organization_id' => $otherOrganization->id,
            'name' => 'Other Org Client',
        ]);

        Livewire::actingAs($this->user)
            ->test(ClientIndex::class)
            ->assertDontSee('Other Org Client');
    }
}
