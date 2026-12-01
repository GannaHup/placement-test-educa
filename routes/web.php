<?php

use Orderly\Controllers\AuthController;
use Orderly\Controllers\PaymentController;
use Orderly\Controllers\WorkspaceController;
use Orderly\Middleware\RequireLogin;
use Orderly\Middleware\VerifyCsrf;
use Slim\App;

return function (App $app) {
    $app->get('/', function ($request, $response) {
        return $response->withRedirect('/dashboard', 303);
    });
    $app->get('/login', [AuthController::class, 'form']);
    $app->post('/login', [AuthController::class, 'login'])->add(VerifyCsrf::class);
    $app->get('/register', [AuthController::class, 'registrationForm']);
    $app->post('/register', [AuthController::class, 'register'])->add(VerifyCsrf::class);
    $app->post('/webhooks/payment', [PaymentController::class, 'webhook']);
    $app->get('/webhooks/payment', function ($request, $response) {
        return $response->withJson(['available' => true])->withHeader('Cache-Control', 'no-store');
    });
    $app->get('/payments/return/{reference:PAY-[A-F0-9]{24}}', [PaymentController::class, 'returned']);
    $app->group('', function (App $app) {
        $app->post('/logout', [AuthController::class, 'logout']);
        $app->get('/dashboard', [WorkspaceController::class, 'dashboard']);
        $app->get('/products', [WorkspaceController::class, 'products']);
        $app->get('/orders', [WorkspaceController::class, 'history']);
        $app->get('/orders/create', [WorkspaceController::class, 'form']);
        $app->post('/orders', [WorkspaceController::class, 'create']);
        $order = '/orders/{id:[1-9][0-9]*}';
        $app->get($order, [WorkspaceController::class, 'detail']);
        $app->get($order . '/payment', [PaymentController::class, 'page']);
        $app->post($order . '/payment', [PaymentController::class, 'start']);
        $app->get($order . '/payment/status', [PaymentController::class, 'status']);
        $app->get($order . '/result', [PaymentController::class, 'result']);
    })->add(VerifyCsrf::class)->add(RequireLogin::class);
};
