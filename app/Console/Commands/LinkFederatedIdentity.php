<?php

namespace App\Console\Commands;

use App\Core\IdentityProvider;
use App\Models\FederatedIdentity;
use App\Models\User;
use Illuminate\Console\Command;

class LinkFederatedIdentity extends Command
{
    protected $signature = 'hkw:identity-link
        {provider : microsoft or google}
        {user : Existing HKW user ID}
        {--subject= : Verified subject from this provider and client registration}';

    protected $description = 'Link a verified external identity to an existing HKW user';

    public function handle(): int
    {
        $provider = IdentityProvider::tryFrom((string) $this->argument('provider'));
        $issuer = $provider?->issuer();
        $subject = $this->option('subject');

        if ($provider === null || $issuer === null) {
            $this->error('Select Google or configure the Microsoft directory first.');

            return self::FAILURE;
        }

        if (! is_string($subject) || ! FederatedIdentity::isValidSubject($subject)) {
            $this->error('Provide the verified subject using --subject.');

            return self::FAILURE;
        }

        $userId = filter_var($this->argument('user'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $user = $userId === false ? null : User::query()->find($userId);

        if ($user === null) {
            $this->error('The HKW user does not exist.');

            return self::FAILURE;
        }

        $identity = FederatedIdentity::query()->createOrFirst([
            'identity_key' => FederatedIdentity::keyFor($provider, $issuer, $subject),
        ], [
            'user_id' => $user->getKey(),
            'provider' => $provider,
            'issuer' => $issuer,
            'subject' => $subject,
        ]);

        if ((int) $identity->user_id !== (int) $user->getKey()) {
            $this->error('This identity is already assigned to another HKW user.');

            return self::FAILURE;
        }

        $this->info('Identity linked.');

        return self::SUCCESS;
    }
}
