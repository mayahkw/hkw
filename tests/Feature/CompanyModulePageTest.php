<?php

namespace Tests\Feature;

use App\Core\OrganizationRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CompanyModulePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_can_reopen_the_saved_note_after_deactivating_and_reactivating_the_module(): void
    {
        $company = Company::factory()->create();
        $this->withoutVite()->actingAs($this->member($company, OrganizationRole::Manager), 'web');
        $dashboard = $this->moduleUrl('web.companies.modules.show', $company);
        $activation = $this->moduleUrl('web.companies.modules.update', $company, 'example-notes');
        $notes = $this->moduleUrl('web.modules.example-notes.show', $company);
        $body = "Nota de prueba: conservar el contenido.\nSegunda línea.";

        $this->get($dashboard)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Modules/Manage')->where('modules.0.active', false)->has('menu', 0));
        $this->get($notes)->assertNotFound();
        $this->put($activation, ['active' => true])->assertRedirect($dashboard);
        $this->get($dashboard)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('modules.0.active', true)
            ->where('menu.0.url', parse_url($notes, PHP_URL_PATH)));

        $this->put($this->moduleUrl('web.modules.example-notes.update', $company), ['body' => $body])
            ->assertRedirect($notes)->assertSessionHas('module_note_message', 'Nota guardada.');
        $this->put($activation, ['active' => false])->assertRedirect($dashboard);

        $this->get($dashboard)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('modules.0.active', false)->has('menu', 0));
        $this->get($notes)->assertNotFound();
        $this->put($notes, ['body' => 'Cambio mientras está inactivo'])->assertNotFound();
        $this->assertDatabaseHas('example_module_notes', ['company_id' => $company->id, 'body' => $body]);

        $this->put($activation, ['active' => true])->assertRedirect($dashboard);

        $this->get($notes)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Modules/ExampleNotes')->where('body', $body));
        $this->assertDatabaseCount('example_module_notes', 1);
    }

    public function test_the_company_picker_requires_a_session_and_only_lists_assigned_companies(): void
    {
        $assigned = Company::factory()->create(['name' => 'Empresa asignada']);
        Company::factory()->create(['name' => 'Empresa ajena']);
        $picker = route('web.modules.index');

        $this->get($picker)->assertRedirect(route('login'));

        $this->withoutVite()->actingAs($this->member($assigned, OrganizationRole::Viewer), 'web')
            ->get($picker)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Modules/Companies')
            ->has('companies', 1)
            ->where('companies.0.name', 'Empresa asignada'));
    }

    public function test_a_reader_can_view_the_note_but_cannot_edit_it_or_change_activation(): void
    {
        $company = Company::factory()->create();
        $manager = $this->member($company, OrganizationRole::Manager);
        $reader = $this->member($company, OrganizationRole::Viewer);
        $activation = $this->moduleUrl('web.companies.modules.update', $company, 'example-notes');
        $notes = $this->moduleUrl('web.modules.example-notes.show', $company);
        $this->withoutVite()->actingAs($manager, 'web');
        $this->put($activation, ['active' => true])->assertRedirect();
        $this->put($notes, ['body' => 'Visible para el lector'])->assertRedirect();
        $this->actingAs($reader, 'web');

        $this->get($notes)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('body', 'Visible para el lector')->where('updateUrl', null));
        $this->get($this->moduleUrl('web.companies.modules.show', $company))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('modules.0.updateUrl', null));
        $this->put($notes, ['body' => 'Cambio indebido'])->assertForbidden();
        $this->put($activation, ['active' => false])->assertForbidden();

        $this->assertDatabaseHas('example_module_notes', ['company_id' => $company->id, 'body' => 'Visible para el lector']);
    }

    public function test_activations_and_notes_are_scoped_to_the_company_and_validated(): void
    {
        $north = Company::factory()->create();
        $south = Company::factory()->create();
        $northManager = $this->member($north, OrganizationRole::Manager);
        $southManager = $this->member($south, OrganizationRole::Manager);
        $northNotes = $this->moduleUrl('web.modules.example-notes.show', $north);
        $southNotes = $this->moduleUrl('web.modules.example-notes.show', $south);

        $this->withoutVite()->actingAs($northManager, 'web');
        $this->put($this->moduleUrl('web.companies.modules.update', $north, 'example-notes'), ['active' => true])->assertRedirect();
        $this->from($northNotes)->put($northNotes, ['body' => str_repeat('a', 4001)])
            ->assertRedirect($northNotes)->assertSessionHasErrors('body');
        $this->put($northNotes, ['body' => 'Dato privado del norte'])->assertRedirect();
        $this->get($southNotes)->assertNotFound();
        $this->put($southNotes, ['body' => 'Cambio ajeno'])->assertNotFound();

        $this->actingAs($southManager, 'web');
        $this->get($northNotes)->assertNotFound();
        $this->put($this->moduleUrl('web.companies.modules.update', $south, 'example-notes'), ['active' => true])->assertRedirect();
        $this->get($southNotes)->assertOk()->assertInertia(fn (Assert $page) => $page->where('body', null));

        $this->assertDatabaseCount('example_module_notes', 1);
    }

    private function member(Company $company, OrganizationRole $role): User
    {
        $user = User::factory()->create();
        $company->users()->attach($user, ['role' => $role->value]);

        return $user;
    }

    private function moduleUrl(string $name, Company $company, ?string $module = null): string
    {
        return route($name, ['tenant' => $company->tenant_id, 'company' => $company->id, ...($module === null ? [] : ['module' => $module])]);
    }
}
