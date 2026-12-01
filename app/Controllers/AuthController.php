<?php

namespace Orderly\Controllers;

use Orderly\Infrastructure\Problem;
use Orderly\Infrastructure\View;
use Orderly\Lib\Http\FormInput;
use Orderly\Services\AuthService;

final class AuthController
{
    private $view;
    private $auth;

    public function __construct(View $view, AuthService $auth)
    {
        $this->view = $view;
        $this->auth = $auth;
    }

    public function form($req, $res)
    {
        if (!empty($_SESSION['user'])) {
            return $res->withRedirect('/dashboard', 303);
        }
        return $this->view->render($res, 'auth/login', ['title' => 'Sign in']);
    }

    public function login($req, $res)
    {
        $body = (array) $req->getParsedBody();
        $email = FormInput::text($body, 'email');
        try {
            $user = $this->auth->verify($email, FormInput::text($body, 'password'), $req->getServerParam('REMOTE_ADDR', ''));
        } catch (Problem $error) {
            return $this->view->render($res, 'auth/login', ['title' => 'Sign in', 'email' => $email,
                'error' => $error->getMessage()], $error->getCode());
        }
        return $this->signIn($user, $res);
    }

    public function registrationForm($req, $res)
    {
        if (!empty($_SESSION['user'])) {
            return $res->withRedirect('/dashboard', 303);
        }
        return $this->view->render($res, 'auth/register', ['title' => 'Create account']);
    }

    public function register($req, $res)
    {
        if (!empty($_SESSION['user'])) {
            return $res->withRedirect('/dashboard', 303);
        }
        $body = (array) $req->getParsedBody();
        $name = FormInput::text($body, 'name');
        $email = FormInput::text($body, 'email');
        try {
            $user = $this->auth->register($name, $email, FormInput::text($body, 'password'),
                FormInput::text($body, 'password_confirmation'), $req->getServerParam('REMOTE_ADDR', ''));
        } catch (Problem $error) {
            return $this->view->render($res, 'auth/register', ['title' => 'Create account', 'name' => $name,
                'email' => $email, 'error' => $error->getMessage()], $error->getCode());
        }
        return $this->signIn($user, $res);
    }

    private function signIn(array $user, $res)
    {
        session_regenerate_id(true);
        $_SESSION = ['user' => $user, 'csrf' => bin2hex(random_bytes(32))];
        return $res->withRedirect('/dashboard', 303);
    }

    public function logout($req, $res)
    {
        $_SESSION = [];
        session_destroy();
        return $res->withRedirect('/login', 303);
    }
}
