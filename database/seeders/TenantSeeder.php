<?php

namespace Database\Seeders;

use App\Core\OrganizationRole;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function (): void {
            foreach (['Norte', 'Sur'] as $region) {
                $tenant = Tenant::factory()->create(['name' => "Cliente ejemplo $region"]);
                $company = Company::factory()->for($tenant)->create(['name' => "Empresa ejemplo $region"]);
                $branch = Branch::factory()->for($company)->create(['name' => "Sucursal ejemplo $region"]);
                $user = User::factory()->create();

                $company->users()->attach($user, ['role' => OrganizationRole::Manager->value]);
                $branch->users()->attach($user, ['company_id' => $company->getKey()]);
            }
        });
    }
}
