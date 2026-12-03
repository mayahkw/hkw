<?php

namespace App\Policies;

use App\Core\OrganizationRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TenantPolicy
{
    public function view(User $user, Tenant $tenant): Response
    {
        $hasMembership = $tenant->companies()
            ->join('company_user', 'company_user.company_id', '=', 'companies.id')
            ->where('company_user.user_id', $user->getKey())
            ->pluck('company_user.role')
            ->contains(fn (string $role): bool => OrganizationRole::tryFrom($role) !== null);

        return $hasMembership ? Response::allow() : Response::denyAsNotFound();
    }
}
