<?php

declare(strict_types=1);

use App\Controller\HealthController;
use App\Controller\PayChanguController;
use App\Controller\UploadController;
use App\Http\Request;
use App\Http\Response;
use App\Service\PayChanguService;
use App\Service\UploadService;

$config = require dirname(__DIR__) . '/bootstrap/app.php';

Response::applyCorsHeaders();

$method = Request::method();
$path = Request::path();

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($path === '/' || $path === '/api/v1/health' || $path === '/api/v1/health/') {
    (new HealthController())->show($method);
    exit;
}

if ($path === '/api/v1/paychangu/mobile-money' || $path === '/api/v1/paychangu/mobile-money/') {
    (new PayChanguController(new PayChanguService()))->mobileMoney($method);
    exit;
}

if ($path === '/api/v1/paychangu/mobile-money/payments/initialize'
    || $path === '/api/v1/paychangu/mobile-money/payments/initialize/'
) {
    $payChanguConfig = require dirname(__DIR__) . '/config/paychangu.php';
    $service = new PayChanguService($payChanguConfig['secret_key']);
    $controller = new PayChanguController($service, $payChanguConfig['payment_api_token']);
    $controller->initializeMobileMoneyPayment($method);
    exit;
}

if ($path === '/api/v1/upload/profile' || $path === '/api/v1/upload/profile/') {
    $uploadController = new UploadController(new UploadService($config['uploads']));
    $uploadController->uploadProfile($method);
    exit;
}

if (preg_match('#^/uploads/profile/([a-zA-Z0-9_-]+\.(jpg|jpeg|png|gif|webp))$#i', $path, $matches) === 1) {
    $uploadController = new UploadController(new UploadService($config['uploads']));
    $uploadController->serveProfile($method, $matches[1]);
    exit;
}

Response::json(404, ['error' => 'Not Found']);
