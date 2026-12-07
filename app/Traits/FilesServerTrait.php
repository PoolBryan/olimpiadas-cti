<?php

namespace App\Traits;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Cliente del servidor de archivos (files_olimpiadas).
 *
 * API del servidor:
 *   POST /api/upload  multipart: file, folder, [filename]  → { path, url }
 *   POST /api/delete  json: { path }                        → { deleted }
 *   GET  /storage/{path}                                     → archivo público
 *
 * Todas las escrituras se autentican con el header X-API-KEY (FILES_API_KEY).
 * Si FILES_URL_FALLBACK está configurado, se usa cuando el primario falla.
 */
trait FilesServerTrait
{
    /** @return array<string,string> clave del servidor => url base */
    protected function filesServers(?string $preferred = null): array
    {
        $servers = array_filter([
            'primary'  => config('app.files_url_primary'),
            'fallback' => config('app.files_url_fallback'),
        ]);

        if ($preferred === 'fallback' && isset($servers['fallback'])) {
            $servers = ['fallback' => $servers['fallback']] + $servers;
        }

        return $servers;
    }

    protected function filesHttpClient(): PendingRequest
    {
        return Http::withHeaders(['X-API-KEY' => (string) config('app.files_api_key')])
            ->acceptJson()
            ->timeout(config('app.files_timeout', 30));
    }

    /**
     * Sube un archivo local al servidor de archivos.
     *
     * @param  array{folder?: string}  $params
     * @return array{path: string, server: string}
     */
    protected function uploadFile(string $filePath, array $params = [], ?string $filename = null): array
    {
        $filename      = $filename ?? basename($filePath);
        $lastException = null;

        foreach ($this->filesServers() as $serverKey => $baseUrl) {
            $handle = fopen($filePath, 'r');
            try {
                $response = $this->filesHttpClient()
                    ->attach('file', $handle, $filename)
                    ->post(rtrim($baseUrl, '/') . '/api/upload', $params + ['filename' => $filename]);

                if ($response->successful() && $response->json('path')) {
                    return ['path' => $response->json('path'), 'server' => $serverKey];
                }

                Log::warning('Servidor de archivos respondió con error', [
                    'server' => $serverKey,
                    'status' => $response->status(),
                    'body'   => Str::limit($response->body(), 300),
                ]);
            } catch (\Throwable $e) {
                Log::warning('Servidor de archivos no disponible', ['server' => $serverKey, 'error' => $e->getMessage()]);
                $lastException = $e;
            } finally {
                if (is_resource($handle)) {
                    fclose($handle);
                }
            }
        }

        throw new \RuntimeException(
            'No se pudo subir el archivo al servidor de archivos. ' . ($lastException?->getMessage() ?? '')
        );
    }

    /**
     * Convierte una imagen subida por el usuario a WebP y la sube.
     *
     * @return array{path: string, server: string}
     */
    protected function uploadImageAsWebp(UploadedFile $file, array $params = [], int $quality = 82, ?string $filename = null): array
    {
        $tempDir = storage_path('app/temp');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $filename = $filename ?? Str::uuid() . '.webp';
        $tempPath = $tempDir . DIRECTORY_SEPARATOR . $filename;

        try {
            (new ImageManager(new Driver()))
                ->read($file->getRealPath())
                ->toWebp($quality)
                ->save($tempPath);

            return $this->uploadFile($tempPath, $params, $filename);
        } finally {
            @unlink($tempPath);
        }
    }

    /** Elimina un archivo; nunca lanza excepción (se registra en el log). */
    protected function deleteFile(?string $path, ?string $server = null): void
    {
        if (!$path) {
            return;
        }

        foreach ($this->filesServers($server) as $serverKey => $baseUrl) {
            try {
                $response = $this->filesHttpClient()
                    ->post(rtrim($baseUrl, '/') . '/api/delete', ['path' => $path]);

                if ($response->successful()) {
                    return;
                }
            } catch (\Throwable $e) {
                Log::warning('Error eliminando archivo', ['server' => $serverKey, 'path' => $path, 'error' => $e->getMessage()]);
            }
        }
    }

    /** URL pública de un archivo guardado. */
    protected function fileUrl(?string $path, ?string $server = null): ?string
    {
        return files_url($path, $server);
    }
}
