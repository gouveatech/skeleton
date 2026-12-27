<?php

declare(strict_types=1);

/*
 * Runs the skeleton on an exact commit contained in a clean canonical gouveatech/framework checkout, which is only read:
 *
 *     php tools/framework-check.php --framework=../framework --framework-sha=40-hex-public-commit
 *
 * A disposable copy of the skeleton adds that checkout as a temporary path repository, with version 0.1.0 assigned
 * only in the disposable manifest. The application itself calls FrameworkPreset directly. It must install, pass every
 * composer check and pass PHPStan. Exit code 2 means there is no framework to test; it is never reported as success.
 * The checkout must be clean and contain the requested commit in its history. The script exports that commit only,
 * so a newer release-preparation HEAD cannot change the tested API. The path repository is never written to the
 * committed package manifest or lock file; only the disposable consumer gets this repository and its generated lock.
 */
require __DIR__ . '/support.php';

$options = getopt('', ['framework:', 'framework-sha:']);
$path = is_array($options) && is_string($options['framework'] ?? null) ? $options['framework'] : '';
$expectedSha = is_array($options) && is_string($options['framework-sha'] ?? null) ? strtolower($options['framework-sha']) : '';
$framework = $path === '' ? false : realpath($path);
if ($framework === false || !is_file($framework . '/composer.json') || preg_match('/^[a-f0-9]{40}$/D', $expectedSha) !== 1) {
    fail('NOT RUN: provide --framework as a gouveatech/framework checkout and --framework-sha as its expected 40-character commit.', 2);
}
$name = readJson($framework . '/composer.json')['name'] ?? null;
if ($name !== 'gouveatech/framework') {
    fail('NOT RUN: that directory is not gouveatech/framework.', 2);
}
$actualSha = trim(run(['git', 'rev-parse', $expectedSha . '^{commit}'], $framework));
if (!hash_equals($expectedSha, $actualSha)) {
    fail('NOT RUN: the exact Framework commit is not available in that checkout.');
}
run(['git', 'merge-base', '--is-ancestor', $expectedSha, 'HEAD'], $framework);
$status = trim(run(['git', 'status', '--porcelain', '--untracked-files=all'], $framework));
if ($status !== '') {
    fail('NOT RUN: framework checkout has local changes or untracked files.');
}
$remote = trim(run(['git', 'remote', 'get-url', 'origin'], $framework));
if (preg_match('#^(?:https://github\\.com/gouveatech/framework(?:\\.git)?|git@github\\.com:gouveatech/framework(?:\\.git)?)$#iD', $remote) !== 1) {
    fail('NOT RUN: framework origin is not the canonical public repository.');
}

$root = dirname(__DIR__);
$work = temporaryDirectory();
mkdir($work . '/composer-home');
$environment = ['COMPOSER_HOME' => $work . '/composer-home'];
$frameworkSource = $work . '/framework-source';
if (!mkdir($frameworkSource, 0700)) {
    fail('The temporary Framework source directory could not be created.');
}
$frameworkArchive = $work . '/framework-source.tar';
run(['git', 'archive', '--format=tar', '--output=' . $frameworkArchive, $expectedSha], $framework);
(new PharData($frameworkArchive))->extractTo($frameworkSource, null, true);
unlink($frameworkArchive);
$project = createProject($root, $work, $environment, ['--no-install']);
overlayCandidateChanges($root, $project);

$manifest = readJson($project . '/composer.json');
// The public package keeps its stable ^0.1.0 requirement; this synthetic version exists only in the disposable copy.
$manifest['repositories'] = [
    [
        'type' => 'path',
        'url' => str_replace('\\', '/', $frameworkSource),
        'options' => ['symlink' => false, 'versions' => ['gouveatech/framework' => '0.1.0']],
    ],
];
file_put_contents($project . '/composer.json', json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
fwrite(STDOUT, run([...composer(), 'update', 'gouveatech/framework', '--no-interaction', '--no-progress'], $project, $environment));
foreach (['check'] as $script) {
    run([...composer(), 'run-script', $script], $project, $environment);
    check(true, 'composer ' . $script . ' passes on gouveatech/framework');
}
checkProductionHttp($project, $work, $environment);

fwrite(STDOUT, "The skeleton works on gouveatech/framework {$actualSha}.\n");

/** @param array<string, string> $environment */
function checkProductionHttp(string $project, string $work, array $environment): void
{
    run([...composer(), 'install', '--no-dev', '--classmap-authoritative', '--no-interaction', '--no-progress'], $project, $environment);
    $autoload = $project . '/vendor/autoload.php';
    $probe = 'require ' . var_export($autoload, true) . '; exit(class_exists("App\\Bootstrap\\WebApplication") && class_exists("GouveaTech\\Framework\\FrameworkPreset") ? 0 : 1);';
    run([PHP_BINARY, '-r', $probe], $project, $environment);
    check(!is_dir($project . '/vendor/phpunit'), 'production install omits development dependencies');
    check(true, 'production autoload resolves Skeleton and Framework classes authoritatively');

    $routes = <<<'PHP'
        <?php

        declare(strict_types=1);

        use App\Http\Controllers\HealthController;
        use App\Http\Controllers\HomeController;
        use GouveaTech\Http\Routing\ControllerAction;
        use GouveaTech\Http\Routing\Router;

        return static function (Router $router): void {
            $router->get('/', new ControllerAction(HomeController::class, 'index'))->name('home');
            $router->get('/health', new ControllerAction(HealthController::class, 'show'))->name('health');
            $router->get('/fail', static function (): never {
                throw new RuntimeException('token=synthetic-framework-secret');
            });
        };
        PHP;
    if (file_put_contents($project . '/routes/web.php', $routes) !== strlen($routes)) {
        fail('The synthetic HTTP failure route could not be written.');
    }
    $probeSocket = stream_socket_server('tcp://127.0.0.1:0');
    $address = $probeSocket === false ? '' : (string) stream_socket_get_name($probeSocket, false);
    $port = (int) substr($address, (int) strrpos($address, ':') + 1);
    if ($probeSocket === false || $port < 1) {
        fail('No local port is available for the Framework consumer.');
    }
    fclose($probeSocket);
    $serverLog = $work . '/framework-http.log';
    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', 'public'],
        [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['file', $serverLog, 'a'], 2 => ['file', $serverLog, 'a']],
        $pipes,
        $project,
        $environment + getenv(),
        ['bypass_shell' => true],
    );
    if (!is_resource($server)) {
        fail('The disposable PHP HTTP server could not start.');
    }

    try {
        /** @return array{int, string} */
        $get = static function (string $path) use ($port): array {
            $deadline = microtime(true) + 15;
            do {
                $body = @file_get_contents('http://127.0.0.1:' . $port . $path, false, stream_context_create([
                    'http' => ['ignore_errors' => true, 'timeout' => 20],
                ]));
                $statusLine = $http_response_header[0] ?? '';
                if ($body !== false && preg_match('/ (\d{3})( |$)/', $statusLine, $match) === 1) {
                    return [(int) $match[1], $body];
                }
                usleep(100000);
            } while (microtime(true) < $deadline);
            fail('The disposable PHP server did not answer ' . $path . '.');
        };

        [$status, $body] = $get('/');
        check($status === 200 && str_contains($body, 'The application is running.'), 'GET / returns the application response');
        [$status, $body] = $get('/health');
        check($status === 200 && $body === '{"status":"ok"}', 'GET /health returns the health response');
        [$status, $body] = $get('/missing');
        check($status === 404 && !str_contains($body, 'gouveatech/'), 'GET /missing returns a safe 404');
        [$status, $body] = $get('/fail');
        check($status === 500 && $body === 'Internal Server Error', 'GET /fail returns a generic 500');
        check(!str_contains($body, 'synthetic-framework-secret'), 'error detail is absent from the HTTP response');
        $logs = '';
        foreach (glob($project . '/storage/logs/*.log') ?: [] as $logFile) {
            $logs .= (string) file_get_contents($logFile);
        }
        check(!str_contains($logs, 'synthetic-framework-secret'), 'synthetic token is redacted from application logs');
        foreach (['/.env.example', '/composer.json', '/config/app.php', '/..%2fcomposer.json', '/storage/logs/'] as $path) {
            [$status, $body] = $get($path);
            check($status >= 400 && $status < 500 && !str_contains($body, 'gouveatech/'), $path . ' remains private');
        }
    } finally {
        proc_terminate($server);
        proc_close($server);
    }
}

/** Applies only this repository's current tracked changes and non-ignored new files to the disposable project. */
function overlayCandidateChanges(string $root, string $project): void
{
    $tracked = explode("\0", run(['git', 'diff', '--name-only', '-z', 'HEAD'], $root));
    $untracked = explode("\0", run(['git', 'ls-files', '--others', '--exclude-standard', '-z'], $root));
    foreach (array_unique([...$tracked, ...$untracked]) as $relative) {
        if ($relative === '') {
            continue;
        }
        $normalized = str_replace('\\', '/', $relative);
        if (str_starts_with($normalized, '/') || preg_match('/^[a-z]:/iD', $normalized) === 1
            || preg_match('#(?:^|/)\.\.(?:/|$)#', $normalized) === 1) {
            fail('A changed path cannot be copied outside the Skeleton project.');
        }

        $source = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        $target = $project . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
        if (!is_file($source)) {
            if (is_link($target) || (file_exists($target) && !unlink($target))) {
                fail('A removed candidate file could not be removed from the disposable project.');
            }
            continue;
        }
        $resolvedSource = realpath($source);
        $resolvedRoot = realpath($root);
        if (is_link($source) || $resolvedSource === false || $resolvedRoot === false
            || !str_starts_with(strtolower($resolvedSource), strtolower(rtrim($resolvedRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) {
            fail('A candidate source path resolved outside the Skeleton project.');
        }
        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0777, true) && !is_dir(dirname($target))) {
            fail('A disposable candidate directory could not be created.');
        }
        if (is_link($target) || !copy($source, $target)) {
            fail('A candidate file could not be copied into the disposable project.');
        }
    }
}
