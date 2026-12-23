<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Card;
use PHPUnit\Framework\Attributes\DataProvider;

final class ColumnApiTest extends FeatureTestCase
{
    public function testIndexReturnsBoardColumnsOrderedByPosition(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $this->createColumn($board, 'Готово', 2);
        $this->createColumn($board, 'Нужно сделать', 0);
        $this->createColumn($board, 'В работе', 1);

        $response = $this->jsonRequest('GET', "/api/boards/{$board->id}/columns");

        $this->assertSame(200, $response->getStatusCode());
        $titles = array_column($response->getPayload()['data']['columns'], 'title');
        $this->assertSame(['Нужно сделать', 'В работе', 'Готово'], $titles);
    }

    #[DataProvider('createColumnRouteProvider')]
    public function testStoreCreatesColumnViaNestedAndFlatRoute(bool $useNestedRoute): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);

        $uri = $useNestedRoute ? "/api/boards/{$board->id}/columns" : '/api/columns';
        $payload = $useNestedRoute
            ? ['title' => 'Бэклог']
            : ['board_id' => $board->id, 'title' => 'Бэклог'];

        $response = $this->jsonRequest('POST', $uri, $payload);

        $this->assertSame(201, $response->getStatusCode());
        $column = $response->getPayload()['data']['column'];
        $this->assertSame($board->id, $column['board_id']);
        $this->assertSame('Бэклог', $column['title']);
        $this->assertSame(0, $column['position']);
    }

    /** @return array<string, array{0: bool}> */
    public static function createColumnRouteProvider(): array
    {
        return [
            'nested /api/boards/{boardId}/columns' => [true],
            'flat /api/columns'                    => [false],
        ];
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('invalidColumnPayloadProvider')]
    public function testStoreValidatesColumnInput(array $payload, string $expectedErrorField): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);

        $response = $this->jsonRequest('POST', "/api/boards/{$board->id}/columns", $payload);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey($expectedErrorField, $response->getPayload()['errors']);
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function invalidColumnPayloadProvider(): array
    {
        return [
            'empty title'       => [['title' => ''], 'title'],
            'title too long'    => [['title' => str_repeat('k', 121)], 'title'],
            'negative position' => [['title' => 'OK', 'position' => -1], 'position'],
            'non-int position'  => [['title' => 'OK', 'position' => 'first'], 'position'],
        ];
    }

    public function testShowReturnsColumnWithItsCards(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board, 'Ревью');
        $this->createCard($column, 'Проверить PR', 0);

        $response = $this->jsonRequest('GET', "/api/columns/{$column->id}");

        $this->assertSame(200, $response->getStatusCode());
        $data = $response->getPayload()['data']['column'];
        $this->assertSame('Ревью', $data['title']);
        $this->assertCount(1, $data['cards']);
        $this->assertArrayNotHasKey('board', $data);
    }

    public function testUpdateChangesTitleAndPosition(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board, 'Старая', 0);

        $response = $this->jsonRequest('PUT', "/api/columns/{$column->id}", [
            'title'    => 'QA / Тестирование',
            'position' => 4,
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $data = $response->getPayload()['data']['column'];
        $this->assertSame('QA / Тестирование', $data['title']);
        $this->assertSame(4, $data['position']);
    }

    public function testDestroyDeletesColumnAndCascadesCards(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);
        $card = $this->createCard($column);

        $response = $this->jsonRequest('DELETE', "/api/columns/{$column->id}");

        $this->assertSame(200, $response->getStatusCode());
        $this->assertNull(Card::find($card->id));
        $this->assertSame(404, $this->jsonRequest('GET', "/api/columns/{$column->id}")->getStatusCode());
    }

    public function testForeignUserReceives403OnAnotherUsersColumn(): void
    {
        $owner = $this->createUser('owner@example.com');
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);

        $this->actingAs($this->createUser('intruder@example.com'));

        $this->assertSame(403, $this->jsonRequest('GET', "/api/columns/{$column->id}")->getStatusCode());
        $this->assertSame(
            403,
            $this->jsonRequest('PATCH', "/api/columns/{$column->id}", ['title' => 'Nope'])->getStatusCode()
        );
        $this->assertSame(403, $this->jsonRequest('DELETE', "/api/columns/{$column->id}")->getStatusCode());
    }
}
