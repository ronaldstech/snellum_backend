<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Service\PayChanguService;
use JsonException;
use RuntimeException;

final class PayChanguController
{
    public function __construct(
        private readonly PayChanguService $payChanguService,
        private readonly string $paymentApiToken = ''
    ) {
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

    public function initializeMobileMoneyPayment(string $method): void
    {
        if ($method !== 'POST') {
            Response::json(405, ['error' => 'Method Not Allowed'], 'POST');
            return;
        }

        if ($this->paymentApiToken === '') {
            Response::json(503, [
                'status' => 'error',
                'message' => 'Payment endpoint is not configured on the server.',
            ]);
            return;
        }

        $providedToken = Request::bearerToken();
        if ($providedToken === null || !hash_equals($this->paymentApiToken, $providedToken)) {
            header('WWW-Authenticate: Bearer');
            Response::json(401, [
                'status' => 'error',
                'message' => 'Unauthorized.',
            ]);
            return;
        }

        $rawBody = file_get_contents('php://input');
        if ($rawBody === false) {
            Response::json(400, [
                'status' => 'error',
                'message' => 'Unable to read request body.',
            ]);
            return;
        }

        if (strlen($rawBody) > 16384) {
            Response::json(413, [
                'status' => 'error',
                'message' => 'Request body is too large.',
            ]);
            return;
        }

        try {
            $request = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            Response::json(400, [
                'status' => 'error',
                'message' => 'Request body must be valid JSON.',
            ]);
            return;
        }

        if (!is_array($request) || array_is_list($request)) {
            Response::json(400, [
                'status' => 'error',
                'message' => 'Request body must be a JSON object.',
            ]);
            return;
        }

        $mobile = $request['mobile'] ?? null;
        $operatorRefId = $request['mobile_money_operator_ref_id'] ?? null;
        $amountValue = $request['amount'] ?? null;
        $chargeId = $request['charge_id'] ?? null;
        $amount = is_string($amountValue) || is_int($amountValue) || is_float($amountValue)
            ? trim((string) $amountValue)
            : '';

        if (!is_string($mobile) || preg_match('/^\+?[0-9]{7,15}$/D', trim($mobile)) !== 1) {
            Response::json(422, [
                'status' => 'error',
                'message' => 'A valid mobile number is required.',
            ]);
            return;
        }

        if (!is_string($operatorRefId)
            || preg_match('/^[A-Za-z0-9-]{1,255}$/D', $operatorRefId) !== 1
        ) {
            Response::json(422, [
                'status' => 'error',
                'message' => 'A valid mobile money operator reference ID is required.',
            ]);
            return;
        }

        if (!is_string($chargeId) || preg_match('/^[A-Za-z0-9._-]{1,64}$/D', $chargeId) !== 1) {
            Response::json(422, [
                'status' => 'error',
                'message' => 'A unique charge_id of 1 to 64 letters, digits, dots, underscores, or hyphens is required.',
            ]);
            return;
        }

        if (strlen($amount) > 18
            || preg_match('/^[0-9]+(?:\.[0-9]{1,2})?$/D', $amount) !== 1
            || (float) $amount <= 0
        ) {
            Response::json(422, [
                'status' => 'error',
                'message' => 'A positive amount with up to two decimal places is required.',
            ]);
            return;
        }

        $payment = [
            'mobile' => trim($mobile),
            'mobile_money_operator_ref_id' => $operatorRefId,
            'amount' => $amount,
            'charge_id' => $chargeId,
        ];

        foreach (['email', 'first_name', 'last_name'] as $field) {
            if (!isset($request[$field])) {
                continue;
            }

            if (!is_string($request[$field])) {
                Response::json(422, [
                    'status' => 'error',
                    'message' => $field . ' must be a string.',
                ]);
                return;
            }

            $value = trim($request[$field]);
            if (strlen($value) > ($field === 'email' ? 254 : 100)) {
                Response::json(422, [
                    'status' => 'error',
                    'message' => $field . ' is too long.',
                ]);
                return;
            }

            if ($field === 'email' && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                Response::json(422, [
                    'status' => 'error',
                    'message' => 'A valid email address is required.',
                ]);
                return;
            }

            if ($value !== '') {
                $payment[$field] = $value;
            }
        }

        try {
            $result = $this->payChanguService->initializeMobileMoneyPayment($payment);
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
