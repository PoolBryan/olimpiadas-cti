<?php

namespace App\Http\Middleware;

use App\Models\Security\Module;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Valida que el perfil del usuario tenga el permiso <acción> sobre el módulo.
 *
 * Uso en controladores: $this->middleware('module.permission:listar')->only('index');
 *
 *  - El módulo se detecta por el primer segmento de la URL (sin /api/v1):
 *    /school/list  y  /api/v1/school/list  →  módulo con route 'school.list'.
 *  - 'form' y 'store' se traducen a 'crear' o 'editar' según exista {id}.
 */
class CheckModulePermission
{
    public function handle(Request $request, Closure $next, string $required)
    {
        $user = Auth::user();

        if (!$user) {
            return $this->isApi($request)
                ? response()->json(['success' => false, 'message' => 'No autenticado.'], 401)
                : redirect()->route('login');
        }

        // Cambio de contraseña obligatorio
        if ($user->must_change_password && !$request->routeIs('user.password', 'logout')) {
            if ($this->isApi($request)) {
                return response()->json([
                    'success' => false,
                    'code'    => 'must_change_password',
                    'message' => 'Debe cambiar su contraseña antes de continuar.',
                ], 403);
            }
            return redirect()->route('user.password');
        }

        // 1) Acción requerida
        $action = $required;
        if ($required === 'form' || $request->route()->getActionMethod() === 'store') {
            $action = $request->route('id') ? 'editar' : 'crear';
        }

        // 2) Módulo según el primer segmento útil de la URL
        $segments = $request->segments();
        if (($segments[0] ?? null) === 'api') {
            $segments = array_slice($segments, ($segments[1] ?? null) === 'v1' ? 2 : 1);
        }
        $prefix = $segments[0] ?? null;

        if (!$prefix) {
            return $this->deny('No se pudo determinar el módulo.', $request);
        }

        $module = Module::where('route', $prefix . '.list')->first();
        if (!$module) {
            return $this->deny("El módulo '{$prefix}' no está registrado.", $request);
        }

        // 3) Permisos del perfil
        $hasPermission = $user->profile->profilePermissions()
            ->with('permission')
            ->get()
            ->contains(fn ($pp) => $pp->permission
                && $pp->permission->codmodule == $module->codmodule
                && str_contains(mb_strtolower($pp->permission->name), mb_strtolower($action)));

        if (!$hasPermission) {
            return $this->deny("No tiene permiso para {$action} en este módulo.", $request);
        }

        return $next($request);
    }

    private function isApi(Request $request): bool
    {
        return $request->is('api/*') || $request->expectsJson();
    }

    private function deny(string $message, Request $request)
    {
        if ($this->isApi($request) || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        return redirect()->route('home')->with('error', $message);
    }
}
