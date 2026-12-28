<?php

declare(strict_types=1);

namespace App\Service;

use JsonException;
use RuntimeException;

final class PayChanguService
{
    private const MOBILE_MONEY_URL = 'https://api.paychangu.com/mobile-money';

    /**
     * @return array{status_code: int, body: array<mixed>}
     */
    public function getMobileMoneyOperators(): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is not enabled.', 500);
        }

        $curl = curl_init(self::MOBILE_MONEY_URL);
        if ($curl === false) {
            throw new RuntimeException('Unable to initialize the PayChangu request.', 502);
        }

        $optionsSet = curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
            ],
        ]);
        if (!$optionsSet) {
            $error = curl_error($curl);
            curl_close($curl);
            error_log('Unable to configure PayChangu request: ' . $error);
            throw new RuntimeException('Unable to configure the PayChangu request.', 500);
        }

        $response = curl_exec($curl);
        if ($response === false) {
            $error = curl_error($curl);
            curl_close($curl);
            error_log('PayChangu mobile money request failed: ' . $error);
            throw new RuntimeException('Unable to fetch mobile money operators from PayChangu.', 502);
        }

        $statusCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($statusCode < 100 || $statusCode > 599) {
            error_log('PayChangu response did not include a valid HTTP status.');
            throw new RuntimeException('PayChangu returned an invalid response.', 502);
        }

        try {
            $body = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            error_log('PayChangu returned invalid JSON: ' . $exception->getMessage());
            throw new RuntimeException('PayChangu returned an invalid response.', 502);
        }

        if (!is_array($body)) {
            error_log('PayChangu returned a JSON response that was not an object or array.');
            throw new RuntimeException('PayChangu returned an invalid response.', 502);
        }

        return [
            'status_code' => $statusCode,
            'body' => $body,
        ];
    }
}
