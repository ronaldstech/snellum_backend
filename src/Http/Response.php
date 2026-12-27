<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    public static function applyCorsHeaders(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
    }

    public static function json(int $statusCode, array $payload, ?string $allowedMethods = null): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');

        if ($allowedMethods !== null) {
            header('Allow: ' . $allowedMethods);
        }

        echo json_encode($payload, JSON_THROW_ON_ERROR);
    }

    public static function file(string $filePath, string $contentType, bool $includeBody = true): void
    {
        http_response_code(200);
        header('Content-Type: ' . $contentType);
        header('Content-Length: ' . (string) filesize($filePath));
        header('Cache-Control: public, max-age=31536000, immutable');

        if ($includeBody) {
            readfile($filePath);
        }
    }
}
