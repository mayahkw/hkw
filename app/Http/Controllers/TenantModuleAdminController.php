<?php

namespace App\Http\Controllers;

use App\Core\ModuleControls;
use App\Core\OrganizationRole;
use App\Models\Company;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantModuleAdminController extends Controller
{
    public function index(Request $request, Tenant $tenant, ModuleControls $controls): JsonResponse
    {
        abort_unless($controls->isAdmin($tenant, $request->user()), 404);

        return response()->json(['data' => $controls->index($tenant)]);
    }

    public function show(Request $request, Tenant $tenant, ModuleControls $controls): Response
    {
        abort_unless($controls->isAdmin($tenant, $request->user()), 404);

        return Inertia::render('Modules/TenantControls', [
            'tenant' => $tenant->name,
            'modules' => array_map(fn (array $module): array => [
                ...$module,
                'url' => route('web.tenants.module-controls.update', [$tenant, $module['id']], absolute: false),
            ], $controls->index($tenant)),
            'companies' => $tenant->companies()->orderBy('name')->orderBy('id')->get(['id', 'name'])
                ->map(fn (Company $company): array => [
                    'id' => $company->getKey(), 'name' => $company->name,
                    'url' => route('web.tenants.module-permissions.show', [$tenant, $company], absolute: false),
                ]),
            'companiesUrl' => route('web.modules.index', absolute: false),
            'message' => $request->session()->get('tenant_module_message'),
        ]);
    }

    public function showFeatures(Request $request, Tenant $tenant, Company $company, ModuleControls $controls): Response
    {
        abort_unless($controls->isAdmin($tenant, $request->user()), 404);

        $members = $company->users()->orderBy('users.name')->orderBy('users.id')->get(['users.id', 'users.name'])
            ->filter(fn (User $user): bool => OrganizationRole::tryFrom($user->pivot->role) !== null)->values();
        $parameters = ['tenant' => $tenant, 'company' => $company];
        $selectedId = $request->query('member');
        $selected = $selectedId === null
            ? $members->first()
            : $members->first(fn (User $member): bool => (string) $member->getKey() === $selectedId);

        abort_if($selectedId !== null && $selected === null, 404);

        return Inertia::render('Modules/FeaturePermissions', [
            'company' => $company->name,
            'members' => $members->map(fn (User $member): array => [
                'id' => $member->getKey(), 'name' => $member->name,
                'url' => route('web.tenants.module-permissions.show', [...$parameters, 'member' => $member->getKey()], absolute: false),
            ]),
            'selectedId' => $selected?->getKey(),
            'rules' => $selected === null ? [] : array_map(fn (array $rule): array => [
                'key' => $rule['module'].'/'.$rule['feature'],
                'name' => $rule['name'], 'feature' => $rule['feature'], 'override' => $rule['override'],
                'url' => route('web.tenants.module-permissions.update', [
                    ...$parameters, 'module' => $rule['module'], 'feature' => $rule['feature'], 'memberId' => $selected->getKey(),
                ], absolute: false),
            ], $controls->featureRules($company, $selected)),
            'tenantUrl' => route('web.tenants.module-controls.show', $tenant, absolute: false),
            'message' => $request->session()->get('feature_permission_message'),
        ]);
    }

    public function update(Request $request, Tenant $tenant, string $module, ModuleControls $controls): JsonResponse|RedirectResponse
    {
        abort_unless($controls->isAdmin($tenant, $request->user()), 404);
        $validated = $request->validate(['allowed' => ['required', 'boolean']]);
        $allowed = (bool) $validated['allowed'];
        abort_unless($controls->setAllowed($tenant, $request->user(), $module, $allowed), 404);

        if ($request->routeIs('web.tenants.module-controls.update')) {
            return redirect()->route('web.tenants.module-controls.show', [$tenant], 303)
                ->with('tenant_module_message', $allowed ? 'Módulo permitido para el cliente.' : 'Módulo bloqueado para el cliente.');
        }

        return response()->json(['data' => ['id' => $module, 'allowed' => $allowed]]);
    }

    public function updateFeature(Request $request, Tenant $tenant, Company $company, string $module, string $feature, string $memberId, ModuleControls $controls): JsonResponse|RedirectResponse
    {
        abort_unless($controls->isAdmin($tenant, $request->user()), 404);
        $validated = $request->validate(['allowed' => ['present', 'nullable', 'boolean']]);
        $allowed = $validated['allowed'] === null ? null : (bool) $validated['allowed'];
        $id = filter_var($memberId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        abort_unless($id !== false && $controls->setFeature($tenant, $request->user(), $company, $id, $module, $feature, $allowed), 404);

        if ($request->routeIs('web.tenants.module-permissions.update')) {
            return redirect()->route('web.tenants.module-permissions.show', [
                'tenant' => $tenant, 'company' => $company, 'member' => $id,
            ], 303)->with('feature_permission_message', 'Permiso guardado.');
        }

        return response()->json(['data' => ['feature' => $feature, 'allowed' => $allowed]]);
    }
}
