<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Config;
use App\Database;
use App\Log;
use App\Routing\Router;
use App\Routing\Routes;
use App\Session\DatabaseSessionHandler;

ob_start();
$rawRequestBody = file_get_contents('php://input') ?: '';

register_shutdown_function(function () use ($rawRequestBody): void {
    $responseBody = '';
    if (ob_get_level() > 0) {
        $responseBody = (string) ob_get_contents();
        ob_end_flush();
    }

    Log::info('HTTP request handled', [
        'method'        => $_SERVER['REQUEST_METHOD'] ?? 'GET',
        'uri'           => $_SERVER['REQUEST_URI'] ?? '/',
        'query'         => $_GET,
        'post'          => $_POST,
        'request_body'  => $rawRequestBody,
        'status_code'   => http_response_code(),
        'response_body' => $responseBody,
    ]);
});

Database::boot();

$sessionLifetime = (int) Config::get('session.lifetime', 3600);
$sessionLockTimeout = (int) Config::get('session.lock_timeout', 5);
session_set_save_handler(new DatabaseSessionHandler($sessionLifetime, $sessionLockTimeout), true);
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => $sessionLifetime,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$router = Routes::register(new Router());

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
