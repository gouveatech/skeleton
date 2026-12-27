<?php

declare(strict_types=1);

// Shared by the maintenance tools. Nothing here is part of a generated project.

function fail(string $message, int $code = 1): never
{
    fwrite(STDERR, $message . "\n");
    exit($code);
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        fail('FAILED: ' . $message);
    }
    fwrite(STDOUT, 'ok: ' . $message . "\n");
}

/**
 * Runs a command without a shell and returns its combined output; any failure stops the tool.
 *
 * @param list<string> $command
 * @param array<string, string> $environment
 */
function run(array $command, string $directory, array $environment = []): string
{
    $log = tempnam(sys_get_temp_dir(), 'skl');
    if ($log === false) {
        fail('A temporary file could not be created.');
    }
    $process = proc_open(
        $command,
        [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
        $pipes,
        $directory,
        $environment + getenv(),
        ['bypass_shell' => true],
    );
    $status = is_resource($process) ? proc_close($process) : -1;
    $output = (string) file_get_contents($log);
    unlink($log);
    if ($status !== 0) {
        fail('Command failed (' . $status . '): ' . implode(' ', $command) . "\n" . $output);
    }

    return $output;
}

/** @return list<string> the command that runs Composer with this same PHP */
function composer(): array
{
    $candidates = [(string) getenv('COMPOSER_BINARY')];
    foreach (explode(PATH_SEPARATOR, (string) getenv('PATH')) as $directory) {
        $candidates[] = $directory . '/composer.phar';
        $candidates[] = $directory . '/composer';
    }
    foreach ($candidates as $candidate) {
        // A shell or .bat wrapper is not a phar and cannot be executed by PHP.
        if ($candidate !== '' && is_file($candidate) && str_contains((string) file_get_contents($candidate, false, null, 0, 4096), 'Phar')) {
            return [PHP_BINARY, $candidate];
        }
    }
    fail('Composer was not found as a phar. Set COMPOSER_BINARY to its path.');
}

function temporaryDirectory(): string
{
    $base = realpath(sys_get_temp_dir());
    if ($base === false) {
        fail('The system temporary directory could not be resolved.');
    }
    $nonce = bin2hex(random_bytes(16));
    $directory = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'skeleton-check-' . $nonce;
    if (!mkdir($directory, 0700)) {
        fail('A temporary directory could not be created.');
    }
    if (file_put_contents($directory . DIRECTORY_SEPARATOR . '.skeleton-check-owner', $nonce, LOCK_EX) !== strlen($nonce)) {
        rmdir($directory);
        fail('The temporary directory ownership marker could not be written.');
    }
    register_shutdown_function(static function () use ($directory): void {
        // Registered from inside a shutdown function to run last, after any server using the directory has stopped.
        register_shutdown_function(static function () use ($directory): void {
            removeTree($directory);
        });
    });

    return $directory;
}

function removeTree(string $directory): void
{
    $base = realpath(sys_get_temp_dir());
    $resolved = realpath($directory);
    $name = basename($directory);
    $marker = $resolved === false ? '' : $resolved . DIRECTORY_SEPARATOR . '.skeleton-check-owner';
    if ($base === false || $resolved === false || is_link($directory)
        || !preg_match('/^skeleton-check-[a-f0-9]{32}$/D', $name)
        || strtolower(dirname($resolved)) !== strtolower($base)
        || is_link($marker) || !is_file($marker)
        || file_get_contents($marker) !== substr($name, strlen('skeleton-check-'))) {
        throw new RuntimeException('Refusing to remove an unmarked or unexpected temporary directory.');
    }
    removeTreeContents($resolved);
    if (!rmdir($resolved)) {
        throw new RuntimeException('A temporary directory could not be removed.');
    }
}

function removeTreeContents(string $directory): void
{
    foreach (new FilesystemIterator($directory, FilesystemIterator::SKIP_DOTS) as $item) {
        if (!$item instanceof SplFileInfo) {
            continue;
        }
        $path = $item->getPathname();
        if ($item->isLink() || !$item->isDir()) {
            if (!unlink($path)) {
                throw new RuntimeException('A temporary file or symbolic link could not be removed.');
            }
            continue;
        }
        removeTreeContents($path);
        if (!rmdir($path)) {
            throw new RuntimeException('A temporary subdirectory could not be removed.');
        }
    }
}

/** The package exactly as Composer would download it: the committed files minus export-ignore. */
function packageArchive(string $root, string $target): void
{
    run(['git', 'archive', '--format=zip', '--output=' . $target, 'HEAD'], $root);
}

/** @return array<array-key, mixed> */
function readJson(string $file): array
{
    $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

    return is_array($data) ? $data : fail($file . ' is not a JSON object.');
}

/**
 * Creates a project with the real "composer create-project", from the archive and an empty Composer home.
 *
 * @param array<string, string> $environment
 * @param list<string> $options
 */
function createProject(string $root, string $work, array $environment, array $options = []): string
{
    packageArchive($root, $work . '/package.zip');
    $package = readJson($root . '/composer.json');
    $repository = json_encode([
        'type' => 'package',
        'package' => [
            'name' => 'gouveatech/skeleton',
            'version' => 'dev-main',
            'type' => 'project',
            'require' => $package['require'] ?? [],
            'dist' => ['type' => 'zip', 'url' => $work . '/package.zip'],
        ],
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    fwrite(STDOUT, run([
        ...composer(), 'create-project', '--no-interaction', '--no-progress', '--stability=dev',
        '--repository=' . $repository, ...$options, 'gouveatech/skeleton', $work . '/project',
    ], $work, $environment));

    return $work . '/project';
}
