<?php

namespace App\Routing;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\ControllerDispatcher;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;

/**
 * Permite reutilizar los controladores de las vistas Blade desde el front Angular.
 *
 * En rutas /api/*:
 *  - si la acción devuelve una vista (index/form), se responde JSON con los
 *    mismos datos que recibía la vista, sin renderizar el Blade;
 *  - si devuelve una redirección, se responde JSON con la URL destino.
 * Las demás respuestas (JSON, PDF, Excel) no se tocan.
 */
class ApiControllerDispatcher extends ControllerDispatcher
{
    public function dispatch(Route $route, $controller, $method)
    {
        $result = parent::dispatch($route, $controller, $method);

        $request = $this->container->make('request');
        if (!$request->is('api/*')) {
            return $result;
        }

        if ($result instanceof View) {
            return response()->json([
                'success' => true,
                'view'    => $result->name(),
                'data'    => Arr::except($result->getData(), ['__env', 'app', 'errors']),
            ]);
        }

        if ($result instanceof RedirectResponse) {
            $session = $result->getSession();

            return response()->json([
                'success'  => false,
                'message'  => $session?->get('error') ?? 'Redirección',
                'redirect' => $result->getTargetUrl(),
            ], 409);
        }

        return $result;
    }
}
