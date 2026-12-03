<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrganizationResource;
use App\Models\Company;
use App\Models\Tenant;
use Illuminate\Support\Facades\Gate;

class CompanyController extends Controller
{
    public function show(Tenant $tenant, Company $company): OrganizationResource
    {
        Gate::authorize('view', $company);

        return new OrganizationResource($company);
    }
}
