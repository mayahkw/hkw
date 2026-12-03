<?php

namespace App\Http\Controllers;

use App\Core\CompanyModules;
use App\Core\ModuleControls;
use App\Models\Company;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use stdClass;

class ModuleExampleNoteController extends Controller
{
    private const MODULE = 'example-notes';

    public function show(Request $request, Tenant $tenant, Company $company, CompanyModules $modules, ModuleControls $controls): Response
    {
        Gate::authorize('view', $company);

        $note = $modules->withCompanyLock($company, function () use ($request, $company, $modules, $controls): ?stdClass {
            abort_unless($modules->available($company, self::MODULE), 404);
            abort_unless($controls->canUse($request->user(), $company, self::MODULE, 'view'), 403);

            return DB::table('example_module_notes')->where('company_id', $company->getKey())->first(['body', 'revision']);
        });

        return Inertia::render('Modules/ExampleNotes', [
            'companyName' => $company->name,
            'body' => $note->body ?? null,
            'revision' => isset($note->revision) ? (int) $note->revision : null,
            'updateUrl' => $controls->canUse($request->user(), $company, self::MODULE, 'edit')
                ? route('web.modules.example-notes.update', [$tenant, $company], absolute: false)
                : null,
            'modulesUrl' => route('web.companies.modules.show', [$tenant, $company], absolute: false),
            'message' => $request->session()->get('module_note_message'),
        ]);
    }

    public function update(Request $request, Tenant $tenant, Company $company, CompanyModules $modules, ModuleControls $controls): RedirectResponse
    {
        Gate::authorize('view', $company);

        $modules->withCompanyLock($company, function () use ($request, $company, $modules, $controls): void {
            abort_unless($modules->available($company, self::MODULE), 404);
            abort_unless($controls->canUse($request->user(), $company, self::MODULE, 'view')
                && $controls->canUse($request->user(), $company, self::MODULE, 'edit'), 403);

            $validated = $request->validate(['body' => ['required', 'string', 'max:4000']]);
            $now = now();
            $revision = (int) DB::table('example_module_notes')->where('company_id', $company->getKey())->value('revision') + 1;

            DB::table('example_module_notes')->upsert([[
                'company_id' => $company->getKey(),
                'body' => $validated['body'],
                'revision' => $revision,
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['company_id'], ['body', 'revision', 'updated_at']);
        });

        return redirect()->route('web.modules.example-notes.show', [$tenant, $company], 303)
            ->with('module_note_message', 'Nota guardada.');
    }
}
