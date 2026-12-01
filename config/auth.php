<?php

return [
    'secure_cookie' => env_value('APP_ENV', 'production') === 'production' || env_value('SESSION_SECURE') === '1',
];
