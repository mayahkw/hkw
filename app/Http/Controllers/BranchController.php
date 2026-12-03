<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrganizationResource;
use App\Jobs\RenameBranch;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BranchController extends Controller
{
    public function show(Tenant $tenant, Company $company, Branch $branch): OrganizationResource
    {
        Gate::authorize('view', $branch);

        return new OrganizationResource($branch);
    }

    public function update(Request $request, Tenant $tenant, Company $company, Branch $branch): OrganizationResource
    {
        Gate::authorize('update', $branch);

        $validated = $request->validate(['name' => ['required', 'string', 'max:255']]);

        RenameBranch::dispatchSync(
            (int) $request->user()->getAuthIdentifier(),
            (int) $tenant->getKey(),
            (int) $company->getKey(),
            (int) $branch->getKey(),
            $validated['name'],
        );

        return new OrganizationResource($branch->refresh());
    }
}
