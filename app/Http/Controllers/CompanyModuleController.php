<?php

namespace App\Http\Controllers;

use App\Core\CompanyModules;
use App\Models\Company;
use App\Models\Tenant;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CompanyModuleController extends Controller
{
    public function index(Request $request, Tenant $tenant, Company $company, CompanyModules $modules): JsonResponse
    {
        Gate::authorize('view', $company);

        return response()->json(['data' => $modules->index($company, $request->user())]);
    }

    public function update(Request $request, Tenant $tenant, Company $company, string $module, CompanyModules $modules): JsonResponse
    {
        Gate::authorize('manageModules', $company);
        $validated = $request->validate(['active' => ['required', 'boolean']]);
        $active = (bool) $validated['active'];

        try {
            abort_unless($modules->setActive($company, $module, $active), 404);
        } catch (DomainException $exception) {
            abort(409, $exception->getMessage());
        }

        return response()->json(['data' => ['id' => $module, 'active' => $active]]);
    }
}
