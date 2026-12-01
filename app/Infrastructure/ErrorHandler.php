<?php

namespace Orderly\Infrastructure;

use Psr\Log\LoggerInterface;

final class ErrorHandler
{
    private $logger;
    private $view;

    public function __construct(LoggerInterface $logger, View $view)
    {
        $this->logger = $logger;
        $this->view = $view;
    }

    public function __invoke($request, $response, \Throwable $error)
    {
        $status = $error instanceof Problem ? $error->getCode() : 500;
        $message = $error instanceof Problem ? $error->getMessage() : 'Something went wrong. Please try again.';
        $id = bin2hex(random_bytes(12));
        $route = $request->getAttribute('route');
        $this->logger->log($status >= 500 ? 'error' : 'notice', 'HTTP request failed', [
            'request_id' => $id, 'route' => $route ? $route->getPattern() : 'unmatched',
            'method' => $request->getMethod(), 'status' => $status, 'error_type' => get_class($error),
            'source' => basename($error->getFile()) . ':' . $error->getLine(),
        ]);
        $response = $response->withHeader('X-Request-ID', $id)->withHeader('Cache-Control', 'no-store');
        if ($request->getUri()->getPath() === '/webhooks/payment'
            || strpos($request->getHeaderLine('Accept'), 'application/json') !== false) {
            return $response->withJson(['error' => $message], $status);
        }
        try {
            return $this->view->render($response, 'error', [
                'title' => 'Request unavailable', 'code' => $status, 'message' => $message,
            ], $status);
        } catch (\Throwable $renderError) {
            $response->getBody()->write('<h1>Request unavailable</h1>');
            return $response->withStatus($status)->withHeader('Content-Type', 'text/html; charset=UTF-8');
        }
    }
}
