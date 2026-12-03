<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrganizationResource;
use App\Models\Tenant;
use Illuminate\Support\Facades\Gate;

class TenantController extends Controller
{
    public function show(Tenant $tenant): OrganizationResource
    {
        Gate::authorize('view', $tenant);

        return new OrganizationResource($tenant);
    }
}
