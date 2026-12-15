<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/Http.php';
require_once __DIR__ . '/../../src/Database.php';
require_once __DIR__ . '/../../src/ContactoValidator.php';

use App\ContactoValidator;
use App\Database;
use App\Http;

Http::sendCorsHeaders('POST, OPTIONS');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($method !== 'POST') {
    Http::json(405, [
        'success' => false,
        'message' => 'Método no permitido. Usa POST.',
    ]);
}

$rawBody = file_get_contents('php://input');
$input = [];

if (is_string($rawBody) && trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

if ($input === [] && $_POST !== []) {
    $input = $_POST;
}

$validation = ContactoValidator::validate($input);

if (!$validation['valid']) {
    Http::json(422, [
        'success' => false,
        'message' => 'Por favor corrige los errores en el formulario.',
        'errors' => $validation['errors'],
    ]);
}

try {
    $pdo = Database::connect();

    $statement = $pdo->prepare(
        'INSERT INTO contactos (nombre, email, mensaje, fecha_envio) VALUES (:nombre, :email, :mensaje, NOW())'
    );

    $statement->execute([
        ':nombre' => $validation['data']['nombre'],
        ':email' => $validation['data']['email'],
        ':mensaje' => $validation['data']['mensaje'],
    ]);

    $insertedId = (int) $pdo->lastInsertId();

    $fetchStmt = $pdo->prepare('SELECT id, fecha_envio FROM contactos WHERE id = :id');
    $fetchStmt->execute([':id' => $insertedId]);
    $record = $fetchStmt->fetch();

    Http::json(201, [
        'success' => true,
        'message' => 'Gracias por contactarnos',
        'data' => [
            'id' => $insertedId,
            'fecha_envio' => $record['fecha_envio'] ?? date('Y-m-d H:i:s'),
        ],
    ]);
} catch (\Throwable $e) {
    error_log('Error al guardar contacto: ' . $e->getMessage());

    Http::json(500, [
        'success' => false,
        'message' => 'Ocurrió un error al procesar tu solicitud. Intenta nuevamente más tarde.',
    ]);
}
