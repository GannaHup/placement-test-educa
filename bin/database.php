<?php

use Orderly\Infrastructure\CatalogSeeder;
use Orderly\Infrastructure\Migrations;

$app = require dirname(__DIR__) . '/bootstrap/app.php';
$container = $app->getContainer();
try {
    switch ($argv[1] ?? '') {
        case 'migrate':
            $container->get(Migrations::class)->migrate();
            echo "Database is up to date.\n";
            break;
        case 'status':
            foreach ($container->get(Migrations::class)->status() as $name => $status) {
                echo "$status  $name\n";
            }
            break;
        case 'seed':
            $container->get(CatalogSeeder::class)->run();
            echo "Product catalog is available.\n";
            break;
        default:
            throw new RuntimeException('Expected migrate, status or seed.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error instanceof PDOException ? "Database operation failed. Check access and schema.\n" : $error->getMessage() . "\n");
    exit(1);
}
