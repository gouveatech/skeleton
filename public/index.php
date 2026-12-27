<?php

declare(strict_types=1);

use App\Bootstrap\FrontController;

// Errors go to the log, never to the visitor, whatever php.ini says.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$root = dirname(__DIR__);
if (!is_file($root . '/vendor/autoload.php')) {
    error_log('The Composer dependencies are not installed. Run "composer install" in the project directory.');
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Internal Server Error';
    exit;
}

require $root . '/vendor/autoload.php';

FrontController::forProject($root)->run();
