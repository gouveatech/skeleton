<?php

declare(strict_types=1);

/*
 * Runs the skeleton on a development checkout of gouveatech/framework, which is only read:
 *
 *     php tools/framework-check.php --framework=../framework --framework-sha=40-hex-public-commit
 *
 * A disposable copy of the skeleton requires the checkout and builds its application with FrameworkPreset
 * (tools/framework/Composition.php). It must install, pass every test and pass PHPStan. Exit code 2 means there is
 * no framework to test; it is never reported as success. The checkout must be clean and pinned to the expected public
 * commit so that an unrelated local branch cannot be mistaken for release evidence.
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
$actualSha = trim(run(['git', 'rev-parse', 'HEAD'], $framework));
if (!hash_equals($expectedSha, $actualSha)) {
    fail('NOT RUN: framework HEAD does not match the expected public SHA.');
}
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

fwrite(STDOUT, "The skeleton works on gouveatech/framework {$actualSha}.\n");
