<?php

$root = dirname(__DIR__);
chdir($root);
if (count($argv) > 1) {
    fwrite(STDERR, "Usage: php bin/serve.php (no arguments).\n");
    exit(1);
}

$app = require $root . '/bootstrap/app.php';
$container = $app->getContainer();
$config = $container->get('config');
if ($config['app']['environment'] !== 'development') {
    fwrite(STDERR, "Local listeners require development mode.\n");
    exit(1);
}

$children = [];
register_shutdown_function(function () use (&$children) {
    // Listeners are appended after this callback is registered.
    /** @var resource[] $children */
    foreach ($children as $child) {
        proc_terminate($child);
        proc_close($child);
    }
});
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    pcntl_signal(SIGTERM, function () { exit(143); });
    pcntl_signal(SIGINT, function () { exit(130); });
}
// Preserve extensions and host settings from the installed PHP configuration.
$phpCommand = 'exec ' . escapeshellarg(PHP_BINARY);
foreach (parse_ini_file($root . '/bootstrap/runtime.ini', false, INI_SCANNER_RAW) as $name => $value) {
    $phpCommand .= ' -d ' . escapeshellarg($name . '=' . $value);
}
foreach (['port', 'webhook_port'] as $role) {
    $address = '127.0.0.1:' . $config['app'][$role];
    $probe = @stream_socket_server('tcp://' . $address, $errno, $message);
    if (!$probe) {
        fwrite(STDERR, "Cannot listen on $address ($message).\n");
        exit(1);
    }
    fclose($probe);
    putenv('ORDERLY_WEBHOOK_ONLY=' . ($role === 'webhook_port' ? '1' : '0'));
    $command = $phpCommand . ' -S ' . escapeshellarg($address) . ' -t public bin/router.php';
    $child = proc_open($command, [STDIN, STDOUT, STDERR], $pipes);
    if (!is_resource($child)) {
        throw new RuntimeException('Unable to start the development listener.');
    }
    $children[] = $child;
    $ready = false;
    for ($attempt = 0; $attempt < 50; $attempt++) {
        if (!proc_get_status($child)['running']) {
            break;
        }
        $socket = @stream_socket_client('tcp://' . $address, $errno, $message, 0.15);
        if ($socket) {
            fclose($socket);
            $ready = true;
            break;
        }
        usleep(100000);
    }
    if (!$ready) {
        throw new RuntimeException('Listener failed to start at ' . $address);
    }
}
echo 'Orderly is ready at http://127.0.0.1:' . $config['app']['port'] . "/login\n";
while (true) {
    foreach ($children as $child) {
        if (!proc_get_status($child)['running']) {
            fwrite(STDERR, "A development listener stopped.\n");
            exit(1);
        }
    }
    sleep(1);
}
