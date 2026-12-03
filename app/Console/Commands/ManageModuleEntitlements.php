<?php

namespace App\Console\Commands;

use App\Core\ModuleControls;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;

class ManageModuleEntitlements extends Command
{
    protected $signature = 'hkw:module-control
        {action : grant-admin, revoke-admin, license or revoke-license}
        {tenant : Tenant ID}
        {target : User ID or module ID}
        {--through= : Last valid day of the license in UTC (YYYY-MM-DD)}';

    protected $description = 'Manage tenant module administrators and licenses';

    public function handle(ModuleControls $controls): int
    {
        $tenant = $this->findTenant();
        $target = (string) $this->argument('target');
        $action = (string) $this->argument('action');
        $through = $this->option('through');

        if ($tenant === null) {
            $this->error('El cliente no existe.');

            return self::FAILURE;
        }

        if (in_array($action, ['grant-admin', 'revoke-admin'], true)) {
            $user = $this->validId($target) ? User::query()->find($target) : null;
            if ($user === null || $through !== null) {
                $this->error('Indica un usuario existente y omite --through.');

                return self::FAILURE;
            }

            $controls->setAdmin($tenant, $user, $action === 'grant-admin');
        } elseif (in_array($action, ['license', 'revoke-license'], true)) {
            if (($action === 'license' && ! $this->validLicenseDate($through))
                || ($action === 'revoke-license' && $through !== null)) {
                $this->error('Usa --through=AAAA-MM-DD con una fecha vigente para emitir una licencia.');

                return self::FAILURE;
            }

            if (! $controls->setLicense($tenant, $target, $through)) {
                $this->error('El módulo indicado no existe o no requiere licencia.');

                return self::FAILURE;
            }
        } else {
            $this->error('Acción de control desconocida.');

            return self::FAILURE;
        }

        $this->info('Control de módulos actualizado.');

        return self::SUCCESS;
    }

    private function findTenant(): ?Tenant
    {
        $id = (string) $this->argument('tenant');

        return $this->validId($id) ? Tenant::query()->find($id) : null;
    }

    private function validId(string $id): bool
    {
        return filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    private function validLicenseDate(mixed $date): bool
    {
        return is_string($date)
            && preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            && $date >= now('UTC')->toDateString();
    }
}
