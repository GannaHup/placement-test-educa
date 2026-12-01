<?php

namespace Orderly\Middleware;

use Orderly\Repositories\AccountRepository;

final class RequireLogin
{
    private $accounts;

    public function __construct(AccountRepository $accounts)
    {
        $this->accounts = $accounts;
    }

    public function __invoke($request, $response, $next)
    {
        if (!empty($_SESSION['user'])) {
            $user = $this->accounts->byId((int) $_SESSION['user']['id']);
            if ($user) {
                $_SESSION['user'] = $user;
            } else {
                unset($_SESSION['user']);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                session_regenerate_id(true);
            }
        }
        if (empty($_SESSION['user'])) {
            if (strpos($request->getHeaderLine('Accept'), 'application/json') !== false) {
                return $response->withJson(['error' => 'Sign in to check this payment.'], 401)
                    ->withHeader('Cache-Control', 'no-store');
            }
            return $response->withRedirect('/login', 303);
        }
        return $next($request->withAttribute('userId', (int) $_SESSION['user']['id']), $response);
    }
}
