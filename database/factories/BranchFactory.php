<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Branch> */
class BranchFactory extends Factory
{
    /** @return array{name: string, company_id: Factory<Company>} */
    public function definition(): array
    {
        return ['name' => fake()->city(), 'company_id' => Company::factory()];
    }
}
