<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Person;
use App\Actions\ConsultaLCS;
use App\Services\DniLookupService;



class ActionsController extends Controller
{

    public function person(Request $request)
    {
        $td = strtoupper(trim((string) $request->td));
        $identifyNumber = trim((string) $request->identify_number);

        if ($td !== 'DNI') {
            return response()->json([
                'success' => false,
                'message' => 'Tipo de documento no válido. ' . $td,
                'data' => null
            ]);
        }

        if (!preg_match('/^\d{8}$/', $identifyNumber)) {
            return response()->json([
                'success' => false,
                'message' => 'El DNI debe tener 8 dígitos.',
                'data' => null
            ]);
        }

        $lookup = app(DniLookupService::class);
        $consulta = $lookup->find($identifyNumber);

        if (!$consulta) {
            return response()->json([
                'success' => false,
                'message' => $lookup->hasExternalProvider()
                    ? 'No se encontraron datos para ese DNI. Escriba el nombre manualmente.'
                    : 'El DNI no está registrado en el sistema y no hay un servicio de consulta configurado (DECOLECTA_TOKEN). Escriba el nombre manualmente.',
                'data' => null
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Datos encontrados correctamente.',
            'data' => $consulta
        ]);
    }

    public function person_name(Request $request)
    {
        $q = trim($request->input('q', ''));

        if (strlen($q) < 3) {
            return response()->json([
                'success' => false,
                'message' => 'Mínimo 3 caracteres.',
                'data'    => null
            ]);
        }

        $apiConsulta = new ConsultaLCS;

        // BuscarPorNombre acepta apellido paterno, materno o nombres
        $resultados = $apiConsulta->BuscarPorNombre([
            'nombres' => $q,
        ]);

        if (!$resultados || empty($resultados)) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontraron resultados.',
                'data'    => []
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Resultados encontrados.',
            'data'    => $resultados   // ya viene mapeado con fullname, dni, etc.
        ]);
    }
}
