<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * @OA\Info(
 *     title="API Pública - Olimpiadas CTI",
 *     version="1.0.0",
 *     description="API para consultar resultados de las Olimpiadas CTI. Requiere API Key en el header X-API-KEY.",
 *     @OA\Contact(
 *         email="soyljhrdevs@gmail.com"
 *     )
 * )
 *
 * @OA\Server(
 *     url="/api",
 *     description="Servidor principal"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="ApiKeyAuth",
 *     type="apiKey",
 *     in="header",
 *     name="X-API-KEY",
 *     description="API Key requerida para todos los endpoints públicos"
 * )
 *
 * @OA\Tag(name="Períodos",   description="Períodos académicos disponibles")
 * @OA\Tag(name="Filtros",    description="Datos para poblar los selectores del formulario")
 * @OA\Tag(name="Resultados", description="Consulta de resultados de olimpiadas")
 */

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;
}
