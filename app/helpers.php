<?php

if (!function_exists('files_url')) {
    /**
     * URL pública de un archivo guardado en el servidor de archivos.
     * $server es la columna *_server del registro ('primary' | 'fallback').
     */
    function files_url(?string $path, ?string $server = null): ?string
    {
        if (!$path) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $base = ($server === 'fallback' && config('app.files_url_fallback'))
            ? config('app.files_url_fallback')
            : config('app.files_url_primary');

        return rtrim((string) $base, '/') . '/storage/' . ltrim($path, '/');
    }
}
