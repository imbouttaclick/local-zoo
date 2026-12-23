<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BoardColumn;
use App\Models\Card;
use PHPUnit\Framework\Attributes\DataProvider;

final class BoardApiTest extends FeatureTestCase
{
    #[DataProvider('boardEndpointProvider')]
    public function testGuestReceives401OnBoardEndpoints(string $method, string $uri): void
    {
        $response = $this->jsonRequest($method, $uri, ['title' => 'Board']);

        $this->assertSame(401, $response->getStatusCode());
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function boardEndpointProvider(): array
    {
        return [
            'list'   => ['GET', '/api/boards'],
            'create' => ['POST', '/api/boards'],
            'show'   => ['GET', '/api/boards/1'],
            'update' => ['PATCH', '/api/boards/1'],
            'delete' => ['DELETE', '/api/boards/1'],
        ];
    }

    public function testIndexReturnsOnlyOwnBoards(): void
    {
        $owner = $this->createUser('owner@example.com');
        $stranger = $this->createUser('stranger@example.com');

        $this->createBoard($owner, 'Моя доска 1');
        $this->createBoard($owner, 'Моя доска 2');
        $this->createBoard($stranger, 'Чужая доска');

        $this->actingAs($owner);
        $response = $this->jsonRequest('GET', '/api/boards');

        $this->assertSame(200, $response->getStatusCode());
        $boards = $response->getPayload()['data']['boards'];
        $this->assertCount(2, $boards);
        $this->assertSame(['Моя доска 2', 'Моя доска 1'], array_column($boards, 'title'));
    }

    public function testStoreCreatesEmptyBoard(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->jsonRequest('POST', '/api/boards', [
            'title'       => 'Пустая доска',
            'description' => 'Описание',
        ]);

        $this->assertSame(201, $response->getStatusCode());
        $board = $response->getPayload()['data']['board'];
        $this->assertSame('Пустая доска', $board['title']);
        $this->assertSame('Описание', $board['description']);
        $this->assertCount(0, $board['columns']);
    }

    public function testStoreCreatesBoardWithDefaultColumns(): void
    {
        $this->actingAs($this->createUser());

        $response = $this->jsonRequest('POST', '/api/boards', [
            'title'                => 'Спринт 1',
            'with_default_columns' => true,
        ]);

        $this->assertSame(201, $response->getStatusCode());
        $columns = $response->getPayload()['data']['board']['columns'];
        $this->assertCount(3, $columns);
        $this->assertSame(['Нужно сделать', 'В работе', 'Готово'], array_column($columns, 'title'));
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('invalidBoardPayloadProvider')]
    public function testStoreValidatesBoardPayload(array $payload, string $expectedErrorField): void
    {
        $this->actingAs($this->createUser());

        $response = $this->jsonRequest('POST', '/api/boards', $payload);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey($expectedErrorField, $response->getPayload()['errors']);
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function invalidBoardPayloadProvider(): array
    {
        return [
            'missing title'     => [['description' => 'No title'], 'title'],
            'blank title'       => [['title' => '   '], 'title'],
            'title over 150'    => [['title' => str_repeat('a', 151)], 'title'],
            'desc over 2000'    => [['title' => 'OK', 'description' => str_repeat('x', 2001)], 'description'],
        ];
    }

    public function testShowReturnsBoardWithOrderedColumnsAndCards(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner, 'Канбан');
        $colSecond = $this->createColumn($board, 'Вторая', 1);
        $colFirst = $this->createColumn($board, 'Первая', 0);
        $this->createCard($colFirst, 'Карточка B', 1);
        $this->createCard($colFirst, 'Карточка A', 0);
        $this->createCard($colSecond, 'Карточка C', 0);

        $response = $this->jsonRequest('GET', "/api/boards/{$board->id}");

        $this->assertSame(200, $response->getStatusCode());
        $data = $response->getPayload()['data']['board'];
        $this->assertSame(['Первая', 'Вторая'], array_column($data['columns'], 'title'));
        $this->assertSame(['Карточка A', 'Карточка B'], array_column($data['columns'][0]['cards'], 'title'));
    }

    public function testUpdateChangesBoardTitleAndDescription(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner, 'Старое название', 'Старое описание');

        $response = $this->jsonRequest('PATCH', "/api/boards/{$board->id}", [
            'title'       => 'Новое название',
            'description' => null,
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $updated = $response->getPayload()['data']['board'];
        $this->assertSame('Новое название', $updated['title']);
        $this->assertNull($updated['description']);
    }

    public function testDestroyCascadesColumnsAndCards(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);
        $card = $this->createCard($column);

        $response = $this->jsonRequest('DELETE', "/api/boards/{$board->id}");

        $this->assertSame(200, $response->getStatusCode());
        $this->assertNull(BoardColumn::find($column->id));
        $this->assertNull(Card::find($card->id));
        $this->assertSame(404, $this->jsonRequest('GET', "/api/boards/{$board->id}")->getStatusCode());
    }

    #[DataProvider('foreignBoardActionProvider')]
    public function testForeignUserReceives403OnAnotherUsersBoard(string $method, ?array $payload): void
    {
        $owner = $this->createUser('owner@example.com');
        $board = $this->createBoard($owner);

        $this->actingAs($this->createUser('intruder@example.com'));
        $response = $this->jsonRequest($method, "/api/boards/{$board->id}", $payload);

        $this->assertSame(403, $response->getStatusCode());
    }

    /** @return array<string, array{0: string, 1: array<string, mixed>|null}> */
    public static function foreignBoardActionProvider(): array
    {
        return [
            'show'   => ['GET', null],
            'update' => ['PATCH', ['title' => 'Hacked']],
            'delete' => ['DELETE', null],
        ];
    }

    #[DataProvider('missingBoardIdProvider')]
    public function testReturns404ForMissingOrInvalidBoardId(string $idSegment): void
    {
        $this->actingAs($this->createUser());

        $response = $this->jsonRequest('GET', "/api/boards/{$idSegment}");

        $this->assertSame(404, $response->getStatusCode());
    }

    /** @return array<string, array{0: string}> */
    public static function missingBoardIdProvider(): array
    {
        return [
            'non-existent id' => ['99999'],
            'non-numeric id'  => ['abc'],
            'zero id'         => ['0'],
        ];
    }
}
