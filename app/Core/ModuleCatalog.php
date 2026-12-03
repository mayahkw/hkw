<?php

namespace App\Core;

use Illuminate\Support\Facades\File;
use JsonException;
use stdClass;
use UnexpectedValueException;

/**
 * @phpstan-type MenuEntry array{label: string, route: string, feature: ?string}
 * @phpstan-type ModuleManifest array{id: string, name: string, version: string, requires: array<string, string>, menu: list<MenuEntry>, features: array<string, list<string>>, licenseRequired: bool, migrations: list<string>, upgradeFrom: list<string>}
 */
class ModuleCatalog
{
    /** @return array<string, ModuleManifest> */
    public function installed(): array
    {
        $modules = [];
        $root = config('app.module_manifest_root', base_path('modules'));

        foreach (File::directories($root) as $directory) {
            $path = $directory.'/hkw-module.json';

            if (! File::isFile($path)) {
                continue;
            }

            $module = $this->read($path);

            if (isset($modules[$module['id']])) {
                throw new UnexpectedValueException('Duplicate module ID: '.$module['id']);
            }

            $modules[$module['id']] = $module;
        }

        ksort($modules);

        return $modules;
    }

    /** @return ModuleManifest */
    private function read(string $path): array
    {
        try {
            $manifest = json_decode(File::get($path), flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('Invalid JSON in module manifest: '.basename(dirname($path)), previous: $exception);
        }

        if (! $manifest instanceof stdClass
            || ! $this->validId($manifest->id ?? null)
            || ! $this->validLabel($manifest->name ?? null)
            || ! $this->validVersion($manifest->version ?? null)
            || ! ($manifest->requires ?? new stdClass) instanceof stdClass
            || ! is_array($manifest->menu ?? [])
            || ! ($manifest->features ?? new stdClass) instanceof stdClass
            || ! is_bool($manifest->licenseRequired ?? false)
            || ! is_array($manifest->migrations ?? [])
            || ! is_array($manifest->upgradeFrom ?? [])) {
            throw new UnexpectedValueException('Invalid module manifest: '.basename(dirname($path)));
        }

        $requires = (array) ($manifest->requires ?? new stdClass);

        foreach ($requires as $id => $version) {
            if (! $this->validId($id) || ! $this->validVersion($version)) {
                throw new UnexpectedValueException('Invalid dependency of module '.$manifest->id);
            }
        }

        $features = (array) ($manifest->features ?? new stdClass);
        $roles = array_column(OrganizationRole::cases(), 'value');
        foreach ($features as $key => $defaults) {
            if (! $this->validId($key) || ! is_array($defaults)
                || array_any($defaults, fn (mixed $role): bool => ! in_array($role, $roles, true))) {
                throw new UnexpectedValueException('Invalid feature of module '.$manifest->id);
            }
        }

        $migrations = $manifest->migrations ?? [];
        foreach ($migrations as $migration) {
            if (! is_string($migration) || strlen($migration) > 255
                || preg_match('/\A[0-9]{4}_[0-9]{2}_[0-9]{2}_[0-9]{6}_[a-z0-9_]+\z/', $migration) !== 1) {
                throw new UnexpectedValueException('Invalid migration of module '.$manifest->id);
            }
        }

        $upgradeFrom = $manifest->upgradeFrom ?? [];
        foreach ($upgradeFrom as $version) {
            if (! $this->validVersion($version) || ! version_compare($version, $manifest->version, '<')) {
                throw new UnexpectedValueException('Invalid upgrade source of module '.$manifest->id);
            }
        }

        $menu = [];

        foreach ($manifest->menu ?? [] as $entry) {
            if (! $entry instanceof stdClass || ! $this->validLabel($entry->label ?? null)
                || ! is_string($entry->route ?? null) || preg_match('/\A[a-z][a-z0-9._-]{0,127}\z/', $entry->route) !== 1
                || (isset($entry->feature) && (! is_string($entry->feature) || ! isset($features[$entry->feature])))) {
                throw new UnexpectedValueException('Invalid menu entry of module '.$manifest->id);
            }

            $menu[] = ['label' => $entry->label, 'route' => $entry->route, 'feature' => $entry->feature ?? null];
        }

        return [
            'id' => $manifest->id,
            'name' => trim($manifest->name),
            'version' => $manifest->version,
            'requires' => $requires,
            'menu' => $menu,
            'features' => $features,
            'licenseRequired' => $manifest->licenseRequired ?? false,
            'migrations' => $migrations,
            'upgradeFrom' => $upgradeFrom,
        ];
    }

    private function validId(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[a-z][a-z0-9-]{0,63}\z/', $value) === 1;
    }

    private function validLabel(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '' && mb_strlen($value) <= 120;
    }

    private function validVersion(mixed $value): bool
    {
        return is_string($value) && strlen($value) <= 40
            && preg_match('/\A(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\z/', $value) === 1;
    }
}
