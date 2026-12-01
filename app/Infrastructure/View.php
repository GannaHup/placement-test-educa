<?php

namespace Orderly\Infrastructure;

use Jenssegers\Blade\Blade;
use Psr\Http\Message\ResponseInterface;

final class View
{
    private $blade;

    public function __construct(Blade $blade)
    {
        $this->blade = $blade;
    }

    public function render(ResponseInterface $response, string $template, array $data = [], int $httpStatus = 200)
    {
        $html = $this->blade->make(str_replace('/', '.', $template), $data + [
            'user' => $_SESSION['user'] ?? null,
            'csrfToken' => $_SESSION['csrf'] ?? '',
            'title' => 'Orderly',
        ])->render();
        $response->getBody()->write($html);
        return $response->withHeader('Content-Type', 'text/html; charset=UTF-8')
            ->withHeader('Cache-Control', 'no-store')->withStatus($httpStatus);
    }
}
