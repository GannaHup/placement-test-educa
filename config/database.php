<?php

return [
    'host' => env_value('DB_HOST', '127.0.0.1'),
    'port' => (int) env_value('DB_PORT', '3306'),
    'name' => env_value('DB_NAME', 'orderly'),
    'user' => env_value('DB_USER', 'orderly'),
    'password' => env_value('DB_PASSWORD'),
];
