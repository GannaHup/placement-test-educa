<?php

namespace Orderly\Middleware;

use Orderly\Infrastructure\Problem;

final class VerifyCsrf
{
    public function __invoke($request, $response, $next)
    {
        if ($request->getMethod() === 'POST') {
            $body = (array) $request->getParsedBody();
            if (!is_string($body['_csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $body['_csrf'])) {
                throw new Problem('Your form has expired. Go back and reload the page.', 403);
            }
        }
        return $next($request, $response);
    }
}
