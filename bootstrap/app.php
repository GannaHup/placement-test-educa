<?php

use DI\Bridge\Slim\App;
use DI\ContainerBuilder;
use Dotenv\Dotenv;
use Jenssegers\Blade\Blade;
use Medoo\Medoo;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Orderly\Controllers\PaymentController;
use Orderly\Infrastructure\Database;
use Orderly\Infrastructure\ErrorHandler;
use Orderly\Infrastructure\Problem;
use Orderly\Lib\Http\HttpClient;
use Orderly\Middleware\BrowserSession;
use Orderly\Services\Payment\MidtransGateway;
use Psr\Log\LoggerInterface;
use Slim\Handlers\Strategies\RequestResponse;

require_once dirname(__DIR__) . '/vendor/autoload.php';

require_once __DIR__ . '/environment.php';

Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

$app = new class extends App {
    protected function configureContainer(ContainerBuilder $builder)
    {
        $config = [];
        foreach (['app', 'auth', 'database', 'logging', 'payment', 'view'] as $name) {
            $config[$name] = require dirname(__DIR__) . '/config/' . $name . '.php';
        }
        $builder->addDefinitions([
            'config' => DI\value($config),
            'settings.determineRouteBeforeAppMiddleware' => true,
            'foundHandler' => DI\create(RequestResponse::class),
            Medoo::class => function () use ($config) {
                return Database::connect($config['database']);
            },
            BrowserSession::class => DI\create()->constructor($config['auth']['secure_cookie']),
            MidtransGateway::class => DI\create()->constructor(
                DI\get(HttpClient::class), $config['payment'], $config['app']['url']
            ),
            PaymentController::class => DI\autowire()->constructorParameter('clientKey', $config['payment']['client_key']),
            Blade::class => function () use ($config) {
                $cache = $config['view']['cache'];
                if (!is_dir($cache) && !@mkdir($cache, 0770, true) && !is_dir($cache)) {
                    throw new RuntimeException('Unable to create Blade cache directory.');
                }
                return new Blade($config['view']['templates'], $cache);
            },
            LoggerInterface::class => function () use ($config) {
                $file = new RotatingFileHandler($config['logging']['path'], $config['logging']['days'], Logger::DEBUG, true, 0660);
                $terminal = new StreamHandler('php://stderr');
                foreach ([$terminal, $file] as $handler) {
                    $handler->setFormatter(new JsonFormatter());
                }
                return new Logger('orderly', [$terminal, $file]);
            },
            'errorHandler' => DI\get(ErrorHandler::class),
            'phpErrorHandler' => DI\get(ErrorHandler::class),
            'notFoundHandler' => function (ErrorHandler $handler) {
                return function ($request, $response) use ($handler) {
                    return $handler($request, $response, new Problem('This page could not be found.', 404));
                };
            },
            'notAllowedHandler' => function (ErrorHandler $handler) {
                return function ($request, $response, $methods) use ($handler) {
                    return $handler($request, $response, new Problem('Method not allowed.', 405))
                        ->withHeader('Allow', implode(', ', $methods));
                };
            },
        ]);
    }
};
$app->add(BrowserSession::class);
$registerRoutes = require dirname(__DIR__) . '/routes/web.php';
$registerRoutes($app);
return $app;
