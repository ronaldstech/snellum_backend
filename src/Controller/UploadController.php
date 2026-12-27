<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Service\UploadService;
use RuntimeException;

final class UploadController
{
    public function __construct(private readonly UploadService $uploadService)
    {
    }

    public function uploadProfile(string $method): void
    {
        if ($method !== 'POST') {
            Response::json(405, ['status' => 'error', 'message' => 'Method Not Allowed'], 'POST');
            return;
        }

        if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
            Response::json(400, [
                'status' => 'error',
                'message' => 'No image file provided (expected field name "image").',
            ]);
            return;
        }

        try {
            $stored = $this->uploadService->storeProfileImage($_FILES['image']);
            $prefix = Request::usesIndexPhpPrefix() ? '/index.php' : '';
            $url = Request::baseUrl() . $prefix . '/uploads/profile/' . $stored['filename'];

            Response::json(200, [
                'status' => 'success',
                'url' => $url,
                'filename' => $stored['filename'],
            ]);
        } catch (RuntimeException $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            Response::json($code, [
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function serveProfile(string $method, string $filename): void
    {
        if ($method !== 'GET' && $method !== 'HEAD') {
            Response::json(405, ['error' => 'Method Not Allowed'], 'GET, HEAD');
            return;
        }

        $image = $this->uploadService->findProfileImage($filename);
        if ($image === null) {
            Response::json(404, ['error' => 'Not Found']);
            return;
        }

        Response::file($image['path'], $image['mime'], $method === 'GET');
    }
}
