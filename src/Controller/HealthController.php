<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Response;

final class HealthController
{
    public function show(string $method): void
    {
        if ($method !== 'GET') {
            Response::json(405, ['error' => 'Method Not Allowed'], 'GET');
            return;
        }

        Response::json(200, [
            'status' => 'ok',
            'timestamp' => gmdate(DATE_ATOM),
        ]);
    }
}
