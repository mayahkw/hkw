<?php

namespace App\Core;

use App\Models\FederatedIdentity;
use DomainException;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use stdClass;
use TypeError;
use UnexpectedValueException;

class OidcClient
{
    public function origin(): ?string
    {
        $origin = config('services.oidc.origin');

        if (! is_string($origin) || filter_var($origin, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($origin);

        return ($parts['scheme'] ?? null) === 'https'
            && isset($parts['host'])
            && ! array_intersect(['path', 'query', 'fragment', 'user', 'pass'], array_keys($parts))
            ? $origin
            : null;
    }

    public function enabled(IdentityProvider $provider): bool
    {
        $config = config('services.'.$provider->value);
        $workspace = $config['workspace_domain'] ?? null;
        $callback = $this->callback($provider);

        return $this->origin() !== null
            && $callback === $this->defaultCallback($provider)
            && extension_loaded('openssl')
            && $provider->issuer() !== null
            && ($config['mfa_enforced'] ?? null) === true
            && filled($config['client_id'] ?? null)
            && filled($config['client_secret'] ?? null)
            && ($provider !== IdentityProvider::Google
                || (is_string($workspace) && str_contains($workspace, '.')
                    && filter_var($workspace, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false));
    }

    public function authorizationUrl(IdentityProvider $provider, string $state, string $nonce, string $verifier): string
    {
        $parameters = [
            'client_id' => config('services.'.$provider->value.'.client_id'),
            'redirect_uri' => $this->callback($provider),
            'response_type' => 'code',
            'scope' => 'openid',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ];

        if ($provider === IdentityProvider::Google) {
            $parameters['hd'] = config('services.google.workspace_domain');
            $parameters['prompt'] = 'select_account';
        }

        $url = $provider === IdentityProvider::Google
            ? 'https://accounts.google.com/o/oauth2/v2/auth'
            : $provider->microsoftDirectory().'/oauth2/v2.0/authorize';

        return $url.'?'.http_build_query($parameters, encoding_type: PHP_QUERY_RFC3986);
    }

    public function verifiedSubject(IdentityProvider $provider, string $code, string $nonce, string $verifier): ?string
    {
        $clientId = config('services.'.$provider->value.'.client_id');
        $tokenUrl = $provider === IdentityProvider::Google
            ? 'https://oauth2.googleapis.com/token'
            : $provider->microsoftDirectory().'/oauth2/v2.0/token';
        $keysUrl = $provider === IdentityProvider::Google
            ? 'https://www.googleapis.com/oauth2/v3/certs'
            : $provider->microsoftDirectory().'/discovery/v2.0/keys';

        try {
            $tokens = $this->http()->asForm()->post($tokenUrl, [
                'client_id' => $clientId,
                'client_secret' => config('services.'.$provider->value.'.client_secret'),
                'redirect_uri' => $this->callback($provider),
                'grant_type' => 'authorization_code',
                'code' => $code,
                'code_verifier' => $verifier,
            ]);
            $token = $tokens->successful() ? $tokens->json('id_token') : null;

            if (! is_string($token) || strlen($token) > 16384) {
                return null;
            }

            $response = $this->http()->get($keysUrl);
            $keys = $response->successful() ? $response->json('keys') : null;

            if (! is_array($keys)) {
                return null;
            }

            $keys = array_filter($keys, fn (mixed $key): bool => is_array($key)
                && ($key['kty'] ?? null) === 'RSA'
                && ($key['alg'] ?? 'RS256') === 'RS256'
                && ($key['use'] ?? 'sig') === 'sig'
                && is_string($key['kid'] ?? null)
                && is_string($key['n'] ?? null)
                && is_string($key['e'] ?? null)
                && $this->validKeyIssuer($provider, $key['issuer'] ?? null));

            $claims = JWT::decode($token, JWK::parseKeySet(['keys' => $keys], 'RS256'));
        } catch (ConnectionException|DomainException|InvalidArgumentException|TypeError|UnexpectedValueException) {
            return null;
        }

        return $this->validClaims($claims, $provider, $clientId, $nonce) ? $claims->sub : null;
    }

    private function validClaims(stdClass $claims, IdentityProvider $provider, string $clientId, string $nonce): bool
    {
        $issuer = $claims->iss ?? null;
        $issuerMatches = $issuer === $provider->issuer()
            || ($provider === IdentityProvider::Google && $issuer === 'accounts.google.com');
        $audience = $claims->aud ?? null;
        $audienceMatches = $audience === $clientId || $audience === [$clientId];

        if (! $issuerMatches || ! $audienceMatches
            || (property_exists($claims, 'azp') && $claims->azp !== $clientId)
            || ! is_int($claims->exp ?? null) || ! is_int($claims->iat ?? null)
            || $claims->iat > now()->timestamp || $claims->exp <= now()->timestamp
            || ! is_string($claims->nonce ?? null) || ! hash_equals($nonce, $claims->nonce)
            || ! is_string($claims->sub ?? null) || ! FederatedIdentity::isValidSubject($claims->sub)) {
            return false;
        }

        return match ($provider) {
            IdentityProvider::Microsoft => ($claims->tid ?? null) === strtolower(config('services.microsoft.tenant_id')),
            IdentityProvider::Google => is_string($claims->hd ?? null)
                && strtolower($claims->hd) === strtolower(config('services.google.workspace_domain')),
        };
    }

    private function validKeyIssuer(IdentityProvider $provider, mixed $issuer): bool
    {
        return $provider === IdentityProvider::Google || $issuer === null || $issuer === $provider->issuer()
            || $issuer === 'https://login.microsoftonline.com/{tenantid}/v2.0';
    }

    private function callback(IdentityProvider $provider): string
    {
        $configured = config('services.'.$provider->value.'.redirect_uri');

        return is_string($configured) && $configured !== '' ? $configured : $this->defaultCallback($provider);
    }

    private function defaultCallback(IdentityProvider $provider): string
    {
        return $this->origin().route('auth.callback', ['provider' => $provider->value], absolute: false);
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->connectTimeout(3)->timeout(8)->withoutRedirecting();
    }
}
