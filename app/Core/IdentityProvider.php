<?php

namespace App\Core;

use Illuminate\Support\Str;

enum IdentityProvider: string
{
    case Microsoft = 'microsoft';
    case Google = 'google';

    public function issuer(): ?string
    {
        if ($this === self::Google) {
            return 'https://accounts.google.com';
        }

        $directory = $this->microsoftDirectory();

        return $directory === null ? null : $directory.'/v2.0';
    }

    public function microsoftDirectory(): ?string
    {
        $directory = config('services.microsoft.tenant_id');

        return is_string($directory) && Str::isUuid($directory)
            ? 'https://login.microsoftonline.com/'.strtolower($directory)
            : null;
    }
}
