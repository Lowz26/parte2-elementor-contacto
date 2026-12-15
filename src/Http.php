<?php

declare(strict_types=1);

namespace App;

final class Http
{
    public static function sendCorsHeaders(string $allowedMethods = 'GET, POST, OPTIONS'): void
    {
        $rawOrigins = getenv('CORS_ALLOWED_ORIGINS') ?: '*';
        $origins = array_values(array_filter(array_map('trim', explode(',', $rawOrigins))));
        $requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';

        if ($origins === ['*'] || in_array('*', $origins, true)) {
            header('Access-Control-Allow-Origin: *');
        } elseif ($requestOrigin !== '' && in_array($requestOrigin, $origins, true)) {
            header('Access-Control-Allow-Origin: ' . $requestOrigin);
            header('Vary: Origin');
        }

        header('Access-Control-Allow-Methods: ' . $allowedMethods);
        header('Access-Control-Allow-Headers: Content-Type, Accept');
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function json(int $statusCode, array $payload): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
