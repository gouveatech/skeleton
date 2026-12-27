<?php

declare(strict_types=1);

/*
 * Creates a project from the committed package with "composer create-project", in a disposable directory and
 * with an empty Composer home, then uses it as a developer and as a production server would.
 */
require __DIR__ . '/support.php';

$root = dirname(__DIR__);
$work = temporaryDirectory();
mkdir($work . '/composer-home');
$environment = ['COMPOSER_HOME' => $work . '/composer-home'];

$project = createProject($root, $work, $environment);

check(is_file($project . '/.env'), '.env was created');
check(file_get_contents($project . '/.env') === file_get_contents($project . '/.env.example'), '.env is a copy of .env.example');
if (PHP_OS_FAMILY !== 'Windows') {
    $probe = $work . '/env-symlink-probe';
    if (!mkdir($probe . '/scripts', 0700, true)) {
        fail('The .env symlink probe directory could not be created.');
    }
    file_put_contents($probe . '/.env.example', "APP_ENV=production\nAPP_DEBUG=false\n");
    copy($root . '/scripts/create-env.php', $probe . '/scripts/create-env.php');
    $outside = $work . '/outside-env-target';
    if (!symlink($outside, $probe . '/.env')) {
        fail('The Linux .env symlink probe could not create its synthetic link.');
    }
    $log = $probe . '/result.log';
    $process = proc_open(
        [PHP_BINARY, 'scripts/create-env.php'],
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
        $pipes,
        $probe,
        null,
        ['bypass_shell' => true],
    );
    if (!is_resource($process)) {
        fail('The .env symlink probe process could not start.');
    }
    $probeStatus = proc_close($process);
    $probeOutput = (string) file_get_contents($log);
    check($probeStatus !== 0 && !file_exists($outside) && str_contains($probeOutput, 'symbolic link'), 'a dangling .env symlink is rejected without creating its target');
}
foreach (['.github', 'tools', 'docs', 'CHANGELOG.md'] as $internal) {
    check(!file_exists($project . '/' . $internal), $internal . ' is not distributed');
}
foreach (['.htaccess', '.gitignore', 'composer.lock', 'public/.htaccess', 'storage/logs/.gitignore', 'tests', 'phpunit.xml.dist', 'phpstan.neon.dist'] as $needed) {
    check(file_exists($project . '/' . $needed), $needed . ' is distributed');
}
check(
    hash_file('sha256', $project . '/composer.lock') === hash('sha256', run(['git', 'show', 'HEAD:composer.lock'], $root)),
    'composer.lock is the committed one',
);

$leaks = [];
$files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($project, FilesystemIterator::SKIP_DOTS),
    static fn (SplFileInfo $file): bool => $file->getFilename() !== 'vendor',
));
foreach ($files as $file) {
    if (!$file instanceof SplFileInfo || !$file->isFile()) {
        continue;
    }
    $contents = (string) file_get_contents($file->getPathname());
    if (preg_match('#(?<![A-Za-z])[A-Za-z]:[\\\\/]{1,2}(?:xampp|Users)|/home/[a-z]|/Users/[a-z]#i', $contents) === 1) {
        $leaks[] = $file->getPathname();
    }
}
check($leaks === [], 'no personal absolute path in the distributed files ' . implode(', ', $leaks));

foreach (['validate-metadata', 'lint', 'test', 'analyse'] as $script) {
    run([...composer(), 'run-script', $script], $project, $environment);
    check(true, 'composer ' . $script . ' passes in the created project');
}
$again = run([...composer(), 'install', '--dry-run', '--no-interaction'], $project, $environment);
check(str_contains($again, 'Nothing to install, update or remove'), 'installation matches composer.lock');

// Production: no development dependencies, authoritative autoload, no .env.
run([...composer(), 'install', '--no-dev', '--classmap-authoritative', '--no-interaction', '--no-progress'], $project, $environment);
unlink($project . '/.env');
check(!is_dir($project . '/vendor/phpunit'), 'development dependencies are absent in production');

$probe = stream_socket_server('tcp://127.0.0.1:0');
$name = $probe === false ? '' : (string) stream_socket_get_name($probe, false);
$port = (int) substr($name, (int) strrpos($name, ':') + 1);
if ($probe === false || $port === 0) {
    fail('No local port is available.');
}
fclose($probe);
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', 'public'],
    [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['file', $work . '/server.log', 'a'], 2 => ['file', $work . '/server.log', 'a']],
    $pipes,
    $project,
    null,
    ['bypass_shell' => true],
);
if (!is_resource($server)) {
    fail('The PHP server could not start.');
}
register_shutdown_function(static function () use ($server): void {
    proc_terminate($server);
    proc_close($server);
});

/** @return array{int, string} */
$get = static function (string $path) use ($port): array {
    $limit = microtime(true) + 15;
    do {
        $body = @file_get_contents('http://127.0.0.1:' . $port . $path, false, stream_context_create([
            'http' => ['ignore_errors' => true, 'timeout' => 20],
        ]));
        $status = $http_response_header[0] ?? '';
        if ($body !== false && preg_match('/ (\d{3})( |$)/', $status, $match) === 1) {
            return [(int) $match[1], $body];
        }
        usleep(100000);
    } while (microtime(true) < $limit);
    fail('The PHP server did not answer ' . $path);
};

[$status, $body] = $get('/');
check($status === 200 && str_contains($body, 'The application is running.'), 'GET / answers in production');
[$status, $body] = $get('/health');
check($status === 200 && $body === '{"status":"ok"}', 'GET /health answers in production');
check($get('/css/app.css')[0] === 200, 'public files are served');
foreach (['/.env.example', '/composer.json', '/config/app.php', '/..%2fcomposer.json', '/storage/logs/', '/missing'] as $path) {
    [$status, $body] = $get($path);
    check($status >= 400 && $status < 500 && !str_contains($body, 'gouveatech/'), $path . ' is not served (' . $status . ')');
}

fwrite(STDOUT, "Clean consumer check passed.\n");
