<?php

declare(strict_types=1);

namespace App\Routing;

use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\BoardApiController;
use App\Controllers\Api\CardApiController;
use App\Controllers\Api\ColumnApiController;
use App\Controllers\BoardController;
use App\Controllers\FrontendController;

final class Routes
{
    public static function register(Router $router): Router
    {
        return $router
            // --- HTML MVC views (legacy / server-rendered fallback) ---
            ->get('/', [BoardController::class, 'index'])
            ->post('/cards/create', [BoardController::class, 'createCard'])
            ->post('/cards/move', [BoardController::class, 'moveCard'])
            ->get('/login', [FrontendController::class, 'showLogin'])
            ->post('/login', [FrontendController::class, 'login'])
            ->get('/register', [FrontendController::class, 'showRegister'])
            ->post('/register', [FrontendController::class, 'register'])
            ->post('/logout', [FrontendController::class, 'logout'])
            ->get('/logout', [FrontendController::class, 'logout'])

            // --- JSON API: User Auth ---
            ->post('/api/auth/register', [AuthApiController::class, 'register'])
            ->post('/api/auth/login', [AuthApiController::class, 'login'])
            ->post('/api/auth/logout', [AuthApiController::class, 'logout'])
            ->get('/api/auth/me', [AuthApiController::class, 'me'])
            ->get('/api/user', [AuthApiController::class, 'me'])

            // --- JSON API: Boards CRUD ---
            ->get('/api/boards', [BoardApiController::class, 'index'])
            ->post('/api/boards', [BoardApiController::class, 'store'])
            ->get('/api/boards/{id}', [BoardApiController::class, 'show'])
            ->put('/api/boards/{id}', [BoardApiController::class, 'update'])
            ->patch('/api/boards/{id}', [BoardApiController::class, 'update'])
            ->delete('/api/boards/{id}', [BoardApiController::class, 'destroy'])

            // --- JSON API: Columns CRUD ---
            ->get('/api/boards/{boardId}/columns', [ColumnApiController::class, 'index'])
            ->post('/api/boards/{boardId}/columns', [ColumnApiController::class, 'store'])
            ->post('/api/columns', [ColumnApiController::class, 'store'])
            ->get('/api/columns/{id}', [ColumnApiController::class, 'show'])
            ->put('/api/columns/{id}', [ColumnApiController::class, 'update'])
            ->patch('/api/columns/{id}', [ColumnApiController::class, 'update'])
            ->delete('/api/columns/{id}', [ColumnApiController::class, 'destroy'])

            // --- JSON API: Cards CRUD ---
            ->get('/api/columns/{columnId}/cards', [CardApiController::class, 'index'])
            ->post('/api/columns/{columnId}/cards', [CardApiController::class, 'store'])
            ->post('/api/cards', [CardApiController::class, 'store'])
            ->get('/api/cards/{id}', [CardApiController::class, 'show'])
            ->put('/api/cards/{id}', [CardApiController::class, 'update'])
            ->patch('/api/cards/{id}', [CardApiController::class, 'update'])
            ->patch('/api/cards/{id}/move', [CardApiController::class, 'move'])
            ->post('/api/cards/{id}/move', [CardApiController::class, 'move'])
            ->delete('/api/cards/{id}', [CardApiController::class, 'destroy']);
    }
}
