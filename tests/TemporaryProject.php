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
    private readonly string $marker;

    public function __construct()
    {
        $base = realpath(sys_get_temp_dir());
        if ($base === false) {
            throw new RuntimeException('The system temporary directory could not be resolved.');
        }
        $this->marker = bin2hex(random_bytes(16));
        $this->root = rtrim(str_replace('\\', '/', $base), '/') . '/skeleton-test-' . $this->marker;
        if (!mkdir($this->root, 0700)) {
            throw new RuntimeException('A temporary project directory could not be created.');
        }
        if (file_put_contents($this->root . '/.skeleton-test-owner', $this->marker, LOCK_EX) !== strlen($this->marker)) {
            @unlink($this->root . '/.skeleton-test-owner');
            rmdir($this->root);
            throw new RuntimeException('The temporary project marker could not be written.');
        }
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
        if (!mkdir($this->root . '/storage/logs', 0777, true)) {
            throw new RuntimeException('The temporary storage directory could not be created.');
        }
    }

    public function write(string $relativePath, string $contents): void
    {
        $relativePath = str_replace('\\', '/', $relativePath);
        if ($relativePath === '' || str_starts_with($relativePath, '/') || preg_match('#(?:^|/)\.\.?(/|$)|:#', $relativePath) === 1) {
            throw new RuntimeException('A temporary project path must stay inside its root.');
        }
        $path = $this->root . '/' . $relativePath;
        if (!is_dir(dirname($path)) && !mkdir(dirname($path), 0777, true)) {
            throw new RuntimeException('A temporary directory could not be created.');
        }
        $base = realpath($this->root);
        $parent = realpath(dirname($path));
        if ($base === false || $parent === false
            || !str_starts_with(strtolower($parent . DIRECTORY_SEPARATOR), strtolower(rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))
            || is_link($path)) {
            throw new RuntimeException('A temporary project path resolved outside its root or through a symbolic link.');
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
        $base = realpath(sys_get_temp_dir());
        $resolved = realpath($this->root);
        $markerPath = $this->root . '/.skeleton-test-owner';
        if ($base === false || $resolved === false || is_link($this->root)
            || strtolower(dirname($resolved)) !== strtolower($base)
            || preg_match('/^skeleton-test-[a-f0-9]{32}$/D', basename($resolved)) !== 1
            || is_link($markerPath) || file_get_contents($markerPath) !== $this->marker) {
            throw new RuntimeException('Refusing to remove an unmarked or unexpected temporary project.');
        }
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            if ($file instanceof SplFileInfo) {
                if ($file->isLink() || !$file->isDir()) {
                    if (!unlink($file->getPathname())) {
                        throw new RuntimeException('A temporary project file or symbolic link could not be removed.');
                    }
                } elseif (!rmdir($file->getPathname())) {
                    throw new RuntimeException('A temporary project directory could not be removed.');
                }
            }
        }
        if (!rmdir($resolved)) {
            throw new RuntimeException('The temporary project root could not be removed.');
        }
    }
}
