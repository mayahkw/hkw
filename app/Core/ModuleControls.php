<?php

namespace App\Core;

use App\Models\Company;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\CompanyPolicy;
use Closure;
use DomainException;
use Illuminate\Support\Facades\DB;
use stdClass;

/** @phpstan-import-type ModuleManifest from ModuleCatalog */
class ModuleControls
{
    public function __construct(private ModuleCatalog $catalog, private CompanyPolicy $companies) {}

    public function isAdmin(Tenant $tenant, User $user): bool
    {
        return DB::table('tenant_module_admins')
            ->where('tenant_id', $tenant->getKey())->where('user_id', $user->getKey())->exists();
    }

    /** @return list<int> */
    public function adminTenantIds(User $user): array
    {
        return DB::table('tenant_module_admins')->where('user_id', $user->getKey())->pluck('tenant_id')->all();
    }

    public function setAdmin(Tenant $tenant, User $user, bool $allowed): void
    {
        $this->withTenantLock((int) $tenant->getKey(), function () use ($tenant, $user, $allowed): void {
            $keys = ['tenant_id' => $tenant->getKey(), 'user_id' => $user->getKey()];
            $admins = DB::table('tenant_module_admins');

            if ($allowed) {
                $admins->insertOrIgnore($keys);
            } else {
                $admins->where($keys)->delete();
            }
        });
    }

    /** @return list<array{id: string, name: string, allowed: bool, licenseRequired: bool, licensedThrough: ?string}> */
    public function index(Tenant $tenant): array
    {
        $rows = $this->tenantRows((int) $tenant->getKey());

        return array_values(array_map(fn (array $module): array => [
            'id' => $module['id'],
            'name' => $module['name'],
            'allowed' => (bool) ($rows[$module['id']]->allowed ?? true),
            'licenseRequired' => $module['licenseRequired'],
            'licensedThrough' => $rows[$module['id']]->licensed_through ?? null,
        ], $this->catalog->installed()));
    }

    public function setAllowed(Tenant $tenant, User $actor, string $id, bool $allowed): bool
    {
        if (! isset($this->catalog->installed()[$id])) {
            return false;
        }

        $this->withTenantLock((int) $tenant->getKey(), function () use ($tenant, $actor, $id, $allowed): void {
            abort_unless($this->isAdmin($tenant, $actor), 404);

            DB::table('tenant_module_controls')->upsert([[
                'tenant_id' => $tenant->getKey(), 'module' => $id, 'allowed' => $allowed,
            ]], ['tenant_id', 'module'], ['allowed']);
        });

        return true;
    }

    public function setLicense(Tenant $tenant, string $id, ?string $through): bool
    {
        $module = $this->catalog->installed()[$id] ?? null;
        if (! ($module['licenseRequired'] ?? false)) {
            return false;
        }

        $this->withTenantLock((int) $tenant->getKey(), function () use ($tenant, $id, $through): void {
            DB::table('tenant_module_controls')->upsert([[
                'tenant_id' => $tenant->getKey(), 'module' => $id, 'licensed_through' => $through,
            ]], ['tenant_id', 'module'], ['licensed_through']);
        });

        return true;
    }

    public function setFeature(Tenant $tenant, User $actor, Company $company, int $userId, string $id, string $feature, ?bool $allowed): bool
    {
        if (! isset($this->catalog->installed()[$id]['features'][$feature])) {
            return false;
        }

        return $this->withTenantLock((int) $tenant->getKey(), function () use ($tenant, $actor, $company, $userId, $id, $feature, $allowed): bool {
            abort_unless($this->isAdmin($tenant, $actor) && (int) $company->tenant_id === (int) $tenant->getKey(), 404);

            $membership = DB::table('company_user')
                ->where('company_id', $company->getKey())->where('user_id', $userId)->lockForUpdate()->first();

            if ($membership === null || OrganizationRole::tryFrom($membership->role) === null) {
                return false;
            }

            $keys = ['company_id' => $company->getKey(), 'user_id' => $userId, 'module' => $id, 'feature' => $feature];
            $grants = DB::table('company_module_permissions');

            if ($allowed === null) {
                $grants->where($keys)->delete();
            } else {
                $grants->upsert([[...$keys, 'allowed' => $allowed]], array_keys($keys), ['allowed']);
            }

            return true;
        });
    }

    /** @param ModuleManifest|null $manifest */
    public function canUse(User $user, Company $company, string $id, string $feature, ?array $manifest = null): bool
    {
        $manifest ??= $this->catalog->installed()[$id] ?? null;
        $roles = $manifest['features'][$feature] ?? null;
        $role = $this->companies->role($user, $company);

        if ($roles === null || $role === null) {
            return false;
        }

        $override = DB::table('company_module_permissions')
            ->where(['company_id' => $company->getKey(), 'user_id' => $user->getKey(), 'module' => $id, 'feature' => $feature])
            ->value('allowed');

        return $override === null ? in_array($role->value, $roles, true) : (bool) $override;
    }

    /** @return list<array{module: string, name: string, feature: string, override: ?bool}> */
    public function featureRules(Company $company, User $member): array
    {
        $overrides = DB::table('company_module_permissions')
            ->where(['company_id' => $company->getKey(), 'user_id' => $member->getKey()])
            ->get()->groupBy('module');
        $rules = [];

        foreach ($this->catalog->installed() as $module) {
            $assigned = ($overrides[$module['id']] ?? collect())->keyBy('feature');

            foreach (array_keys($module['features']) as $feature) {
                $rules[] = [
                    'module' => $module['id'], 'name' => $module['name'], 'feature' => $feature,
                    'override' => isset($assigned[$feature]) ? (bool) $assigned[$feature]->allowed : null,
                ];
            }
        }

        return $rules;
    }

    /** @return array<string, stdClass> */
    public function tenantRows(int $tenantId): array
    {
        return DB::table('tenant_module_controls')->where('tenant_id', $tenantId)->get()->keyBy('module')->all();
    }

    /** @param ModuleManifest $module */
    public function assertEligible(array $module, ?stdClass $control): void
    {
        if (! (bool) ($control->allowed ?? true)) {
            throw new DomainException('El cliente ha bloqueado el módulo '.$module['id'].'.');
        }

        if ($module['licenseRequired'] && ($control->licensed_through ?? '') < now('UTC')->toDateString()) {
            throw new DomainException('El módulo '.$module['id'].' requiere una licencia vigente.');
        }

        $required = array_unique($module['migrations']);
        if ($required !== [] && DB::table(config('database.migrations.table', 'migrations'))
            ->whereIn('migration', $required)->distinct()->count('migration') !== count($required)) {
            throw new DomainException('Faltan migraciones de la versión instalada de '.$module['id'].'.');
        }
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $operation
     * @return TResult
     */
    public function withTenantLock(int $tenantId, Closure $operation): mixed
    {
        return DB::transaction(function () use ($tenantId, $operation): mixed {
            Tenant::query()->whereKey($tenantId)->lockForUpdate()->firstOrFail();

            return $operation();
        }, attempts: 3);
    }
}
