<?php

namespace Orderly\Middleware;

final class BrowserSession
{
    private $secure;

    public function __construct(bool $secure)
    {
        $this->secure = $secure;
    }

    public function __invoke($request, $response, $next)
    {
        $path = $request->getUri()->getPath();
        if ($path === '/webhooks/payment' || strpos($path, '/payments/return/') === 0) {
            return $next($request, $response);
        }
        session_name('orderly_session');
        session_set_cookie_params(0, '/', '', $this->secure, true);
        session_start();
        // PHP 7.2 predates native SameSite support. The response sets this cookie below.
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        $response = $next($request, $response);
        $id = session_id();
        $cookie = session_name() . '=' . $id . '; Path=/; HttpOnly; SameSite=Lax' . ($this->secure ? '; Secure' : '');
        if ($id === '') {
            $cookie .= '; Max-Age=0';
        }
        return $response->withHeader('Set-Cookie', $cookie);
    }
}
