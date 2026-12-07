<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Audit\AuditLog;
use App\Models\Security\User;
use App\Services\MenuService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * Autenticación por token (Sanctum) para el front Angular.
 * Mismas reglas que el login web: bloqueo tras 5 intentos, usuarios inactivos,
 * cambio de contraseña obligatorio.
 */
class AuthController extends Controller
{
    private const MAX_ATTEMPTS  = 5;
    private const LOCK_MINUTES  = 15;
    private const TOKEN_HOURS   = 12;

    public function __construct(private MenuService $menu)
    {
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', strtolower(trim($data['username'])))->first();

        if (!$user) {
            return $this->fail('Credenciales incorrectas', 401);
        }

        if ($user->locked_until && Carbon::now()->lt($user->locked_until)) {
            $minutes = (int) ceil(Carbon::now()->diffInSeconds($user->locked_until) / 60);
            return $this->fail("Usuario bloqueado temporalmente. Intente en {$minutes} min.", 423);
        }

        if ($user->is_active !== 'Y') {
            return $this->fail('Usuario inactivo. Contacte al administrador.', 403);
        }

        if (!Hash::check($data['password'], $user->password)) {
            $user->increment('login_attempts');

            if ($user->login_attempts >= self::MAX_ATTEMPTS) {
                $user->forceFill([
                    'locked_until'   => Carbon::now()->addMinutes(self::LOCK_MINUTES),
                    'login_attempts' => 0,
                ])->save();

                return $this->fail('Usuario bloqueado por múltiples intentos fallidos.', 423);
            }

            return $this->fail('Credenciales incorrectas', 401);
        }

        $user->forceFill([
            'login_attempts' => 0,
            'locked_until'   => null,
            'last_login_at'  => now(),
            'last_login_ip'  => $request->ip(),
        ])->save();

        $token = $user->createToken('spa', ['*'], now()->addHours(self::TOKEN_HOURS));

        AuditLog::create([
            'coduser'     => $user->coduser,
            'action'      => 'LOGIN',
            'entity_type' => 'user',
            'entity_id'   => $user->coduser,
            'ip_address'  => $request->ip(),
            'user_agent'  => $request->userAgent(),
            'url'         => $request->fullUrl(),
            'method'      => $request->method(),
            'description' => 'Inicio de sesión (front Angular)',
        ]);

        return response()->json([
            'success'    => true,
            'message'    => 'Inicio de sesión correcto',
            'token'      => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at,
        ] + $this->session($user));
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['success' => true] + $this->session($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['success' => true, 'message' => 'Sesión cerrada']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (!Hash::check($data['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'La contraseña actual no es correcta',
                'errors'  => ['current_password' => ['La contraseña actual no es correcta']],
            ], 422);
        }

        $user->password = Hash::make($data['password']);
        $user->must_change_password = false;
        $user->save();

        // Cierra las demás sesiones (tokens) del usuario
        $currentId = $user->currentAccessToken()?->id;
        $user->tokens()->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))->delete();

        return response()->json(['success' => true, 'message' => 'Contraseña actualizada correctamente']);
    }

    private function session(User $user): array
    {
        $user->loadMissing(['person', 'profile']);

        return [
            'user' => [
                'coduser'              => $user->coduser,
                'username'             => $user->username,
                'is_super'             => $user->is_super === 'Y',
                'must_change_password' => (bool) $user->must_change_password,
                'profile'              => $user->profile?->only(['codprofile', 'name_large', 'name_short']),
                'person'               => $user->person?->only([
                    'codperson', 'firstname', 'lastname_father', 'lastname_mom',
                    'identify_number', 'email', 'phone', 'photo_url', 'codgender',
                ]),
            ],
            'menu'      => $this->menu->menu($user),
            'abilities' => $this->menu->abilities($user),
            'server'    => [
                'timezone' => config('app.timezone'),
                'time'     => now()->toIso8601String(),
                'app_name' => config('app.name'),
            ],
        ];
    }

    private function fail(string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], $status);
    }
}
