<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Protege la API pública con una clave compartida
 * (header X-API-KEY o query ?api_key=).
 */
class ValidateApiKey
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('OPTIONS')) {
            return $next($request);
        }

        $expected = (string) config('app.public_api_key');
        $key      = (string) ($request->header('X-API-KEY') ?? $request->query('api_key', ''));

        if ($expected === '' || !hash_equals($expected, $key)) {
            return response()->json([
                'success' => false,
                'message' => 'API Key inválida o ausente.',
            ], 401);
        }

        return $next($request);
    }
}
