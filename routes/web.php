<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use GouveaTech\Http\Routing\ControllerAction;
use GouveaTech\Http\Routing\Router;

return static function (Router $router): void {
    $router->get('/', new ControllerAction(HomeController::class, 'index'))->name('home');
    $router->get('/health', new ControllerAction(HealthController::class, 'show'))->name('health');
};
