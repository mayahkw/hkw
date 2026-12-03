<?php

namespace Tests\Feature;

use App\Core\IdentityProvider;
use App\Models\FederatedIdentity;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class FederatedLoginTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGIN = 'https://localhost';

    private const DIRECTORY = 'e771680a-f49a-4617-9d9e-4746e5c14e7e';

    private const SUBJECT = 'oidc-subject';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.oidc.origin' => self::ORIGIN,
            'services.microsoft.tenant_id' => self::DIRECTORY,
            'services.microsoft.client_id' => 'microsoft-client',
            'services.microsoft.client_secret' => 'test-secret',
            'services.microsoft.redirect_uri' => self::ORIGIN.'/auth/microsoft/callback',
            'services.microsoft.mfa_enforced' => true,
            'services.google.workspace_domain' => 'workspace.example',
            'services.google.client_id' => 'google-client',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect_uri' => self::ORIGIN.'/auth/google/callback',
            'services.google.mfa_enforced' => true,
        ]);

        Http::preventStrayRequests();
    }

    public function test_the_two_options_are_available_on_the_registered_origin_only(): void
    {
        $this->withoutVite();

        $this->get(self::ORIGIN.'/login')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Login')
            ->where('providers.0.name', 'Microsoft')
            ->where('providers.1.name', 'Google')
            ->where('entryUrl', null));

        $this->get('https://hkw.test/login')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Login')
            ->has('providers', 0)
            ->where('entryUrl', self::ORIGIN.'/login'));

        $this->post('https://hkw.test/auth/google/start')->assertNotFound();
    }

    #[TestWith(['microsoft'])]
    #[TestWith(['google'])]
    public function test_a_verified_linked_identity_starts_the_correct_session(string $provider): void
    {
        $user = User::factory()->create();
        $this->artisan('hkw:identity-link', [
            'provider' => $provider, 'user' => (string) $user->id, '--subject' => self::SUBJECT,
        ])->assertSuccessful();
        $parameters = $this->start($provider);
        $this->fakeTokens($provider, $parameters['nonce']);
        $sessionId = session()->getId();

        $this->get($this->callbackUrl($provider, $parameters['state']))->assertRedirect(self::ORIGIN.'/login');

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotSame($sessionId, session()->getId());
        Http::assertSent(fn (Request $request): bool => $request->url() === $this->tokenUrl($provider)
            && $request['grant_type'] === 'authorization_code'
            && $request['redirect_uri'] === self::ORIGIN.'/auth/'.$provider.'/callback'
            && $request['code'] === 'test-code'
            && $parameters['code_challenge'] === rtrim(strtr(base64_encode(hash('sha256', $request['code_verifier'], true)), '+/', '-_'), '='));
    }

    #[TestWith(['google'])]
    #[TestWith(['microsoft'])]
    public function test_an_operator_must_confirm_the_provider_policy_before_it_is_available(string $provider): void
    {
        config(['services.'.$provider.'.mfa_enforced' => false]);

        $this->post(self::ORIGIN.'/auth/'.$provider.'/start')->assertNotFound();
        $this->get($this->callbackUrl($provider, 'a-state'))->assertNotFound();

        $this->assertGuest('web');
        Http::assertNothingSent();
    }

    public function test_the_callback_refuses_a_different_provider_invalid_state_and_replay(): void
    {
        $parameters = $this->start('microsoft');

        $this->get($this->callbackUrl('google', $parameters['state']))->assertRedirect(self::ORIGIN.'/login');
        $this->get($this->callbackUrl('microsoft', 'wrong-state'))->assertRedirect(self::ORIGIN.'/login');
        $this->get(self::ORIGIN.'/auth/microsoft/callback?'.http_build_query([
            'state' => $parameters['state'], 'error' => 'access_denied',
        ]))->assertRedirect(self::ORIGIN.'/login')->assertSessionHas('oidc_message');
        $this->get($this->callbackUrl('microsoft', $parameters['state']))->assertRedirect(self::ORIGIN.'/login');

        $this->assertGuest('web');
        Http::assertNothingSent();
    }

    public function test_a_callback_on_another_origin_does_not_enable_the_provider(): void
    {
        config(['services.google.redirect_uri' => 'https://another.example/auth/google/callback']);

        $this->post(self::ORIGIN.'/auth/google/start')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_an_expired_login_attempt_cannot_exchange_the_code(): void
    {
        $parameters = $this->start('google');
        $this->travel(11)->minutes();

        $this->get($this->callbackUrl('google', $parameters['state']))->assertRedirect(self::ORIGIN.'/login');

        $this->assertGuest('web');
        Http::assertNothingSent();
    }

    #[TestWith(['google', 'nonce', 'wrong-nonce'])]
    #[TestWith(['google', 'aud', 'wrong-client'])]
    #[TestWith(['google', 'aud', ['google-client', 'other-client']])]
    #[TestWith(['google', 'azp', 'wrong-client'])]
    #[TestWith(['google', 'iss', 'https://other.example'])]
    #[TestWith(['google', 'hd', 'other.example'])]
    #[TestWith(['google', 'exp', 1])]
    #[TestWith(['microsoft', 'tid', 'other-directory'])]
    public function test_a_signed_token_with_invalid_claims_does_not_start_a_session(string $provider, string $claim, mixed $value): void
    {
        $user = User::factory()->create();
        $this->artisan('hkw:identity-link', [
            'provider' => $provider, 'user' => (string) $user->id, '--subject' => self::SUBJECT,
        ])->assertSuccessful();
        $parameters = $this->start($provider);
        $this->fakeTokens($provider, $parameters['nonce'], [$claim => $value]);

        $this->get($this->callbackUrl($provider, $parameters['state']))->assertRedirect(self::ORIGIN.'/login');

        $this->assertGuest('web');
    }

    public function test_an_id_token_signed_by_the_wrong_key_does_not_start_a_session(): void
    {
        $user = User::factory()->create();
        $this->artisan('hkw:identity-link', [
            'provider' => 'google', 'user' => (string) $user->id, '--subject' => self::SUBJECT,
        ])->assertSuccessful();
        $parameters = $this->start('google');
        $this->fakeTokens('google', $parameters['nonce'], wrongKey: true);

        $this->get($this->callbackUrl('google', $parameters['state']))->assertRedirect(self::ORIGIN.'/login');

        $this->assertGuest('web');
    }

    public function test_an_unlinked_identity_with_the_same_email_remains_signed_out(): void
    {
        $user = User::factory()->create();
        $parameters = $this->start('google');
        $this->fakeTokens('google', $parameters['nonce'], ['email' => $user->email, 'email_verified' => true]);

        $this->get($this->callbackUrl('google', $parameters['state']))
            ->assertRedirect(self::ORIGIN.'/login')
            ->assertSessionHas('oidc_message', 'Tu identidad aún no está vinculada a una cuenta de HKW.');

        $this->assertGuest('web');
        $this->assertDatabaseCount(FederatedIdentity::class, 0);
    }

    public function test_a_provider_error_keeps_the_user_signed_out(): void
    {
        $parameters = $this->start('google');
        Http::fake([$this->tokenUrl('google') => Http::response(['error' => 'invalid_grant'], 400)]);

        $this->get($this->callbackUrl('google', $parameters['state']))->assertRedirect(self::ORIGIN.'/login')
            ->assertSessionHas('oidc_message');

        $this->assertGuest('web');
        Http::assertSentCount(1);
    }

    public function test_sign_out_invalidates_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->withSession(['test-session-marker' => true])
            ->post(self::ORIGIN.'/logout')->assertRedirect(self::ORIGIN.'/login')
            ->assertSessionMissing('test-session-marker');

        $this->assertGuest('web');
    }

    /** @return array<string, string> */
    private function start(string $provider): array
    {
        $response = $this->post(self::ORIGIN.'/auth/'.$provider.'/start', headers: ['X-Inertia' => 'true']);
        $response->assertConflict()->assertHeader('X-Inertia-Location');

        $url = $response->headers->get('X-Inertia-Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $parameters);
        $this->assertSame($provider === 'google' ? 'accounts.google.com' : 'login.microsoftonline.com', parse_url($url, PHP_URL_HOST));
        $this->assertSame(self::ORIGIN.'/auth/'.$provider.'/callback', $parameters['redirect_uri']);
        $this->assertSame('S256', $parameters['code_challenge_method']);

        return $parameters;
    }

    /** @param array<string, mixed> $overrides */
    private function fakeTokens(string $provider, string $nonce, array $overrides = [], bool $wrongKey = false): void
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        $details = openssl_pkey_get_details($key);
        $signingKey = $wrongKey
            ? openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048])
            : $key;
        $claims = [
            'iss' => IdentityProvider::from($provider)->issuer(),
            'aud' => $provider.'-client',
            'sub' => self::SUBJECT,
            'nonce' => $nonce,
            'iat' => time(),
            'exp' => time() + 120,
            ...($provider === 'google' ? ['hd' => 'workspace.example'] : ['tid' => self::DIRECTORY]),
            ...$overrides,
        ];

        Http::fake([
            $this->tokenUrl($provider) => Http::response(['id_token' => JWT::encode($claims, $signingKey, 'RS256', 'test-key')]),
            ($provider === 'google' ? 'https://www.googleapis.com/oauth2/v3/certs' : $this->microsoftUrl().'/discovery/v2.0/keys') => Http::response(['keys' => [[
                'kty' => 'RSA',
                'kid' => 'test-key',
                'alg' => 'RS256',
                'use' => 'sig',
                'n' => JWT::urlsafeB64Encode($details['rsa']['n']),
                'e' => JWT::urlsafeB64Encode($details['rsa']['e']),
            ]]]),
        ]);
    }

    private function callbackUrl(string $provider, string $state): string
    {
        return self::ORIGIN.'/auth/'.$provider.'/callback?'.http_build_query(['state' => $state, 'code' => 'test-code']);
    }

    private function tokenUrl(string $provider): string
    {
        return $provider === 'google' ? 'https://oauth2.googleapis.com/token' : $this->microsoftUrl().'/oauth2/v2.0/token';
    }

    private function microsoftUrl(): string
    {
        return 'https://login.microsoftonline.com/'.self::DIRECTORY;
    }
}
