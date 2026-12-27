<?php

declare(strict_types=1);

/*
 * Serves a project created from Packagist, installed for production, and checks real HTTP answers:
 *
 *     php http-check.php path/to/project
 *
 * It adds a failing route and removes .env, so it is meant for a disposable project only.
 */
$project = realpath($argv[1] ?? '');
$check = static function (bool $condition, string $message): void {
    fwrite($condition ? STDOUT : STDERR, ($condition ? 'ok: ' : 'FAILED: ') . $message . "\n");
    if (!$condition) {
        exit(1);
    }
};
$check($project !== false && is_file($project . '/vendor/autoload.php'), 'the created project is installed');
$check(!is_dir($project . '/vendor/phpunit'), 'development dependencies are absent');

$routes = (string) file_get_contents($project . '/routes/web.php');
$failing = str_replace(
    "return static function (Router \$router): void {\n",
    "return static function (Router \$router): void {\n"
        . "    \$router->get('/fail', static function (): never {\n"
        . "        throw new RuntimeException('token=synthetic-published-secret');\n"
        . "    });\n",
    $routes,
);
$check($failing !== $routes && file_put_contents($project . '/routes/web.php', $failing) !== false, 'a failing route was added');
if (is_file($project . '/.env')) {
    unlink($project . '/.env');
}

$probe = stream_socket_server('tcp://127.0.0.1:0');
$name = $probe === false ? '' : (string) stream_socket_get_name($probe, false);
$port = (int) substr($name, (int) strrpos($name, ':') + 1);
$check($probe !== false && $port > 0, 'a local port is available');
fclose($probe);
$log = tempnam(sys_get_temp_dir(), 'skl');
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', 'public'],
    [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
    $pipes,
    $project,
    null,
    ['bypass_shell' => true],
);
$check(is_resource($server), 'the PHP server started');
register_shutdown_function(static function () use ($server): void {
    proc_terminate($server);
    proc_close($server);
});

/** @return array{int, string, string} status, headers, body */
$send = static function (string $method, string $path) use ($port, $check): array {
    $limit = microtime(true) + 15;
    do {
        $socket = @stream_socket_client('tcp://127.0.0.1:' . $port, $code, $message, 1);
        usleep($socket === false ? 100000 : 0);
    } while ($socket === false && microtime(true) < $limit);
    $check($socket !== false, 'the server accepts ' . $method . ' ' . $path);
    stream_set_timeout($socket, 20);
    fwrite($socket, "{$method} {$path} HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\n\r\n");
    [$head, $body] = explode("\r\n\r\n", (string) stream_get_contents($socket), 2) + [1 => ''];
    fclose($socket);

    return [(int) substr($head, 9, 3), strtolower($head), $body];
};

$expected = [
    ['GET', '/', 200, 'The application is running.'],
    ['GET', '/health', 200, '{"status":"ok"}'],
    ['GET', '/missing', 404, ''],
    ['POST', '/', 405, ''],
    ['GET', '/fail', 500, 'Internal Server Error'],
    ['GET', '/.env', 404, ''],
    ['GET', '/composer.json', 404, ''],
    ['GET', '/config/app.php', 404, ''],
    ['GET', '/storage/logs/', 404, ''],
    ['GET', '/%2e%2e/composer.json', 400, ''],
];
// Before PHP 8.4 the built-in server resolves "..", and answers by itself the 404 of a missing path that looks like a
// file: the application and its headers are not involved. Apache and Nginx are checked by their own job.
$answeredByTheServer = PHP_VERSION_ID < 80400
    ? ['/.env' => 404, '/composer.json' => 404, '/config/app.php' => 404, '/%2e%2e/composer.json' => 404]
    : [];
foreach ($expected as [$method, $path, $status, $text]) {
    [$actual, $head, $body] = $send($method, $path);
    $status = $answeredByTheServer[$path] ?? $status;
    $secured = true;
    $application = !isset($answeredByTheServer[$path]);
    foreach (['content-security-policy:', 'x-content-type-options:', 'referrer-policy:', 'permissions-policy:'] as $header) {
        $secured = $secured && (!$application || str_contains($head, $header));
    }
    $check(
        $actual === $status && $secured && ($text === '' || str_contains($body, $text))
            && !str_contains($body, 'synthetic-published-secret') && !str_contains($body, 'gouveatech/'),
        "{$method} {$path} answers {$status}" . ($application ? ' with the security headers' : ' from the server'),
    );
}
$check($send('GET', '/css/app.css')[0] === 200, 'public files are served');

$logs = '';
foreach (glob($project . '/storage/logs/*.log') ?: [] as $file) {
    $logs .= (string) file_get_contents($file);
}
$check(str_contains($logs, 'Unhandled exception.') && !str_contains($logs, 'synthetic-published-secret'), 'the failure is logged without its token');
