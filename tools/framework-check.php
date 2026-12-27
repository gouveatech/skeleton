<?php

declare(strict_types=1);

/*
 * Runs the skeleton on a development checkout of gouveatech/framework, which is only read:
 *
 *     php tools/framework-check.php --framework=../framework
 *
 * A disposable copy of the skeleton requires the checkout and builds its application with FrameworkPreset
 * (tools/framework/Composition.php). It must install, pass every test and pass PHPStan. Exit code 2 means there is
 * no framework to test; it is never reported as success.
 */
require __DIR__ . '/support.php';

$options = getopt('', ['framework:']);
$path = is_array($options) && is_string($options['framework'] ?? null) ? $options['framework'] : '';
$framework = $path === '' ? false : realpath($path);
if ($framework === false || !is_file($framework . '/composer.json')) {
    fail('NOT RUN: --framework must be a checkout of gouveatech/framework with a composer.json.', 2);
}
$name = readJson($framework . '/composer.json')['name'] ?? null;
if ($name !== 'gouveatech/framework') {
    fail('NOT RUN: that directory is not gouveatech/framework.', 2);
}

$root = dirname(__DIR__);
$work = temporaryDirectory();
mkdir($work . '/composer-home');
$environment = ['COMPOSER_HOME' => $work . '/composer-home'];
$project = createProject($root, $work, $environment, ['--no-install']);

$manifest = readJson($project . '/composer.json');
$requirements = is_array($manifest['require'] ?? null) ? $manifest['require'] : [];
$requirements['gouveatech/framework'] = '*@dev';
$manifest['require'] = $requirements;
// Copied, not linked: nothing run here can write to the checkout.
$manifest['repositories'] = [
    ['type' => 'path', 'url' => str_replace('\\', '/', $framework), 'options' => ['symlink' => false]],
];
file_put_contents($project . '/composer.json', json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
unlink($project . '/composer.lock');
copy(__DIR__ . '/framework/Composition.php', $project . '/app/Bootstrap/Composition.php');

fwrite(STDOUT, run([...composer(), 'update', '--no-interaction', '--no-progress'], $project, $environment));
foreach (['lint', 'test', 'analyse'] as $script) {
    run([...composer(), 'run-script', $script], $project, $environment);
    check(true, 'composer ' . $script . ' passes on gouveatech/framework');
}

fwrite(STDOUT, "The skeleton works on this gouveatech/framework checkout.\n");
