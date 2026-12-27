<?php

declare(strict_types=1);

// Runs once after "composer create-project". An existing .env is never replaced.
$root = dirname(__DIR__);
if (file_exists($root . '/.env')) {
    exit(0);
}
if (!copy($root . '/.env.example', $root . '/.env')) {
    fwrite(STDERR, "The .env file could not be created. Copy .env.example to .env by hand.\n");
    exit(1);
}
fwrite(STDOUT, "Created .env from .env.example.\n");
