<?php

namespace App\Http\Controllers;

use App\Core\CompanyModules;
use App\Core\ModuleControls;
use App\Core\OrganizationRole;
use App\Models\Company;
use App\Models\Tenant;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class CompanyModulePageController extends Controller
{
    public function index(Request $request, ModuleControls $controls): Response
    {
        $companies = $request->user()->companies()
            ->with('tenant:id,name')
            ->orderBy('companies.name')
            ->orderBy('companies.id')
            ->get()
            ->filter(fn (Company $company): bool => OrganizationRole::tryFrom($company->pivot->role) !== null)
            ->map(fn (Company $company): array => [
                'id' => $company->getKey(),
                'name' => $company->name,
                'tenant' => $company->tenant->name,
                'url' => route('web.companies.modules.show', [$company->tenant_id, $company->getKey()], absolute: false),
            ])
            ->values();

        return Inertia::render('Modules/Companies', [
            'companies' => $companies,
            'administration' => Tenant::query()->whereKey($controls->adminTenantIds($request->user()))->orderBy('name')
                ->get()->map(fn (Tenant $tenant): array => [
                    'id' => $tenant->getKey(),
                    'name' => $tenant->name,
                    'url' => route('web.tenants.module-controls.show', $tenant, absolute: false),
                ]),
            'homeUrl' => route('home', absolute: false),
        ]);
    }

    public function show(Request $request, Tenant $tenant, Company $company, CompanyModules $modules): Response
    {
        Gate::authorize('view', $company);
        $canManage = Gate::allows('manageModules', $company);
        $parameters = ['tenant' => $tenant, 'company' => $company];
        $catalog = $modules->index($company, $request->user());
        $menu = [];

        foreach ($catalog['menu'] as $entry) {
            if (Route::has($entry['route'])) {
                $menu[] = [
                    'module' => $entry['module'],
                    'label' => $entry['label'],
                    'url' => route($entry['route'], $parameters, absolute: false),
                ];
            }
        }

        return Inertia::render('Modules/Manage', [
            'company' => ['name' => $company->name, 'tenant' => $tenant->name],
            'modules' => array_map(fn (array $module): array => [
                ...$module,
                'updateUrl' => $canManage
                    ? route('web.companies.modules.update', [...$parameters, 'module' => $module['id']], absolute: false)
                    : null,
            ], $catalog['modules']),
            'menu' => $menu,
            'companiesUrl' => route('web.modules.index', absolute: false),
            'message' => $request->session()->get('module_message'),
        ]);
    }

    public function update(Request $request, Tenant $tenant, Company $company, string $module, CompanyModules $modules): RedirectResponse
    {
        Gate::authorize('manageModules', $company);
        $validated = $request->validate(['active' => ['required', 'boolean']]);
        $active = (bool) $validated['active'];
        $redirect = redirect()->route('web.companies.modules.show', [$tenant, $company], 303);

        try {
            abort_unless($modules->setActive($company, $module, $active), 404);
        } catch (DomainException $exception) {
            return $redirect->withErrors(['active' => $exception->getMessage()]);
        }

        return $redirect->with('module_message', $active ? 'Módulo activado.' : 'Módulo desactivado. Sus datos se conservaron.');
    }
}
