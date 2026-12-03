<?php

namespace App\Http\Controllers;

use App\Core\IdentityProvider;
use App\Core\OidcClient;
use App\Models\FederatedIdentity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class FederatedLoginController extends Controller
{
    private const CHALLENGE = 'hkw.oidc_challenge';

    public function show(Request $request, OidcClient $oidc): Response
    {
        $providers = [];
        $entryUrl = null;
        $origin = $oidc->origin();

        foreach (IdentityProvider::cases() as $provider) {
            if (! $oidc->enabled($provider)) {
                continue;
            }

            if ($origin !== $request->getSchemeAndHttpHost()) {
                $entryUrl = $origin.route('login', absolute: false);
                break;
            }

            $providers[] = [
                'name' => $provider === IdentityProvider::Google ? 'Google' : 'Microsoft',
                'url' => route('auth.start', ['provider' => $provider->value], absolute: false),
            ];
        }

        return $this->protect(Inertia::render('Login', [
            'providers' => $providers,
            'entryUrl' => $entryUrl,
            'accountName' => $request->user()?->name,
            'message' => $request->session()->get('oidc_message'),
            'unlinked' => app()->isLocal() ? $request->session()->get('oidc_unlinked') : null,
            'logoutUrl' => route('auth.logout', absolute: false),
            'homeUrl' => route('home', absolute: false),
            'modulesUrl' => route('web.modules.index', absolute: false),
        ])->toResponse($request));
    }

    public function start(Request $request, IdentityProvider $provider, OidcClient $oidc): Response
    {
        $this->ensureAvailable($request, $provider, $oidc);

        if (Auth::guard('web')->check()) {
            return $this->protect(redirect()->route('login'));
        }

        $state = Str::random(48);
        $nonce = Str::random(48);
        $verifier = Str::random(64);
        $request->session()->put(self::CHALLENGE, [
            'provider' => $provider->value,
            'state' => $state,
            'nonce' => $nonce,
            'verifier' => $verifier,
            'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return $this->protect(Inertia::location($oidc->authorizationUrl($provider, $state, $nonce, $verifier)));
    }

    public function callback(Request $request, IdentityProvider $provider, OidcClient $oidc): Response
    {
        $this->ensureAvailable($request, $provider, $oidc);

        if (Auth::guard('web')->check()) {
            return $this->protect(redirect()->route('login'));
        }

        $challenge = $request->session()->get(self::CHALLENGE);
        $state = $request->query('state');

        if (! is_array($challenge) || ! is_string($state)
            || $challenge['provider'] !== $provider->value
            || ! hash_equals($challenge['state'], $state)) {
            return $this->failure();
        }

        $request->session()->forget(self::CHALLENGE);
        $code = $request->query('code');

        if ($challenge['expires'] <= now()->timestamp || $request->query('error') !== null
            || ! is_string($code) || $code === '' || strlen($code) > 4096) {
            return $this->failure();
        }

        $subject = $oidc->verifiedSubject($provider, $code, $challenge['nonce'], $challenge['verifier']);

        if ($subject === null) {
            return $this->failure();
        }

        $identity = FederatedIdentity::query()
            ->where('identity_key', FederatedIdentity::keyFor($provider, $provider->issuer(), $subject))
            ->first();

        if ($identity?->user === null) {
            if (app()->isLocal()) {
                $request->session()->flash('oidc_unlinked', ['provider' => $provider->value, 'subject' => $subject]);
            }

            return $this->protect(redirect()->route('login')
                ->with('oidc_message', 'Tu identidad aún no está vinculada a una cuenta de HKW.'));
        }

        Auth::guard('web')->login($identity->user);
        $request->session()->regenerate();

        return $this->protect(redirect()->route('login'));
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->protect(redirect()->route('login'));
    }

    private function failure(): Response
    {
        return $this->protect(redirect()->route('login')
            ->with('oidc_message', 'No se pudo completar el inicio de sesión. Vuelve a intentarlo.'));
    }

    private function ensureAvailable(Request $request, IdentityProvider $provider, OidcClient $oidc): void
    {
        abort_unless($oidc->enabled($provider) && $request->getSchemeAndHttpHost() === $oidc->origin(), 404);
    }

    private function protect(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
