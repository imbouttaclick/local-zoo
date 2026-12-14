<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Auth\AuthService;
use App\Database;
use App\Http\Responses\JsonResponse;
use App\Models\User;
use App\Routing\Router;
use App\Routing\Routes;
use App\Session\DatabaseSessionHandler;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use PDO;
use PHPUnit\Framework\TestCase;

final class ApiCrudTest extends TestCase
{
    private Router $router;

    protected function setUp(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('Требуется расширение pdo_sqlite для in-memory feature-тестов.');
        }

        Database::reset();
        AuthService::reset();
        $_SESSION = [];

        $capsule = new Capsule();
        $capsule->addConnection([
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
        $capsule->setEventDispatcher(new Dispatcher(new Container()));
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
        $capsule->getConnection()->statement('PRAGMA foreign_keys = ON');

        $resolver = $capsule->getDatabaseManager();
        $repository = new DatabaseMigrationRepository($resolver, 'migrations');
        $repository->createRepository();

        $migrator = new Migrator($repository, $resolver, new Filesystem());
        $migrator->run([dirname(__DIR__, 2) . '/migrations']);

        $this->router = Routes::register(new Router());
    }

    protected function tearDown(): void
    {
        AuthService::reset();
        Database::reset();
        $_SESSION = [];
    }

    public function testUserAuthLifecycle(): void
    {
        // 1. Гость получает 401 на /api/auth/me
        $meGuest = $this->request('GET', '/api/auth/me');
        $this->assertSame(401, $meGuest->getStatusCode());

        // 2. Регистрация
        $register = $this->request('POST', '/api/auth/register', [
            'name'                  => 'Анна Иванова',
            'email'                 => 'anna@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $this->assertSame(201, $register->getStatusCode());
        $this->assertSame('anna@example.com', $register->getPayload()['data']['user']['email']);
        $this->assertArrayNotHasKey('password_hash', $register->getPayload()['data']['user']);

        // 3. Повторная регистрация тем же email -> 422
        $dup = $this->request('POST', '/api/auth/register', [
            'name'     => 'Другая Анна',
            'email'    => 'anna@example.com',
            'password' => 'password123',
        ]);
        $this->assertSame(422, $dup->getStatusCode());

        // 4. Получение данных текущего пользователя
        $me = $this->request('GET', '/api/auth/me');
        $this->assertSame(200, $me->getStatusCode());
        $this->assertSame('Анна Иванова', $me->getPayload()['data']['user']['name']);

        // 5. Разлогин
        $logout = $this->request('POST', '/api/auth/logout');
        $this->assertSame(200, $logout->getStatusCode());

        $meAfterLogout = $this->request('GET', '/api/auth/me');
        $this->assertSame(401, $meAfterLogout->getStatusCode());

        // 6. Неверный пароль -> 401
        $badLogin = $this->request('POST', '/api/auth/login', [
            'email'    => 'anna@example.com',
            'password' => 'wrongpass',
        ]);
        $this->assertSame(401, $badLogin->getStatusCode());

        // 7. Успешный вход
        $login = $this->request('POST', '/api/auth/login', [
            'email'    => 'anna@example.com',
            'password' => 'password123',
        ]);
        $this->assertSame(200, $login->getStatusCode());
        $this->assertSame('anna@example.com', $login->getPayload()['data']['user']['email']);
    }

    public function testFullBoardsColumnsCardsCrudAndPermissions(): void
    {
        $this->request('POST', '/api/auth/register', [
            'name'     => 'Владелец',
            'email'    => 'owner@example.com',
            'password' => 'secret123',
        ]);

        // Create board
        $createBoard = $this->request('POST', '/api/boards', [
            'title'                => 'Проект Trello',
            'description'          => 'Основная канбан-доска',
            'with_default_columns' => true,
        ]);
        $this->assertSame(201, $createBoard->getStatusCode());
        $board = $createBoard->getPayload()['data']['board'];
        $boardId = $board['id'];
        $this->assertCount(3, $board['columns']);

        // List & Update board
        $listBoards = $this->request('GET', '/api/boards');
        $this->assertSame(200, $listBoards->getStatusCode());
        $this->assertCount(1, $listBoards->getPayload()['data']['boards']);

        $updateBoard = $this->request('PATCH', "/api/boards/{$boardId}", [
            'title' => 'Проект Trello v2',
        ]);
        $this->assertSame(200, $updateBoard->getStatusCode());
        $this->assertSame('Проект Trello v2', $updateBoard->getPayload()['data']['board']['title']);

        // Create, Update, Delete Column
        $createCol = $this->request('POST', "/api/boards/{$boardId}/columns", [
            'title' => 'Тестирование',
        ]);
        $this->assertSame(201, $createCol->getStatusCode());
        $colId = $createCol->getPayload()['data']['column']['id'];

        $updateCol = $this->request('PUT', "/api/columns/{$colId}", [
            'title'    => 'QA / Тестирование',
            'position' => 3,
        ]);
        $this->assertSame(200, $updateCol->getStatusCode());
        $this->assertSame('QA / Тестирование', $updateCol->getPayload()['data']['column']['title']);

        // Create, Show, Update, Move, Delete Card
        $firstColId = $board['columns'][0]['id'];
        $createCard = $this->request('POST', "/api/columns/{$firstColId}/cards", [
            'title'       => 'Реализовать API',
            'description' => 'CRUD для досок, колонок и карточек',
            'due_date'    => '2026-12-31',
        ]);
        $this->assertSame(201, $createCard->getStatusCode());
        $cardId = $createCard->getPayload()['data']['card']['id'];

        $showCard = $this->request('GET', "/api/cards/{$cardId}");
        $this->assertSame(200, $showCard->getStatusCode());
        $this->assertSame('Реализовать API', $showCard->getPayload()['data']['card']['title']);

        $updateCard = $this->request('PATCH', "/api/cards/{$cardId}", [
            'title' => 'Реализовать REST API',
        ]);
        $this->assertSame(200, $updateCard->getStatusCode());
        $this->assertSame('Реализовать REST API', $updateCard->getPayload()['data']['card']['title']);

        $moveCard = $this->request('PATCH', "/api/cards/{$cardId}/move", [
            'target_column_id' => $colId,
            'position'         => 0,
        ]);
        $this->assertSame(200, $moveCard->getStatusCode());
        $this->assertSame($colId, $moveCard->getPayload()['data']['card']['column_id']);

        // Проверка прав доступа: другой пользователь получает 403
        $otherUser = User::create([
            'name'          => 'Чужой',
            'email'         => 'other@example.com',
            'password_hash' => password_hash('secret123', PASSWORD_DEFAULT),
        ]);
        AuthService::loginUser($otherUser);

        $forbiddenBoard = $this->request('GET', "/api/boards/{$boardId}");
        $this->assertSame(403, $forbiddenBoard->getStatusCode());

        $forbiddenCard = $this->request('DELETE', "/api/cards/{$cardId}");
        $this->assertSame(403, $forbiddenCard->getStatusCode());

        // Возвращаемся к владельцу и удаляем карточку, колонку и доску
        $owner = User::where('email', 'owner@example.com')->firstOrFail();
        AuthService::loginUser($owner);

        $this->assertSame(200, $this->request('DELETE', "/api/cards/{$cardId}")->getStatusCode());
        $this->assertSame(404, $this->request('GET', "/api/cards/{$cardId}")->getStatusCode());

        $this->assertSame(200, $this->request('DELETE', "/api/columns/{$colId}")->getStatusCode());
        $this->assertSame(200, $this->request('DELETE', "/api/boards/{$boardId}")->getStatusCode());
        $this->assertSame(404, $this->request('GET', "/api/boards/{$boardId}")->getStatusCode());
    }

    public function testDatabaseSessionHandlerReadWriteDestroyGc(): void
    {
        $handler = new DatabaseSessionHandler(3600);

        $this->assertTrue($handler->write('sess_1', 'payload_data'));
        $this->assertSame('payload_data', $handler->read('sess_1'));
        $this->assertTrue($handler->destroy('sess_1'));
        $this->assertSame('', $handler->read('sess_1'));
        $this->assertSame(0, $handler->gc(3600));
    }

    /** @param array<string, mixed>|null $data */
    private function request(string $method, string $uri, ?array $data = null): JsonResponse
    {
        $response = $this->router->handle($method, $uri, $data);
        $this->assertInstanceOf(JsonResponse::class, $response);

        return $response;
    }
}
