<?php

declare(strict_types=1);

$environmentFile = dirname(__DIR__) . '/.env';
if (is_file($environmentFile)) {
    $environment = parse_ini_file($environmentFile, false, INI_SCANNER_RAW);
    if ($environment === false) {
        error_log('Unable to read PayChangu configuration from .env.');
        $environment = [];
    }
} else {
    $environment = [];
}

$readSetting = static function (string $name) use ($environment): string {
    $value = getenv($name);
    if ($value === false || trim($value) === '') {
        $value = $environment[$name] ?? '';
    }

    return is_string($value) ? trim($value) : '';
};

return [
    'secret_key' => $readSetting('PAYCHANGU_SECRET_KEY'),
    'payment_api_token' => $readSetting('PAYCHANGU_PAYMENT_API_TOKEN'),
];
