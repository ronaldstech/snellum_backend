<?php

declare(strict_types=1);

namespace App\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HealthController
{
    public function __invoke(
        ServerRequestInterface $request,
        ResponseInterface $response
    ): ResponseInterface {
        $payload = json_encode(
            [
                'status' => 'ok',
                'timestamp' => gmdate(DATE_ATOM),
            ],
            JSON_THROW_ON_ERROR
        );

        $response->getBody()->write($payload);

        return $response->withHeader('Content-Type', 'application/json');
    }
}
