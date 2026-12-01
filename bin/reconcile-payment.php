<?php

use Orderly\Infrastructure\Problem;
use Orderly\Services\PaymentService;

$app = require dirname(__DIR__) . '/bootstrap/app.php';
if ($argc !== 2) {
    fwrite(STDERR, "Usage: composer payment:reconcile -- PAY-reference\n");
    exit(1);
}
try {
    $app->getContainer()->get(PaymentService::class)->reconcile($argv[1]);
    echo "Payment reconciled with Midtrans. Refresh the order to view its status.\n";
} catch (Throwable $error) {
    fwrite(STDERR, ($error instanceof Problem ? $error->getMessage() : 'Payment reconciliation failed.') . "\n");
    exit(1);
}
