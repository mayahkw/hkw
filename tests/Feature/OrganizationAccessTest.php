<?php

namespace Tests\Feature;

use App\Core\OrganizationRole;
use App\Jobs\RenameBranch;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_without_a_session_even_without_a_json_accept_header(): void
    {
        $branch = Branch::factory()->create();

        $this->get($this->branchUrl($branch))->assertUnauthorized();
    }

    public function test_returns_404_for_records_of_another_tenant_in_both_directions(): void
    {
        $north = Branch::factory()->create(['name' => 'Norte']);
        $south = Branch::factory()->create(['name' => 'Sur']);
        $northUser = $this->member($north, OrganizationRole::Manager);
        $southUser = $this->member($south, OrganizationRole::Manager);

        $this->actingAs($northUser);
        $this->getJson($this->branchUrl($north))->assertOk()
            ->assertExactJson(['data' => ['id' => $north->id, 'name' => 'Norte']]);
        $this->getJson(route('api.v1.tenants.show', $south->company->tenant_id))->assertNotFound();
        $this->getJson(route('api.v1.companies.show', [$south->company->tenant_id, $south->company_id]))
            ->assertNotFound();
        $this->getJson($this->branchUrl($south))->assertNotFound();
        $this->patchJson($this->branchUrl($south), ['name' => 'Cambio ajeno'])->assertNotFound();

        $this->actingAs($southUser);
        $this->getJson($this->branchUrl($north))->assertNotFound();
        $this->getJson($this->branchUrl($south))->assertOk();
        $this->assertDatabaseHas('branches', ['id' => $south->id, 'name' => 'Sur']);
    }

    public function test_a_company_membership_only_exposes_its_company_and_explicitly_assigned_branches(): void
    {
        $branch = Branch::factory()->create();
        $sameCompany = Branch::factory()->for($branch->company)->create();
        $sameTenant = Company::factory()->for($branch->company->tenant)->create();
        $user = $this->member($branch, OrganizationRole::Viewer);

        $this->actingAs($user);
        $this->getJson(route('api.v1.tenants.show', $sameTenant->tenant_id))->assertOk();
        $this->getJson(route('api.v1.companies.show', [$sameTenant->tenant_id, $branch->company_id]))->assertOk();
        $this->getJson(route('api.v1.companies.show', [$sameTenant->tenant_id, $sameTenant->id]))->assertNotFound();
        $this->getJson($this->branchUrl($sameCompany))->assertNotFound();
        $this->getJson($this->branchUrl($branch))->assertOk();
    }

    public function test_returns_404_when_parent_ids_are_mixed_even_for_a_member_of_both_tenants(): void
    {
        $north = Branch::factory()->create();
        $south = Branch::factory()->create();
        $user = $this->member($north, OrganizationRole::Manager);
        $south->company->users()->attach($user, ['role' => OrganizationRole::Manager->value]);
        $south->users()->attach($user, ['company_id' => $south->company_id]);

        $this->actingAs($user);
        $this->getJson(route('api.v1.branches.show', [$north->company->tenant_id, $north->company_id, $south->id]))
            ->assertNotFound();
        $this->getJson(route('api.v1.companies.show', [$north->company->tenant_id, $south->company_id]))
            ->assertNotFound();
    }

    public function test_returns_404_to_users_without_membership_or_with_an_unknown_role(): void
    {
        $branch = Branch::factory()->create();
        $user = User::factory()->create();
        $tenantUrl = route('api.v1.tenants.show', $branch->company->tenant_id);

        $this->actingAs($user)->getJson($tenantUrl)->assertNotFound();

        $branch->company->users()->attach($user, ['role' => 'MANAGER']);
        $branch->users()->attach($user, ['company_id' => $branch->company_id]);

        $this->getJson($tenantUrl)->assertNotFound();
        $this->patchJson($this->branchUrl($branch), ['name' => 'Cambio'])->assertNotFound();
    }

    public function test_returns_403_when_a_viewer_attempts_to_rename_an_assigned_branch(): void
    {
        $branch = Branch::factory()->create();
        $user = $this->member($branch, OrganizationRole::Viewer);

        $this->actingAs($user)->patchJson($this->branchUrl($branch), ['name' => 'Cambio'])->assertForbidden();

        $this->assertDatabaseHas('branches', ['id' => $branch->id, 'name' => $branch->name]);
    }

    public function test_a_manager_can_rename_an_assigned_branch_and_cannot_reassign_it(): void
    {
        $branch = Branch::factory()->create();
        $other = Company::factory()->create();
        $user = $this->member($branch, OrganizationRole::Manager);

        $this->actingAs($user)->patchJson($this->branchUrl($branch), [
            'name' => 'Sucursal renovada',
            'company_id' => $other->id,
        ])->assertOk()->assertExactJson(['data' => ['id' => $branch->id, 'name' => 'Sucursal renovada']]);

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'company_id' => $branch->company_id,
            'name' => 'Sucursal renovada',
        ]);
    }

    public function test_returns_422_for_invalid_branch_names(): void
    {
        $branch = Branch::factory()->create();
        $user = $this->member($branch, OrganizationRole::Manager);

        $this->actingAs($user)->patchJson($this->branchUrl($branch), ['name' => str_repeat('a', 256)])
            ->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertDatabaseHas('branches', ['id' => $branch->id, 'name' => $branch->name]);
    }

    public function test_the_job_checks_membership_again_after_it_is_revoked(): void
    {
        $branch = Branch::factory()->create();
        $user = $this->member($branch, OrganizationRole::Manager);
        $job = new RenameBranch($user->id, $branch->company->tenant_id, $branch->company_id, $branch->id, 'Cambio');
        $branch->company->users()->detach($user);

        $this->expectException(AuthorizationException::class);

        try {
            $job->handle();
        } finally {
            $this->assertDatabaseHas('branches', ['id' => $branch->id, 'name' => $branch->name]);
            $this->assertDatabaseMissing('branch_user', ['branch_id' => $branch->id, 'user_id' => $user->id]);
        }
    }

    public function test_the_job_refuses_mismatched_tenant_and_company_ids(): void
    {
        $branch = Branch::factory()->create();
        $other = Company::factory()->create();
        $user = $this->member($branch, OrganizationRole::Manager);

        $this->expectException(ModelNotFoundException::class);

        (new RenameBranch($user->id, $other->tenant_id, $branch->company_id, $branch->id, 'Cambio'))->handle();
    }

    public function test_the_database_rejects_branch_grants_for_the_wrong_company(): void
    {
        $north = Branch::factory()->create();
        $south = Branch::factory()->create();
        $user = $this->member($north, OrganizationRole::Manager);

        $this->expectException(QueryException::class);

        $south->users()->attach($user, ['company_id' => $north->company_id]);
    }

    private function member(Branch $branch, OrganizationRole $role): User
    {
        $user = User::factory()->create();
        $branch->company->users()->attach($user, ['role' => $role->value]);
        $branch->users()->attach($user, ['company_id' => $branch->company_id]);

        return $user;
    }

    private function branchUrl(Branch $branch): string
    {
        return route('api.v1.branches.show', [$branch->company->tenant_id, $branch->company_id, $branch->id]);
    }
}
