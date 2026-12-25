<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;
use CodeIgniter\Shield\Controllers\LoginController;
use CodeIgniter\Shield\Controllers\RegisterController;

/** @var RouteCollection $routes */

// Public routes
$routes->get('/', 'Home::index');

// Authentication routes
$routes->get(
    'login',
    '\\' . LoginController::class . '::loginView',
    ['as' => 'login']
);

$routes->post(
    'login',
    '\\' . LoginController::class . '::loginAction',
    ['filter' => 'auth-rates']
);

$routes->get(
    'register',
    '\\' . RegisterController::class . '::registerView',
    ['as' => 'register']
);

$routes->post(
    'register',
    '\\' . RegisterController::class . '::registerAction',
    ['filter' => 'auth-rates']
);

// Authenticated routes
$routes->group('', ['filter' => 'session'], static function (RouteCollection $routes): void {
    $routes->post(
        'logout',
        '\\' . LoginController::class . '::logoutAction',
        ['as' => 'logout']
    );

    $routes->get(
        'dashboard',
        'DashboardController::index',
        ['as' => 'dashboard']
    );
});
