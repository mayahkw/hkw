<?php

namespace App\Policies;

use App\Core\OrganizationRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CompanyPolicy
{
    public function view(User $user, Company $company): Response
    {
        return $this->role($user, $company) === null ? Response::denyAsNotFound() : Response::allow();
    }

    public function role(User $user, Company $company): ?OrganizationRole
    {
        $role = $company->users()->whereKey($user->getKey())->value('company_user.role');

        return is_string($role) ? OrganizationRole::tryFrom($role) : null;
    }

    public function manageModules(User $user, Company $company): Response
    {
        return match ($this->role($user, $company)) {
            OrganizationRole::Manager => Response::allow(),
            OrganizationRole::Viewer => Response::deny(),
            null => Response::denyAsNotFound(),
        };
    }
}
