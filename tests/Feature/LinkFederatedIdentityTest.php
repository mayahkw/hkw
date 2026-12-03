<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinkFederatedIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_providers_can_be_linked_to_one_existing_account(): void
    {
        $user = User::factory()->create();
        config(['services.microsoft.tenant_id' => 'e771680a-f49a-4617-9d9e-4746e5c14e7e']);

        $this->artisan('hkw:identity-link', ['provider' => 'microsoft', 'user' => (string) $user->id, '--subject' => 'microsoft-subject'])
            ->assertSuccessful();
        $this->artisan('hkw:identity-link', ['provider' => 'google', 'user' => (string) $user->id, '--subject' => 'google-subject'])
            ->assertSuccessful();

        $this->assertDatabaseHas('federated_identities', [
            'user_id' => $user->id,
            'provider' => 'microsoft',
            'issuer' => 'https://login.microsoftonline.com/e771680a-f49a-4617-9d9e-4746e5c14e7e/v2.0',
            'subject' => 'microsoft-subject',
        ]);
        $this->assertDatabaseHas('federated_identities', [
            'user_id' => $user->id,
            'provider' => 'google',
            'issuer' => 'https://accounts.google.com',
            'subject' => 'google-subject',
        ]);
        $this->assertDatabaseCount('company_user', 0);
        $this->assertDatabaseCount('branch_user', 0);
    }

    public function test_a_link_is_idempotent_and_cannot_be_reassigned(): void
    {
        [$owner, $other] = User::factory()->count(2)->create();
        $identity = ['provider' => 'google', '--subject' => 'stable-subject'];

        $this->artisan('hkw:identity-link', [...$identity, 'user' => (string) $owner->id])->assertSuccessful();
        $this->artisan('hkw:identity-link', [...$identity, 'user' => (string) $owner->id])->assertSuccessful();
        $this->artisan('hkw:identity-link', [...$identity, 'user' => (string) $other->id])->assertFailed();

        $this->assertDatabaseCount('federated_identities', 1);
        $this->assertDatabaseHas('federated_identities', ['user_id' => $owner->id, 'subject' => 'stable-subject']);
    }

    public function test_subjects_that_differ_only_in_case_are_distinct(): void
    {
        [$first, $second] = User::factory()->count(2)->create();

        $this->artisan('hkw:identity-link', ['provider' => 'google', 'user' => (string) $first->id, '--subject' => 'ABC'])
            ->assertSuccessful();
        $this->artisan('hkw:identity-link', ['provider' => 'google', 'user' => (string) $second->id, '--subject' => 'abc'])
            ->assertSuccessful();

        $this->assertDatabaseCount('federated_identities', 2);
    }

    public function test_it_rejects_missing_users_invalid_subjects_and_unconfigured_directories(): void
    {
        $user = User::factory()->create();
        config(['services.microsoft.tenant_id' => 'common']);

        $this->artisan('hkw:identity-link', ['provider' => 'microsoft', 'user' => (string) $user->id, '--subject' => 'stable'])
            ->assertFailed();
        $this->artisan('hkw:identity-link', ['provider' => 'google', 'user' => (string) $user->id, '--subject' => 'contains whitespace'])
            ->assertFailed();
        $this->artisan('hkw:identity-link', ['provider' => 'google', 'user' => (string) ($user->id + 1), '--subject' => 'stable'])
            ->assertFailed();

        $this->assertDatabaseCount('federated_identities', 0);
    }
}
