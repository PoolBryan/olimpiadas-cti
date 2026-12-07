<?php

namespace App\Services;

use App\Models\Security\Module;
use App\Models\Security\ProfilePermission;
use App\Models\Security\User;
use Illuminate\Support\Collection;

/**
 * Menú y permisos de un usuario a partir de su perfil.
 *
 * Reglas (las mismas del sidebar Blade):
 *  - Un módulo padre aparece si el perfil tiene algún permiso sobre él.
 *  - Sus hijos aparecen si el perfil tiene un permiso "listar" sobre el hijo.
 */
class MenuService
{
    private const ACTIONS = ['listar', 'crear', 'editar', 'eliminar'];

    /** @return Collection<int, ProfilePermission> */
    public function profilePermissions(User $user): Collection
    {
        return ProfilePermission::where('codprofile', $user->codprofile)
            ->with(['permission.module.children'])
            ->get()
            ->filter(fn ($pp) => $pp->permission && $pp->permission->module);
    }

    /**
     * Árbol del menú para el front Angular.
     *
     * @return array<int, array{codmodule:int, name:string, icon:?string, route:?string, path:?string, children:array}>
     */
    public function menu(User $user): array
    {
        $profilePermissions = $this->profilePermissions($user);

        $listable = $profilePermissions
            ->filter(fn ($pp) => preg_match('/list|listar|index/i', $pp->permission->name))
            ->pluck('permission.codmodule')
            ->unique()
            ->all();

        return $profilePermissions
            ->map(fn ($pp) => $pp->permission->module)
            ->filter(fn (Module $m) => $m->codmodule_parent === null && $m->visible !== false)
            ->unique('codmodule')
            ->sortBy(fn (Module $m) => $m->order ?? 999)
            ->map(function (Module $parent) use ($listable) {
                $children = $parent->children
                    ->filter(fn (Module $child) => $child->visible !== false && in_array($child->codmodule, $listable))
                    ->sortBy('order')
                    ->map(fn (Module $child) => $this->node($child))
                    ->values()
                    ->all();

                return $this->node($parent) + ['children' => $children];
            })
            ->filter(fn (array $node) => $node['route'] || $node['children'])
            ->values()
            ->all();
    }

    /**
     * Acciones permitidas por módulo, indexadas por prefijo de ruta.
     * Ej: ['school' => ['listar','crear','editar','eliminar'], 'note' => ['listar', ...]]
     *
     * @return array<string, string[]>
     */
    public function abilities(User $user): array
    {
        $abilities = [];

        foreach ($this->profilePermissions($user) as $pp) {
            $route = $pp->permission->module->route;
            if (!$route) {
                continue;
            }
            $prefix = explode('.', $route)[0];
            $name   = mb_strtolower($pp->permission->name);

            foreach (self::ACTIONS as $action) {
                if (str_contains($name, $action)) {
                    $abilities[$prefix][] = $action;
                }
            }
        }

        return array_map(fn ($a) => array_values(array_unique($a)), $abilities);
    }

    private function node(Module $module): array
    {
        return [
            'codmodule' => $module->codmodule,
            'name'      => $module->name_large ?? $module->name_short,
            'icon'      => $module->icon,
            'route'     => $module->route,
            // Ruta del front: 'school.list' → '/school', 'note.take' → '/note/take'
            'path'      => $module->route ? $this->pathFor($module->route) : null,
        ];
    }

    private function pathFor(string $route): string
    {
        [$prefix, $action] = array_pad(explode('.', $route, 2), 2, 'list');
        return $action === 'list' ? "/{$prefix}" : "/{$prefix}/{$action}";
    }
}
