<?php

namespace App\Console\Commands;

use App\Core\CompanyModules;
use App\Models\Company;
use DomainException;
use Illuminate\Console\Command;

class UpgradeCompanyModule extends Command
{
    protected $signature = 'hkw:module-upgrade {company : Company ID} {module : Installed module ID}';

    protected $description = 'Update the registered company module version after deployment migrations';

    public function handle(CompanyModules $modules): int
    {
        $id = filter_var($this->argument('company'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $company = $id === false ? null : Company::query()->find($id);

        try {
            if ($company === null || ! $modules->upgrade($company, (string) $this->argument('module'))) {
                $this->error('La empresa, el módulo instalado o su estado de activación no existen.');

                return self::FAILURE;
            }
        } catch (DomainException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('La versión del módulo coincide con el despliegue.');

        return self::SUCCESS;
    }
}
