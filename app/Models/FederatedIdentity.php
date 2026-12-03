<?php

namespace App\Models;

use App\Core\IdentityProvider;
use Database\Factories\FederatedIdentityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['identity_key', 'provider', 'issuer', 'subject', 'user_id'])]
class FederatedIdentity extends Model
{
    /** @use HasFactory<FederatedIdentityFactory> */
    use HasFactory;

    /** @return array<string, class-string> */
    protected function casts(): array
    {
        return ['provider' => IdentityProvider::class];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function keyFor(IdentityProvider $provider, string $issuer, string $subject): string
    {
        return hash('sha256', implode("\0", [$provider->value, $issuer, $subject]));
    }

    public static function isValidSubject(string $subject): bool
    {
        return preg_match('/\A[\x21-\x7e]{1,255}\z/', $subject) === 1;
    }
}
