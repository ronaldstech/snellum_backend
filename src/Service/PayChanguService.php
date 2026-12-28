<?php

declare(strict_types=1);

namespace App\Service;

use JsonException;
use RuntimeException;

final class PayChanguService
{
    private const MOBILE_MONEY_URL = 'https://api.paychangu.com/mobile-money';
    private const PAYMENT_INITIALIZE_URL = 'https://api.paychangu.com/mobile-money/payments/initialize';

    public function __construct(private readonly ?string $secretKey = null)
    {
    }

    /**
     * @return array{status_code: int, body: array<mixed>}
     */
    public function getMobileMoneyOperators(): array
    {
        return $this->request(
            self::MOBILE_MONEY_URL,
            'GET',
            [
                'accept: application/json',
            ]
        );
    }

    /**
     * @param array<string, string> $payload
     * @return array{status_code: int, body: array<mixed>}
     */
    public function initializeMobileMoneyPayment(array $payload): array
    {
        $secretKey = trim((string) $this->secretKey);
        if ($secretKey === '') {
            throw new RuntimeException('PayChangu is not configured on the server.', 503);
        }

        return $this->request(
            self::PAYMENT_INITIALIZE_URL,
            'POST',
            [
                'Authorization: Bearer ' . $secretKey,
                'accept: application/json',
                'content-type: application/json',
            ],
            $payload
        );
    }

    /**
     * @param list<string> $headers
     * @param array<string, string>|null $payload
     * @return array{status_code: int, body: array<mixed>}
     */
    private function request(string $url, string $method, array $headers, ?array $payload = null): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is not enabled.', 500);
        }

        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('Unable to initialize the PayChangu request.', 502);
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
        ];

        if ($payload !== null) {
            try {
                $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                curl_close($curl);
                error_log('Unable to encode PayChangu request: ' . $exception->getMessage());
                throw new RuntimeException('Unable to prepare the PayChangu request.', 500);
            }
        }

        if (!curl_setopt_array($curl, $options)) {
            $error = curl_error($curl);
            curl_close($curl);
            error_log('Unable to configure PayChangu request: ' . $error);
            throw new RuntimeException('Unable to configure the PayChangu request.', 500);
        }

        $response = curl_exec($curl);
        if ($response === false) {
            $error = curl_error($curl);
            curl_close($curl);
            error_log('PayChangu request failed: ' . $error);
            throw new RuntimeException('Unable to complete the PayChangu request.', 502);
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
