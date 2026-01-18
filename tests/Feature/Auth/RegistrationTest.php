<?php

namespace Tests\Feature\Auth;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response
            ->assertOk()
            ->assertSeeVolt('pages.auth.register');
    }

    public function test_new_users_can_register(): void
    {
        $component = Volt::test('pages.auth.register')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password');

        $component->call('register');

        $component->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_organization_is_created_on_registration(): void
    {
        $component = Volt::test('pages.auth.register')
            ->set('name', 'John Doe')
            ->set('email', 'john@example.com')
            ->set('password', 'password')
            ->set('password_confirmation', 'password');

        $component->call('register');

        $user = User::where('email', 'john@example.com')->first();

        $this->assertNotNull($user);
        $this->assertNotNull($user->current_organization_id);

        $organization = $user->currentOrganization;
        $this->assertNotNull($organization);
        $this->assertEquals("John Doe's Organization", $organization->name);
        $this->assertEquals($user->id, $organization->owner_id);

        // Check user is attached to organization with owner role
        $this->assertTrue($user->organizations->contains($organization));
        $this->assertEquals('owner', $user->organizations->first()->pivot->role);
    }
}
