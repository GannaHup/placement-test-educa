<?php

return [
    'server_key' => env_value('MIDTRANS_SERVER_KEY'),
    'client_key' => env_value('MIDTRANS_CLIENT_KEY'),
    'signature_secret_key' => env_value('MIDTRANS_SIGNATURE_SECRET_KEY'),
    'notification_url' => env_value('MIDTRANS_NOTIFICATION_URL'),
    'snap_url' => 'https://app.sandbox.midtrans.com',
    'api_url' => 'https://api.sandbox.midtrans.com',
];
