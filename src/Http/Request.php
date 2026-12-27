<?php

declare(strict_types=1);

namespace App\Http;

final class Request
{
    public static function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public static function path(): string
    {
        $path = explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0];

        if ($path === '/index.php') {
            return '/';
        }

        if (str_starts_with($path, '/index.php/')) {
            return substr($path, strlen('/index.php'));
        }

        return $path;
    }

    public static function usesIndexPhpPrefix(): bool
    {
        $rawPath = explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0];
        return $rawPath === '/index.php' || str_starts_with($rawPath, '/index.php/');
    }

    public static function baseUrl(): string
    {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        $scheme = $isHttps ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'snellum-api.last-minute-mw.online');

        return $scheme . '://' . $host;
    }
}
