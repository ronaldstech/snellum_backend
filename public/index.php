<?php

declare(strict_types=1);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];

function respond(int $statusCode, array $payload, ?string $allowedMethods = null): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');

    if ($allowedMethods !== null) {
        header('Allow: ' . $allowedMethods);
    }

    echo json_encode($payload, JSON_THROW_ON_ERROR);
}

if ($path === '/') {
    if ($method !== 'GET') {
        respond(405, ['error' => 'Method Not Allowed'], 'GET');
        exit;
    }

    respond(200, [
        'name' => 'Snellum API',
        'status' => 'ok',
        'health' => '/api/v1/health',
    ]);
    exit;
}

if ($path === '/api/v1/health' || $path === '/api/v1/health/') {
    if ($method !== 'GET') {
        respond(405, ['error' => 'Method Not Allowed'], 'GET');
        exit;
    }

    respond(200, [
        'status' => 'ok',
        'timestamp' => gmdate(DATE_ATOM),
    ]);
    exit;
}

respond(404, ['error' => 'Not Found']);
