<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Company> */
class CompanyFactory extends Factory
{
    /** @return array{name: string, tenant_id: Factory<Tenant>} */
    public function definition(): array
    {
        return ['name' => fake()->company(), 'tenant_id' => Tenant::factory()];
    }
}
