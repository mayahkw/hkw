<?php

namespace Database\Factories;

use App\Core\IdentityProvider;
use App\Models\FederatedIdentity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<FederatedIdentity> */
class FederatedIdentityFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $provider = IdentityProvider::Google;
        $issuer = 'https://accounts.google.com';
        $subject = Str::random(32);

        return [
            'identity_key' => FederatedIdentity::keyFor($provider, $issuer, $subject),
            'user_id' => User::factory(),
            'provider' => $provider,
            'issuer' => $issuer,
            'subject' => $subject,
        ];
    }
}
