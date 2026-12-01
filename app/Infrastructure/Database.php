<?php

namespace Orderly\Infrastructure;

use Medoo\Medoo;

final class Database
{
    public static function connect(array $config): Medoo
    {
        return new Medoo([
            'database_type' => 'mysql', 'server' => $config['host'], 'port' => $config['port'],
            'database_name' => $config['name'], 'username' => $config['user'],
            'password' => $config['password'], 'charset' => 'utf8mb4',
            'option' => [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_EMULATE_PREPARES => false, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC],
            'command' => ["SET time_zone = '+00:00'"]
        ]);
    }
}
