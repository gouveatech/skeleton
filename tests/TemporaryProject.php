<?php

declare(strict_types=1);

namespace Tests;

use App\Bootstrap\WebApplication;
use FilesystemIterator;
use GouveaTech\Core\Environment\Environment;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/** A disposable copy of the editable project files, so tests can break them without touching the project. */
final class TemporaryProject
{
    public readonly string $root;

    public function __construct()
    {
        $this->root = str_replace('\\', '/', sys_get_temp_dir()) . '/skeleton-test-' . bin2hex(random_bytes(8));
        $source = dirname(__DIR__);
        foreach (['bootstrap', 'config', 'resources', 'routes'] as $directory) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($source . '/' . $directory, FilesystemIterator::SKIP_DOTS),
            );
            foreach ($files as $file) {
                if ($file instanceof SplFileInfo && $file->isFile()) {
                    $contents = file_get_contents($file->getPathname());
                    if ($contents === false) {
                        throw new RuntimeException('A project file could not be copied.');
                    }
                    $this->write(substr($file->getPathname(), strlen($source) + 1), $contents);
                }
            }
        }
        mkdir($this->root . '/storage/logs', 0777, true);
    }

    public function write(string $relativePath, string $contents): void
    {
        $path = $this->root . '/' . str_replace('\\', '/', $relativePath);
        if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0777, true)) {
            throw new RuntimeException('A temporary directory could not be created.');
        }
        if (file_put_contents($path, $contents) === false) {
            throw new RuntimeException('A temporary file could not be written.');
        }
    }

    /** @param array<string, string> $environment */
    public function application(array $environment = []): WebApplication
    {
        return WebApplication::create($this->root, new Environment($environment));
    }

    /** Everything the application logged to storage/logs. */
    public function logs(): string
    {
        $contents = '';
        foreach (glob($this->root . '/storage/logs/*.log') ?: [] as $file) {
            $contents .= (string) file_get_contents($file);
        }

        return $contents;
    }

    public function remove(): void
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            if ($file instanceof SplFileInfo) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
        }
        rmdir($this->root);
    }
}
