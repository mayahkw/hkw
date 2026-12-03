<?php

namespace App\Core;

use App\Models\Company;
use App\Models\User;
use Closure;
use DomainException;
use Illuminate\Support\Facades\DB;
use stdClass;

/** @phpstan-import-type ModuleManifest from ModuleCatalog */
class CompanyModules
{
    public function __construct(private ModuleCatalog $catalog, private ModuleControls $controls) {}

    /** @return array{modules: list<array{id: string, name: string, version: string, enabled: bool, active: bool}>, menu: list<array{module: string, label: string, route: string}>} */
    public function index(Company $company, ?User $user = null): array
    {
        $states = $this->states($company);
        $installed = $this->catalog->installed();
        $controls = $this->controls->tenantRows((int) $company->tenant_id);
        $modules = [];
        $menu = [];

        foreach ($installed as $id => $module) {
            $active = $this->isActive($states[$id] ?? null, $module['version']);

            if ($active) {
                try {
                    $this->assertDependencies($id, $installed, $states, $controls);
                } catch (DomainException) {
                    $active = false;
                }
            }

            $modules[] = [
                'id' => $id,
                'name' => $module['name'],
                'version' => $module['version'],
                'enabled' => (bool) ($states[$id]->active ?? false),
                'active' => $active,
            ];

            if ($active) {
                foreach ($module['menu'] as $entry) {
                    if ($entry['feature'] === null || ($user !== null
                        && $this->controls->canUse($user, $company, $id, $entry['feature'], $module))) {
                        $menu[] = ['module' => $id, 'label' => $entry['label'], 'route' => $entry['route']];
                    }
                }
            }
        }

        return ['modules' => $modules, 'menu' => $menu];
    }

    public function setActive(Company $company, string $id, bool $active): bool
    {
        $installed = $this->catalog->installed();
        $module = $installed[$id] ?? null;

        if ($module === null) {
            return false;
        }

        $this->withCompanyLock($company, function () use ($company, $id, $active, $installed, $module): void {
            $states = $this->states($company);
            $state = $states[$id] ?? null;

            if ($active) {
                if ($state !== null && $state->version !== $module['version']) {
                    throw new DomainException('La versión instalada cambió. Se requiere una actualización del módulo.');
                }

                $this->assertDependencies($id, $installed, $states, $this->controls->tenantRows((int) $company->tenant_id));
            } else {
                if ($state === null || ! (bool) $state->active) {
                    return;
                }

                foreach ($installed as $dependent => $manifest) {
                    if (isset($manifest['requires'][$id]) && (bool) ($states[$dependent]->active ?? false)) {
                        throw new DomainException('Desactiva primero el módulo dependiente '.$dependent.'.');
                    }
                }
            }

            if ($state !== null && (bool) $state->active === $active) {
                return;
            }

            $now = now();
            DB::table('company_module_states')->upsert([[
                'company_id' => $company->getKey(),
                'module' => $id,
                'version' => $state->version ?? $module['version'],
                'active' => $active,
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['company_id', 'module'], ['active', 'updated_at']);
        });

        return true;
    }

    public function upgrade(Company $company, string $id): bool
    {
        $installed = $this->catalog->installed();
        $module = $installed[$id] ?? null;
        if ($module === null) {
            return false;
        }

        return $this->withCompanyLock($company, function () use ($company, $id, $installed, $module): bool {
            $states = $this->states($company);
            $state = $states[$id] ?? null;
            if ($state === null) {
                return false;
            }

            if ($state->version === $module['version']) {
                return true;
            }

            if (! in_array($state->version, $module['upgradeFrom'], true)) {
                throw new DomainException('La versión guardada no tiene una actualización aprobada.');
            }

            $this->assertDependencies($id, $installed, $states, $this->controls->tenantRows((int) $company->tenant_id));

            foreach ($installed as $dependent => $manifest) {
                if (isset($manifest['requires'][$id]) && (bool) ($states[$dependent]->active ?? false)
                    && ($manifest['requires'][$id] !== $module['version'] || $states[$dependent]->version !== $manifest['version'])) {
                    throw new DomainException('Desactiva primero el módulo dependiente '.$dependent.'.');
                }
            }

            DB::table('company_module_states')->where('company_id', $company->getKey())->where('module', $id)
                ->update(['version' => $module['version'], 'updated_at' => now()]);

            return true;
        });
    }

    public function available(Company $company, string $id): bool
    {
        foreach ($this->index($company)['modules'] as $module) {
            if ($module['id'] === $id) {
                return $module['active'];
            }
        }

        return false;
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $operation
     * @return TResult
     */
    public function withCompanyLock(Company $company, Closure $operation): mixed
    {
        return $this->controls->withTenantLock((int) $company->tenant_id, function () use ($company, $operation): mixed {
            Company::query()->whereKey($company->getKey())->where('tenant_id', $company->tenant_id)
                ->lockForUpdate()->firstOrFail();

            return $operation();
        });
    }

    /** @return array<string, stdClass> */
    private function states(Company $company): array
    {
        return DB::table('company_module_states')
            ->where('company_id', $company->getKey())
            ->get()->keyBy('module')->all();
    }

    /**
     * @param  array<string, ModuleManifest>  $modules
     * @param  array<string, stdClass>  $states
     * @param  array<string, stdClass>  $controls
     * @param  array<string, true>  $ancestors
     */
    private function assertDependencies(string $id, array $modules, array $states, array $controls, array $ancestors = []): void
    {
        if (isset($ancestors[$id])) {
            throw new DomainException('El catálogo contiene una dependencia circular en '.$id.'.');
        }

        $ancestors[$id] = true;
        $this->controls->assertEligible($modules[$id], $controls[$id] ?? null);

        foreach ($modules[$id]['requires'] as $dependency => $version) {
            if (($modules[$dependency]['version'] ?? null) !== $version) {
                throw new DomainException('Instala '.$dependency.' en la versión '.$version.'.');
            }

            $this->assertDependencies($dependency, $modules, $states, $controls, $ancestors);

            if (! $this->isActive($states[$dependency] ?? null, $version)) {
                throw new DomainException('Activa primero '.$dependency.' en la versión '.$version.'.');
            }
        }
    }

    private function isActive(?stdClass $state, string $version): bool
    {
        return $state !== null && (bool) $state->active && $state->version === $version;
    }
}
