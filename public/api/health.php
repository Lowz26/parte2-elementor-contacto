<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Http.php';
require_once __DIR__ . '/../../src/Database.php';

use App\Database;
use App\Http;

Http::sendCorsHeaders('GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    $pdo = Database::connect();
    $pdo->query('SELECT 1');

    Http::json(200, [
        'status' => 'ok',
        'database' => 'connected',
    ]);
} catch (\Throwable $e) {
    error_log('Healthcheck MySQL falló: ' . $e->getMessage());

    Http::json(500, [
        'status' => 'error',
        'database' => 'disconnected',
    ]);
}
