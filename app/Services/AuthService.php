<?php

namespace Orderly\Services;

use Orderly\Infrastructure\Problem;
use Orderly\Repositories\AccountRepository;

final class AuthService
{
    private $accounts;
    public function __construct(AccountRepository $accounts)
    {
        $this->accounts = $accounts;
    }
    public function register(string $name, string $email, string $password, string $confirmation, string $ip): array
    {
        if ($this->accounts->countAttempt(hash('sha256', 'register|' . $ip)) > 8) {
            throw new Problem('Too many registration attempts. Try again in ten minutes.', 429);
        }
        $name = trim($name);
        $email = strtolower(trim($email));
        if (!mb_check_encoding($name, 'UTF-8') || $name === '' || mb_strlen($name, 'UTF-8') > 100) {
            throw new Problem('Enter a name between 1 and 100 characters.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new Problem('Enter a valid email address up to 190 characters.');
        }
        if (!mb_check_encoding($password, 'UTF-8') || mb_strlen($password, 'UTF-8') < 8
            || strlen($password) > 72 || strpos($password, "\0") !== false) {
            throw new Problem('Use a password with at least 8 characters and no more than 72 bytes.');
        }
        if (!hash_equals($password, $confirmation)) {
            throw new Problem('The password confirmation does not match.');
        }
        if ($this->accounts->find($email)) {
            throw new Problem('This email address is already registered. Sign in instead.');
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        if (!is_string($hash)) {
            throw new \RuntimeException('Unable to hash the account password.');
        }
        try {
            return $this->accounts->create($name, $email, $hash);
        } catch (\PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new Problem('This email address is already registered. Sign in instead.');
            }
            throw $error;
        }
    }
    public function verify(string $email, string $password, string $ip): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || !$password
            || strlen($password) > 72 || strpos($password, "\0") !== false) {
            throw new Problem('Enter a valid email address and password.');
        }
        $bucket = hash('sha256', $ip . '|' . $email);
        if ($this->accounts->countAttempt($bucket) > 8) {
            throw new Problem('Too many attempts. Try again in ten minutes.', 429);
        }
        $user = $this->accounts->find($email);
        // Match the bcrypt cost of a failed sign-in even when no account exists.
        if (!$user) {
            password_hash($password, PASSWORD_BCRYPT);
        }
        if (!$user || !password_verify($password, $user['password'])) {
            throw new Problem('The email or password is incorrect.', 401);
        }
        $this->accounts->clear($bucket);
        unset($user['password']);
        return $user;
    }
}
