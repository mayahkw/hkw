<?php

namespace App\Policies;

use App\Core\OrganizationRole;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BranchPolicy
{
    public function __construct(private CompanyPolicy $companies) {}

    public function view(User $user, Branch $branch): Response
    {
        return $this->role($user, $branch) === null ? Response::denyAsNotFound() : Response::allow();
    }

    public function update(User $user, Branch $branch): Response
    {
        return match ($this->role($user, $branch)) {
            OrganizationRole::Manager => Response::allow(),
            OrganizationRole::Viewer => Response::deny(),
            null => Response::denyAsNotFound(),
        };
    }

    private function role(User $user, Branch $branch): ?OrganizationRole
    {
        if (! $branch->users()->whereKey($user->getKey())->exists()) {
            return null;
        }

        return $this->companies->role($user, $branch->company);
    }
}
