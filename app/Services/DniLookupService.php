<?php

namespace App\Services;

use App\Actions\ConsultaLCS;
use App\Models\Person;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Busca los nombres de una persona por DNI, en este orden:
 *
 *  1. Base de datos propia (main.person): gratis e inmediato.
 *  2. Servicio RENIEC de la UNSM (RENIEC_API_KEY), si está configurado.
 *  3. Decolecta (DECOLECTA_TOKEN): https://decolecta.com, 100 consultas gratis al mes.
 *  4. API pública v1 de apis.net.pe: sin token, con límite de frecuencia (DNI_PUBLIC_API=false la apaga).
 *
 * Las respuestas externas se guardan en caché 30 días para no gastar consultas.
 * Devuelve el mismo formato que ConsultaLCS: firstname, lastname_father, lastname_mom...
 * más 'source' (local | reniec | decolecta) y, si viene de la base, 'phone'.
 */
class DniLookupService
{
    private const CACHE_DAYS = 30;

    public function find(string $dni): ?array
    {
        $dni = trim($dni);
        if (!preg_match('/^\d{8}$/', $dni)) {
            return null;
        }

        if ($local = $this->fromDatabase($dni)) {
            return $local;
        }

        $cached = Cache::get("dni:{$dni}");
        if ($cached) {
            return $cached;
        }

        $found = $this->fromReniec($dni) ?? $this->fromDecolecta($dni) ?? $this->fromApisNetPublic($dni);

        if ($found) {
            Cache::put("dni:{$dni}", $found, now()->addDays(self::CACHE_DAYS));
        }

        return $found;
    }

    /** ¿Hay algún servicio externo configurado? */
    public function hasExternalProvider(): bool
    {
        return filled(config('services.reniec.api_key'))
            || filled(config('services.decolecta.token'))
            || (bool) config('services.apisnet_public.enabled');
    }

    private function fromDatabase(string $dni): ?array
    {
        $person = Person::where('identify_number', $dni)->first();

        if (!$person || blank($person->firstname)) {
            return null;
        }

        return [
            'firstname'       => $person->firstname,
            'lastname_father' => $person->lastname_father,
            'lastname_mom'    => $person->lastname_mom,
            'phone'           => $person->phone,
            'identify'        => $dni,
            'source'          => 'local',
        ];
    }

    private function fromReniec(string $dni): ?array
    {
        if (blank(config('services.reniec.api_key'))) {
            return null;
        }

        $data = (new ConsultaLCS)->consultaDni($dni);

        return $data ? $data + ['source' => 'reniec'] : null;
    }

    private function fromDecolecta(string $dni): ?array
    {
        $token = config('services.decolecta.token');
        if (blank($token)) {
            return null;
        }

        try {
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->withToken($token)
                ->acceptJson()
                ->get(rtrim(config('services.decolecta.url'), '/') . '/v1/reniec/dni', ['numero' => $dni]);

            if (!$response->successful()) {
                Log::warning("[DNI] Decolecta respondió {$response->status()} para {$dni}");
                return null;
            }

            $json = $response->json();
            if (blank($json['first_name'] ?? null)) {
                return null;
            }

            return [
                'firstname'       => $this->format($json['first_name']),
                'lastname_father' => $this->format($json['first_last_name'] ?? ''),
                'lastname_mom'    => $this->format($json['second_last_name'] ?? ''),
                'identify'        => $json['document_number'] ?? $dni,
                'source'          => 'decolecta',
            ];
        } catch (\Throwable $e) {
            Log::error("[DNI] Error consultando Decolecta para {$dni}: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * API pública v1 de apis.net.pe: no pide token, pero limita la frecuencia
     * (responde 429 si se consulta muy seguido). Se reintenta una vez.
     */
    private function fromApisNetPublic(string $dni): ?array
    {
        if (!config('services.apisnet_public.enabled')) {
            return null;
        }

        try {
            $response = Http::timeout(8)
                ->connectTimeout(4)
                ->acceptJson()
                ->retry(2, 1200, fn ($e, $request) => $e instanceof \Illuminate\Http\Client\RequestException
                    && $e->response?->status() === 429, throw: false)
                ->get(config('services.apisnet_public.url'), ['numero' => $dni]);

            if (!$response->successful()) {
                Log::warning("[DNI] apis.net.pe respondió {$response->status()} para {$dni}");
                return null;
            }

            $json = $response->json();
            if (blank($json['nombres'] ?? null)) {
                return null;
            }

            return [
                'firstname'       => $this->format($json['nombres']),
                'lastname_father' => $this->format($json['apellidoPaterno'] ?? ''),
                'lastname_mom'    => $this->format($json['apellidoMaterno'] ?? ''),
                'identify'        => $json['numeroDocumento'] ?? $dni,
                'source'          => 'apis.net.pe',
            ];
        } catch (\Throwable $e) {
            Log::error("[DNI] Error consultando apis.net.pe para {$dni}: {$e->getMessage()}");
            return null;
        }
    }

    private function format(?string $value): ?string
    {
        return $value ? mb_convert_case(mb_strtolower(trim($value)), MB_CASE_TITLE, 'UTF-8') : null;
    }
}
