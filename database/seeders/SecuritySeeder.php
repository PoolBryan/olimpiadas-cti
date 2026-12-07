<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsWithFixedIds;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Perfiles, módulos del menú y permisos.
 *
 * Convenciones que usan CheckModulePermission y MenuService:
 *  - Un módulo hoja tiene route '<prefijo>.list' (el prefijo es el primer
 *    segmento de la URL, ej. /school/... → 'school.list').
 *  - Sus permisos se llaman '<acción> <nombre>' con acción listar|crear|editar|eliminar.
 *  - Un módulo padre (sin ruta) tiene el permiso 'ver <nombre>' y se muestra
 *    si el perfil tiene acceso a alguno de sus hijos.
 *
 * Se puede volver a ejecutar sobre una base con datos
 * (php artisan db:seed --class=SecuritySeeder): los módulos hoja se
 * identifican por su ruta, así que renombrar o mover un módulo actualiza el
 * registro existente sin perder los permisos ya asignados. Los módulos que ya
 * no figuran en el menú se dan de baja (soft delete) junto con sus permisos.
 */
class SecuritySeeder extends Seeder
{
    use SeedsWithFixedIds;

    public const PROFILE_SUPERADMIN  = 1;
    public const PROFILE_DOCENTE     = 2;
    public const PROFILE_COORDINADOR = 3;

    private const CRUD = ['listar', 'crear', 'editar', 'eliminar'];

    /**
     * Estructura del menú, en el orden en que se muestra.
     * Padre: [nombre, icono, hijos[]] · Hijo: [nombre, icono, ruta]
     */
    private function menu(): array
    {
        return [
            ['Olimpiadas Escolares', 'deployed_code', [
                ['Resultados', 'leaderboard', 'result.list'],
                ['Becados', 'workspace_premium', 'scholarship_recipient.list'],
                ['Colegios por Olimpiada', 'domain_add', 'olympic_school.list'],
                ['Colegio', 'apartment', 'school.list'],
            ]],
            ['Olimpiadas Universitarias', 'deployed_code', [
                ['Resultados Universitarios', 'military_tech', 'university_result.list'],
                ['Universidad', 'account_balance', 'university.list'],
                ['Ciclos', 'timeline', 'cycle.list'],
                ['Carreras', 'work', 'career.list'],
            ]],
            ['Académico', 'school', [
                ['Asistencias', 'fact_check', 'assistance.list'],
                ['Matrículas', 'how_to_reg', 'enrollment.list'],
                ['Cursos', 'library_books', 'course.list'],
                ['Estudiantes', 'groups', 'student.list'],
                ['Módulos de curso', 'view_module', 'course_module.list'],
                ['Periodo', 'event', 'period.list'],
            ]],
            ['Reportes', 'analytics', [
                ['Asistencia General', 'event_available', 'assistance_report.list'],
                ['Notas General', 'summarize', 'note_report.list'],
            ]],
            ['Seguridad', 'settings', [
                ['Personas', 'person', 'person.list'],
                ['Roles', 'security', 'role.list'],
                ['Módulos', 'deployed_code', 'module.list'],
                ['Permisos', 'key', 'permission.list'],
                ['Permisos de Rol', 'admin_panel_settings', 'rolpermission.list'],
                ['Usuarios', 'manage_accounts', 'user.list'],
                ['Usuario por curso', 'assignment_ind', 'user_course.list'],
                ['Logs de Auditoría', 'history', 'audit_log.list'],
            ]],
            ['Operaciones', 'id_card', [
                ['Olimpiadas', 'emoji_events', 'olympic.list'],
            ]],
        ];
    }

    /**
     * Módulos que no salen en el menú pero necesitan permisos propios.
     * Se registran bajo un padre con visible = false.
     * Se abren desde botones de la pantalla de Asistencias.
     * Padre => [[nombre, icono, ruta], ...]
     */
    private function hiddenModules(): array
    {
        return [
            'Académico' => [
                ['Registro de notas', 'grading', 'note.take'],
                ['Generar informe', 'description', 'course_report.list'],
            ],
        ];
    }

    /**
     * Rutas (y acciones) de cada perfil distinto al superadmin.
     * El permiso 'ver' del módulo padre se agrega solo.
     */
    private function profileAccess(): array
    {
        $crud = self::CRUD;

        return [
            self::PROFILE_DOCENTE => [
                'assistance.list'        => ['listar', 'crear', 'editar'],
                'note.take'              => ['listar', 'crear', 'editar'],
                'assistance_report.list' => ['listar'],
                'note_report.list'       => ['listar'],
                'course_report.list'     => ['listar', 'crear'],
            ],
            self::PROFILE_COORDINADOR => [
                // Olimpiadas escolares
                'result.list' => $crud, 'scholarship_recipient.list' => $crud,
                'olympic_school.list' => $crud, 'school.list' => $crud,
                // Olimpiadas universitarias
                'university_result.list' => $crud, 'university.list' => $crud,
                'cycle.list' => $crud, 'career.list' => $crud,
                // Académico
                'assistance.list' => $crud, 'enrollment.list' => $crud, 'course.list' => $crud,
                'student.list' => $crud, 'course_module.list' => $crud, 'period.list' => $crud,
                'note.take' => $crud, 'course_report.list' => $crud, // ocultos en el menú
                // Reportes
                'assistance_report.list' => ['listar'], 'note_report.list' => ['listar'],
                // Seguridad (solo lo operativo)
                'person.list' => $crud, 'user_course.list' => $crud,
                // Operaciones
                'olympic.list' => $crud,
            ],
        ];
    }

    public function run(): void
    {
        $this->upsertWithIds('security.profile', 'codprofile', [
            ['codprofile' => self::PROFILE_SUPERADMIN, 'name_large' => 'Super Administrador', 'name_short' => 'suadmin'],
            ['codprofile' => self::PROFILE_DOCENTE, 'name_large' => 'Docente', 'name_short' => 'docente'],
            ['codprofile' => self::PROFILE_COORDINADOR, 'name_large' => 'Coordinador Académico', 'name_short' => 'coordinador'],
        ]);

        DB::transaction(function () {
            $permissionsByRoute = []; // ruta => [acción => codpermission]
            $viewPermissionByRoute = []; // ruta => codpermission 'ver <padre>'
            $allPermissionIds = [];
            $keptModules = [];

            $hidden = $this->hiddenModules();

            foreach ($this->menu() as $order => [$name, $icon, $children]) {
                $parentId = $this->upsertParent($name, $icon, $order + 1);
                $viewId = $this->upsertPermission($parentId, 'ver', $name);
                $keptModules[] = $parentId;
                $allPermissionIds[] = $viewId;

                $entries = array_merge(
                    array_map(fn ($c) => [...$c, true], $children),
                    array_map(fn ($c) => [...$c, false], $hidden[$name] ?? []),
                );

                foreach ($entries as $childOrder => [$childName, $childIcon, $childRoute, $visible]) {
                    $childId = $this->upsertChild($parentId, $childName, $childIcon, $childRoute, $childOrder + 1, $visible);
                    $keptModules[] = $childId;

                    foreach (self::CRUD as $action) {
                        $permissionsByRoute[$childRoute][$action] = $this->upsertPermission($childId, $action, $childName);
                    }
                    $viewPermissionByRoute[$childRoute] = $viewId;
                    $allPermissionIds = array_merge($allPermissionIds, array_values($permissionsByRoute[$childRoute]));
                }
            }

            $this->retireModulesNotIn($keptModules);

            // Superadmin: todos los permisos
            $this->grant(self::PROFILE_SUPERADMIN, $allPermissionIds);

            // Otros perfiles
            foreach ($this->profileAccess() as $codprofile => $routes) {
                $ids = [];
                foreach ($routes as $route => $actions) {
                    foreach ($actions as $action) {
                        $ids[] = $permissionsByRoute[$route][$action];
                    }
                    $ids[] = $viewPermissionByRoute[$route];
                }
                $this->grant($codprofile, array_unique($ids));
            }
        });
    }

    /** Padre: se identifica por nombre (no tiene ruta). */
    private function upsertParent(string $name, string $icon, int $order): int
    {
        $existing = DB::table('security.modules')
            ->whereNull('codmodule_parent')
            ->whereNull('route')
            ->where('name_large', $name)
            ->whereNull('deleted_at')
            ->value('codmodule');

        return $this->saveModule($existing, [
            'codmodule_parent' => null,
            'name_large'       => $name,
            'name_short'       => mb_strtolower($name),
            'order'            => $order,
            'route'            => null,
            'icon'             => $icon,
            'visible'          => true,
        ]);
    }

    /** Hijo: se identifica por su ruta, así puede cambiar de nombre o de padre. */
    private function upsertChild(int $parentId, string $name, string $icon, string $route, int $order, bool $visible): int
    {
        $existing = DB::table('security.modules')
            ->where('route', $route)
            ->whereNull('deleted_at')
            ->orderBy('codmodule')
            ->value('codmodule');

        return $this->saveModule($existing, [
            'codmodule_parent' => $parentId,
            'name_large'       => $name,
            'name_short'       => explode('.', $route)[0],
            'order'            => $order,
            'route'            => $route,
            'icon'             => $icon,
            'visible'          => $visible,
        ]);
    }

    private function saveModule(?int $codmodule, array $values): int
    {
        $values += ['cod_system' => 1, 'updated_at' => now()];

        if ($codmodule) {
            DB::table('security.modules')->where('codmodule', $codmodule)->update($values);
            return $codmodule;
        }

        return DB::table('security.modules')->insertGetId($values + ['created_at' => now()], 'codmodule');
    }

    /**
     * Permiso '<acción> <módulo>'. Se busca por módulo y acción, de modo que
     * si el módulo cambió de nombre se renombra el permiso en lugar de duplicarlo.
     */
    private function upsertPermission(int $codmodule, string $action, string $moduleName): int
    {
        $name = $action . ' ' . mb_strtolower($moduleName);

        $existing = DB::table('security.permissions')
            ->where('codmodule', $codmodule)
            ->where('name', 'like', $action . ' %')
            ->whereNull('deleted_at')
            ->orderBy('codpermission')
            ->value('codpermission');

        $values = ['name' => $name, 'description' => ucfirst($name), 'updated_at' => now()];

        if ($existing) {
            DB::table('security.permissions')->where('codpermission', $existing)->update($values);
            return $existing;
        }

        return DB::table('security.permissions')->insertGetId(
            $values + ['codmodule' => $codmodule, 'created_at' => now()],
            'codpermission',
        );
    }

    /** Da de baja los módulos (y sus permisos y asignaciones) que ya no están en el menú. */
    private function retireModulesNotIn(array $keptModules): void
    {
        $obsolete = DB::table('security.modules')
            ->whereNull('deleted_at')
            ->whereNotIn('codmodule', $keptModules)
            ->pluck('codmodule');

        if ($obsolete->isEmpty()) {
            return;
        }

        $permissions = DB::table('security.permissions')
            ->whereIn('codmodule', $obsolete)
            ->whereNull('deleted_at')
            ->pluck('codpermission');

        $now = now();
        DB::table('security.profile_permissions')->whereIn('codpermission', $permissions)->whereNull('deleted_at')->update(['deleted_at' => $now]);
        DB::table('security.permissions')->whereIn('codpermission', $permissions)->update(['deleted_at' => $now]);
        DB::table('security.modules')->whereIn('codmodule', $obsolete)->update(['deleted_at' => $now]);
    }

    private function grant(int $codprofile, array $permissionIds): void
    {
        $current = DB::table('security.profile_permissions')
            ->where('codprofile', $codprofile)
            ->whereNull('deleted_at')
            ->pluck('codpermission')
            ->all();

        $rows = collect($permissionIds)
            ->diff($current)
            ->map(fn ($id) => [
                'codprofile'    => $codprofile,
                'codpermission' => $id,
                'created_at'    => now(),
                'updated_at'    => now(),
            ])->values()->all();

        if ($rows) {
            DB::table('security.profile_permissions')->insert($rows);
        }
    }
}
