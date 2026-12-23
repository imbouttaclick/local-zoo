<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Auth\AuthService;
use App\Database;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\User;
use App\Routing\Router;
use App\Routing\Routes;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use PDO;
use PHPUnit\Framework\TestCase;

abstract class FeatureTestCase extends TestCase
{
    protected Router $router;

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

    /** @param array<string, mixed>|null $data */
    protected function jsonRequest(string $method, string $uri, ?array $data = null): JsonResponse
    {
        $response = $this->router->handle($method, $uri, $data);
        $this->assertInstanceOf(JsonResponse::class, $response);

        return $response;
    }

    /** @param array<string, mixed>|null $data */
    protected function webRequest(string $method, string $uri, ?array $data = null): AbstractResponse
    {
        $response = $this->router->handle($method, $uri, $data);
        $this->assertInstanceOf(AbstractResponse::class, $response);

        return $response;
    }

    protected function createUser(
        string $email = 'user@example.com',
        string $name = 'Test User',
        string $password = 'password123'
    ): User {
        return User::create([
            'name'          => $name,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    protected function actingAs(User $user): User
    {
        AuthService::loginUser($user);
        return $user;
    }

    protected function createBoard(User $owner, string $title = 'Test Board', ?string $description = null): Board
    {
        return Board::create([
            'title'       => $title,
            'description' => $description,
            'owner_id'    => $owner->id,
        ]);
    }

    protected function createColumn(Board $board, string $title = 'To Do', int $position = 0): BoardColumn
    {
        return BoardColumn::create([
            'board_id' => $board->id,
            'title'    => $title,
            'position' => $position,
        ]);
    }

    protected function createCard(
        BoardColumn $column,
        string $title = 'Task',
        int $position = 0,
        ?string $description = null
    ): Card {
        return Card::create([
            'column_id'   => $column->id,
            'title'       => $title,
            'description' => $description,
            'position'    => $position,
        ]);
    }
}
