<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (getenv('ORDERLY_WEBHOOK_ONLY') === '1') {
    $methods = [];
    if ($path === '/webhooks/payment') {
        $methods = ['GET', 'HEAD', 'POST'];
    } elseif (preg_match('~^/payments/return/PAY-[A-F0-9]{24}$~D', $path)) {
        $methods = ['GET'];
    }
    if (!$methods) {
        http_response_code(404);
        return;
    }
    if (!in_array($_SERVER['REQUEST_METHOD'], $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        http_response_code(405);
        return;
    }
} elseif (strpos($path, '/assets/') === 0) {
    $public = dirname(__DIR__) . '/public';
    $asset = realpath($public . rawurldecode($path));
    if ($asset && strpos($asset, $public . '/assets/') === 0 && is_file($asset)) {
        return false;
    }
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require dirname(__DIR__) . '/public/index.php';
