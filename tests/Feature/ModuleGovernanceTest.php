<?php

namespace Tests\Feature;

use App\Core\OrganizationRole;
use App\Models\Company;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\PendingCommand;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ModuleGovernanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_required_license_gates_activation_and_expiration_hides_dependents(): void
    {
        $this->travelTo(Carbon::parse('2030-04-10 12:00:00 UTC'));
        $this->fakeCatalog();
        $this->manifest('licensed', ['licenseRequired' => true]);
        $this->manifest('extension', ['requires' => ['licensed' => '1.0.0']]);
        $company = Company::factory()->create();
        $other = Company::factory()->create();
        $manager = $this->member($company, OrganizationRole::Manager);
        $other->users()->attach($manager, ['role' => OrganizationRole::Manager->value]);
        $this->signIn($manager);

        $this->activate($company, 'licensed')->assertConflict();
        $this->license($company->tenant, '2030-04-09')->assertFailed();
        $this->license($company->tenant, '2030-04-10')->assertSuccessful();
        $this->activate($other, 'licensed')->assertConflict();
        $this->activate($company, 'licensed')->assertOk();
        $this->activate($company, 'extension')->assertOk();
        $this->getJson($this->companyUrl($company))->assertJsonCount(2, 'data.menu');

        $this->travel(1)->day();
        $this->getJson($this->companyUrl($company))->assertJsonPath('data.menu', []);
        $this->assertDatabaseCount('company_module_states', 2);
        $this->license($company->tenant, '2030-04-12')->assertSuccessful();
        $this->getJson($this->companyUrl($company))->assertJsonCount(2, 'data.menu');
        $this->artisan('hkw:module-control', [
            'action' => 'revoke-license', 'tenant' => $company->tenant_id, 'target' => 'licensed',
        ])->assertSuccessful();
        $this->getJson($this->companyUrl($company))->assertJsonPath('data.menu', []);
    }

    public function test_tenant_administration_can_suspend_a_module_for_its_own_client_only(): void
    {
        $company = Company::factory()->create();
        $sameTenant = Company::factory()->for($company->tenant)->create();
        $other = Company::factory()->create();
        $manager = $this->member($company, OrganizationRole::Manager);
        foreach ([$sameTenant, $other] as $entry) {
            $entry->users()->attach($manager, ['role' => OrganizationRole::Manager->value]);
        }
        $admin = User::factory()->create();
        $this->grantAdmin($company->tenant, $admin);
        $control = route('web.tenants.module-controls.update', [$company->tenant_id, 'example-notes']);
        $panel = route('web.tenants.module-controls.show', $company->tenant_id);
        $foreign = route('api.v1.tenants.module-controls.update', [$other->tenant_id, 'example-notes']);
        $notes = route('web.modules.example-notes.show', [$company->tenant_id, $company->id]);

        $this->withoutVite()->signIn($manager);
        $this->get($panel)->assertNotFound();
        foreach ([$company, $sameTenant, $other] as $entry) {
            $this->activate($entry, 'example-notes')->assertOk();
        }
        $this->put($notes, ['body' => 'Nota con suspensión'])->assertRedirect();
        $this->signIn($admin);
        $this->get(route('web.modules.index'))->assertInertia(fn (Assert $page) => $page->has('administration', 1));
        $this->get($panel)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Modules/TenantControls')->where('modules.0.allowed', true));
        $this->putJson($foreign, ['allowed' => false])->assertNotFound();
        $this->put($control, ['allowed' => false, 'licensed_through' => '2099-01-01'])->assertRedirect($panel);
        $this->assertDatabaseHas('tenant_module_controls', [
            'tenant_id' => $company->tenant_id, 'module' => 'example-notes', 'allowed' => false, 'licensed_through' => null,
        ]);

        $this->signIn($manager);
        $this->get($notes)->assertNotFound();
        $this->getJson($this->companyUrl($sameTenant))->assertJsonPath('data.modules.0.active', false);
        $this->getJson($this->companyUrl($other))->assertJsonPath('data.modules.0.active', true);
        $this->assertDatabaseHas('example_module_notes', ['company_id' => $company->id, 'body' => 'Nota con suspensión']);

        $this->signIn($admin)->put($control, ['allowed' => true])->assertRedirect($panel);
        $this->signIn($manager)->get($notes)->assertOk();
        $this->artisan('hkw:module-control', [
            'action' => 'revoke-admin', 'tenant' => $company->tenant_id, 'target' => $admin->id,
        ])->assertSuccessful();
        $this->signIn($admin)->get($panel)->assertNotFound();
    }

    public function test_permissions_are_per_function_and_do_not_outlive_the_company_membership(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $manager = $this->member($company, OrganizationRole::Manager);
        $reader = $this->member($company, OrganizationRole::Viewer);
        $admin = User::factory()->create();
        $this->grantAdmin($company->tenant, $admin);
        $this->withoutVite()->signIn($manager);
        $this->activate($company, 'example-notes')->assertOk();
        $notes = route('web.modules.example-notes.show', [$company->tenant_id, $company->id]);

        $edit = $this->featureUrl($company, 'edit', $reader);
        $read = $this->featureUrl($company, 'view', $reader);
        $panel = route('web.tenants.module-permissions.show', [
            'tenant' => $company->tenant_id, 'company' => $company->id, 'member' => $reader->id,
        ]);
        $webEdit = route('web.tenants.module-permissions.update', [
            $company->tenant_id, $company->id, 'example-notes', 'edit', $reader->id,
        ]);
        $this->putJson($edit, ['allowed' => true])->assertNotFound();
        $this->get($panel)->assertNotFound();
        $this->signIn($admin);
        $this->putJson($this->featureUrl($otherCompany, 'edit', $reader), ['allowed' => true])->assertNotFound();
        $this->putJson($this->featureUrl($company, 'unknown', $reader), ['allowed' => true])->assertNotFound();
        $this->putJson($this->featureUrl($company, 'edit', $admin), ['allowed' => true])->assertNotFound();
        $this->get($panel)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Modules/FeaturePermissions')->where('selectedId', $reader->id)->where('rules.1.override', null));
        $this->put($webEdit, ['allowed' => true])->assertRedirect($panel);
        $this->get($panel)->assertInertia(fn (Assert $page) => $page->where('rules.1.override', true));

        $this->signIn($reader)->put($notes, ['body' => 'Nota concedida'])->assertRedirect();
        $this->signIn($admin)->putJson($read, ['allowed' => false])->assertOk();
        $this->signIn($reader);
        $this->get($notes)->assertForbidden();
        $this->put($notes, ['body' => 'No debe cambiar'])->assertForbidden();
        $this->getJson($this->companyUrl($company))->assertJsonPath('data.menu', []);
        $this->assertDatabaseHas('example_module_notes', ['company_id' => $company->id, 'body' => 'Nota concedida']);

        $this->signIn($admin)->putJson($read, ['allowed' => null])->assertOk();
        $this->signIn($reader)->get($notes)->assertOk();
        $company->users()->detach($reader);
        $this->assertDatabaseCount('company_module_permissions', 0);
        $this->get($notes)->assertNotFound();
    }

    public function test_the_example_upgrade_preserves_the_note_and_restores_access_to_the_new_version(): void
    {
        $company = Company::factory()->create();
        $other = Company::factory()->for($company->tenant)->create();
        $this->state($company, 'example-notes', '1.0.0');
        $this->state($other, 'example-notes', '1.0.0', false);
        DB::table('example_module_notes')->insert(['company_id' => $company->id, 'body' => 'Nota de la versión anterior']);
        $notes = route('web.modules.example-notes.show', [$company->tenant_id, $company->id]);
        $this->withoutVite()->signIn($this->member($company, OrganizationRole::Manager));

        $this->get($notes)->assertNotFound();
        $this->upgrade($company, 'example-notes')->assertSuccessful();
        $this->upgrade($company, 'example-notes')->assertSuccessful();

        $this->get($notes)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('body', 'Nota de la versión anterior')->where('revision', 1));
        $this->put($notes, ['body' => 'Nota revisada'])->assertRedirect();
        $this->assertDatabaseHas('example_module_notes', ['company_id' => $company->id, 'body' => 'Nota revisada', 'revision' => 2]);
        $this->assertDatabaseHas('company_module_states', ['company_id' => $company->id, 'version' => '1.1.0', 'active' => true]);
        $this->assertDatabaseHas('company_module_states', ['company_id' => $other->id, 'version' => '1.0.0', 'active' => false]);
        $this->upgrade($other, 'example-notes')->assertSuccessful();
        $this->assertDatabaseHas('company_module_states', ['company_id' => $other->id, 'version' => '1.1.0', 'active' => false]);
    }

    public function test_upgrades_refuse_missing_migrations_unknown_origins_and_incompatible_dependents(): void
    {
        $this->fakeCatalog();
        $this->manifest('pending', [
            'version' => '2.0.0', 'upgradeFrom' => ['1.0.0'], 'migrations' => ['2030_01_01_000000_pending_release'],
        ]);
        $this->manifest('base', ['version' => '2.0.0', 'upgradeFrom' => ['1.0.0']]);
        $this->manifest('extension', ['requires' => ['base' => '1.0.0']]);
        $company = Company::factory()->create();
        $this->state($company, 'pending', '1.0.0');
        $this->state($company, 'base', '1.0.0');
        $this->state($company, 'extension', '1.0.0');
        $unknown = Company::factory()->create();
        $this->state($unknown, 'base', '0.9.0');
        $this->signIn($this->member($company, OrganizationRole::Manager));

        $this->upgrade($company, 'pending')->expectsOutputToContain('Faltan migraciones')->assertFailed();
        $this->upgrade($unknown, 'base')->expectsOutputToContain('actualización aprobada')->assertFailed();
        $this->upgrade($company, 'base')->expectsOutputToContain('módulo dependiente')->assertFailed();
        $this->assertDatabaseHas('company_module_states', ['company_id' => $company->id, 'module' => 'base', 'version' => '1.0.0']);

        $this->putJson($this->companyUrl($company, 'extension'), ['active' => false])->assertOk();
        $this->upgrade($company, 'base')->assertSuccessful();
    }

    private function fakeCatalog(): void
    {
        Storage::fake('local')->makeDirectory('modules');
        config(['app.module_manifest_root' => Storage::disk('local')->path('modules')]);
    }

    /** @param array<string, mixed> $overrides */
    private function manifest(string $id, array $overrides): void
    {
        Storage::disk('local')->put('modules/'.$id.'/hkw-module.json', json_encode([
            'id' => $id, 'name' => $id, 'version' => '1.0.0',
            'menu' => [['label' => $id, 'route' => 'modules.demo']], ...$overrides,
        ], JSON_THROW_ON_ERROR));
    }

    private function grantAdmin(Tenant $tenant, User $user): void
    {
        $this->artisan('hkw:module-control', ['action' => 'grant-admin', 'tenant' => $tenant->id, 'target' => $user->id])
            ->assertSuccessful();
    }

    private function license(Tenant $tenant, string $date): PendingCommand
    {
        return $this->artisan('hkw:module-control', [
            'action' => 'license', 'tenant' => $tenant->id, 'target' => 'licensed', '--through' => $date,
        ]);
    }

    private function upgrade(Company $company, string $module): PendingCommand
    {
        return $this->artisan('hkw:module-upgrade', ['company' => $company->id, 'module' => $module]);
    }

    private function state(Company $company, string $module, string $version, bool $active = true): void
    {
        DB::table('company_module_states')->insert([
            'company_id' => $company->id, 'module' => $module, 'version' => $version, 'active' => $active,
        ]);
    }

    private function signIn(User $user): self
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($user, 'web');
    }

    private function member(Company $company, OrganizationRole $role): User
    {
        $user = User::factory()->create();
        $company->users()->attach($user, ['role' => $role->value]);

        return $user;
    }

    private function activate(Company $company, string $id): TestResponse
    {
        return $this->putJson($this->companyUrl($company, $id), ['active' => true]);
    }

    private function companyUrl(Company $company, ?string $id = null): string
    {
        return $id === null
            ? route('api.v1.companies.modules.index', [$company->tenant_id, $company->id])
            : route('api.v1.companies.modules.update', [$company->tenant_id, $company->id, $id]);
    }

    private function featureUrl(Company $company, string $feature, User $user): string
    {
        return route('api.v1.tenants.module-controls.features.update', [
            $company->tenant_id, $company->id, 'example-notes', $feature, $user->id,
        ]);
    }
}
