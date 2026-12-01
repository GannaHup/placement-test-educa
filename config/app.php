<?php

return [
    'environment' => env_value('APP_ENV', 'production'),
    'url' => env_value('APP_URL', 'http://127.0.0.1:8080'),
    'port' => (int) env_value('APP_PORT', '8080'),
    'webhook_port' => (int) env_value('WEBHOOK_PORT', '8081'),
];
