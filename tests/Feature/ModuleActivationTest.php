<?php

namespace Tests\Feature;

use App\Core\OrganizationRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModuleActivationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $root = Storage::disk('local')->path('modules');
        File::makeDirectory($root);
        config(['app.module_manifest_root' => $root]);
    }

    public function test_a_manager_can_disable_and_reenable_a_module_for_only_one_company(): void
    {
        $this->manifest('example', '1.0.0');
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->for($company->tenant)->create();
        $manager = $this->member($company, OrganizationRole::Manager);
        $otherCompany->users()->attach($manager, ['role' => OrganizationRole::Manager->value]);
        $this->actingAs($manager);

        $this->getJson($this->url($company))->assertOk()->assertJsonPath('data.modules.0.active', false);
        $this->putJson($this->url($company, 'example'), ['active' => true])->assertOk();
        $this->putJson($this->url($company, 'example'), ['active' => true])->assertOk();
        $this->getJson($this->url($company))->assertOk()->assertJsonPath('data.menu.0.module', 'example');
        $this->getJson($this->url($otherCompany))->assertOk()->assertJsonPath('data.menu', []);
        $this->putJson($this->url($company, 'example'), ['active' => false])->assertOk();

        $this->assertDatabaseHas('company_module_states', [
            'company_id' => $company->id, 'module' => 'example', 'version' => '1.0.0', 'active' => false,
        ]);
        $this->getJson($this->url($company))->assertOk()->assertJsonPath('data.menu', []);
        $this->putJson($this->url($company, 'example'), ['active' => true])->assertOk();
        $this->assertDatabaseCount('company_module_states', 1);
        $this->assertModelExists($company);
    }

    public function test_dependencies_must_be_active_in_the_same_company_and_cannot_be_disabled_first(): void
    {
        $this->manifest('base', '1.0.0');
        $this->manifest('extension', '2.0.0', ['base' => '1.0.0']);
        $company = Company::factory()->create();
        $other = Company::factory()->create();
        $manager = $this->member($company, OrganizationRole::Manager);
        $other->users()->attach($manager, ['role' => OrganizationRole::Manager->value]);
        $this->actingAs($manager);

        $this->putJson($this->url($other, 'base'), ['active' => true])->assertOk();
        $this->putJson($this->url($company, 'extension'), ['active' => true])->assertConflict();
        $this->putJson($this->url($company, 'base'), ['active' => true])->assertOk();
        $this->putJson($this->url($company, 'extension'), ['active' => true])->assertOk();
        $this->putJson($this->url($company, 'base'), ['active' => false])->assertConflict();
        $this->getJson($this->url($company))->assertOk()->assertJsonCount(2, 'data.menu');

        $this->putJson($this->url($company, 'extension'), ['active' => false])->assertOk();
        $this->putJson($this->url($company, 'base'), ['active' => false])->assertOk();
        $this->getJson($this->url($company))->assertOk()->assertJsonPath('data.menu', []);
    }

    public function test_missing_incompatible_and_circular_dependencies_are_rejected_without_writes(): void
    {
        $this->manifest('base', '2.0.0');
        $this->manifest('bad-version', '1.0.0', ['base' => '1.0.0']);
        $this->manifest('missing-dependency', '1.0.0', ['missing' => '1.0.0']);
        $this->manifest('cycle-a', '1.0.0', ['cycle-b' => '1.0.0']);
        $this->manifest('cycle-b', '1.0.0', ['cycle-a' => '1.0.0']);
        $company = Company::factory()->create();
        $this->actingAs($this->member($company, OrganizationRole::Manager));

        foreach (['bad-version', 'missing-dependency', 'cycle-a'] as $module) {
            $this->putJson($this->url($company, $module), ['active' => true])->assertConflict();
        }

        $this->assertDatabaseCount('company_module_states', 0);
    }

    public function test_a_deployed_version_change_hides_the_menu_and_cannot_silently_reactivate_the_module(): void
    {
        $this->manifest('example', '1.0.0');
        $company = Company::factory()->create();
        $this->actingAs($this->member($company, OrganizationRole::Manager));
        $this->putJson($this->url($company, 'example'), ['active' => true])->assertOk();

        $this->manifest('example', '2.0.0');

        $this->getJson($this->url($company))->assertOk()
            ->assertJsonPath('data.modules.0.active', false)
            ->assertJsonPath('data.modules.0.enabled', true)
            ->assertJsonPath('data.menu', []);
        $this->putJson($this->url($company, 'example'), ['active' => true])->assertConflict();
        $this->putJson($this->url($company, 'example'), ['active' => false])->assertOk();
        $this->assertSame('1.0.0', DB::table('company_module_states')->value('version'));
    }

    public function test_only_company_managers_can_change_activation_and_a_membership_does_not_cross_tenants(): void
    {
        $this->manifest('example', '1.0.0');
        $company = Company::factory()->create();
        $other = Company::factory()->create();

        $this->putJson($this->url($company, 'example'), ['active' => true])->assertUnauthorized();
        $this->actingAs($this->member($company, OrganizationRole::Viewer));
        $this->getJson($this->url($company))->assertOk();
        $this->putJson($this->url($company, 'example'), ['active' => true])->assertForbidden();
        $this->getJson($this->url($other))->assertNotFound();
        $this->putJson($this->url($other, 'example'), ['active' => true])->assertNotFound();

        $this->assertDatabaseCount('company_module_states', 0);
    }

    public function test_unknown_modules_and_invalid_activation_payloads_are_refused(): void
    {
        $this->manifest('example', '1.0.0');
        $company = Company::factory()->create();
        $this->actingAs($this->member($company, OrganizationRole::Manager));

        $this->putJson($this->url($company, 'missing'), ['active' => true])->assertNotFound();
        $this->putJson($this->url($company, 'example'), ['active' => 'maybe'])
            ->assertUnprocessable()->assertJsonValidationErrors('active');

        $this->assertDatabaseCount('company_module_states', 0);
    }

    /** @param array<string, string> $requires */
    private function manifest(string $id, string $version, array $requires = []): void
    {
        Storage::disk('local')->put('modules/'.$id.'/hkw-module.json', json_encode([
            'id' => $id,
            'name' => $id,
            'version' => $version,
            'requires' => (object) $requires,
            'menu' => [['label' => 'Demo', 'route' => 'modules.demo']],
        ], JSON_THROW_ON_ERROR));
    }

    private function member(Company $company, OrganizationRole $role): User
    {
        $user = User::factory()->create();
        $company->users()->attach($user, ['role' => $role->value]);

        return $user;
    }

    private function url(Company $company, ?string $module = null): string
    {
        return $module === null
            ? route('api.v1.companies.modules.index', [$company->tenant_id, $company->id])
            : route('api.v1.companies.modules.update', [$company->tenant_id, $company->id, $module]);
    }
}
