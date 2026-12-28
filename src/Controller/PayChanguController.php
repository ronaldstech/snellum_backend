<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Response;
use App\Service\PayChanguService;
use RuntimeException;

final class PayChanguController
{
    public function __construct(private readonly PayChanguService $payChanguService)
    {
    }

    public function mobileMoney(string $method): void
    {
        if ($method !== 'GET') {
            Response::json(405, ['error' => 'Method Not Allowed'], 'GET');
            return;
        }

        try {
            $result = $this->payChanguService->getMobileMoneyOperators();
        } catch (RuntimeException $exception) {
            $statusCode = $exception->getCode();
            if ($statusCode < 400 || $statusCode > 599) {
                $statusCode = 502;
            }

            Response::json($statusCode, [
                'status' => 'error',
                'message' => $exception->getMessage(),
            ]);
            return;
        }

        Response::json($result['status_code'], $result['body']);
    }
}
