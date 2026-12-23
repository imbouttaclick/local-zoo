<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Card;
use PHPUnit\Framework\Attributes\DataProvider;

final class CardApiTest extends FeatureTestCase
{
    public function testIndexReturnsColumnCardsOrderedByPosition(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);
        $this->createCard($column, 'Третья', 2);
        $this->createCard($column, 'Первая', 0);
        $this->createCard($column, 'Вторая', 1);

        $response = $this->jsonRequest('GET', "/api/columns/{$column->id}/cards");

        $this->assertSame(200, $response->getStatusCode());
        $titles = array_column($response->getPayload()['data']['cards'], 'title');
        $this->assertSame(['Первая', 'Вторая', 'Третья'], $titles);
    }

    #[DataProvider('createCardRouteProvider')]
    public function testStoreCreatesCardViaNestedAndFlatRoute(bool $useNestedRoute): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);

        $uri = $useNestedRoute ? "/api/columns/{$column->id}/cards" : '/api/cards';
        $payload = [
            'title'       => 'Настроить мониторинг',
            'description' => 'Добавить алерты Prometheus',
            'due_date'    => '2026-12-31',
        ];
        if (!$useNestedRoute) {
            $payload['column_id'] = $column->id;
        }

        $response = $this->jsonRequest('POST', $uri, $payload);

        $this->assertSame(201, $response->getStatusCode());
        $card = $response->getPayload()['data']['card'];
        $this->assertSame($column->id, $card['column_id']);
        $this->assertSame('Настроить мониторинг', $card['title']);
        $this->assertSame('2026-12-31', $card['due_date']);
        $this->assertSame(0, $card['position']);
    }

    /** @return array<string, array{0: bool}> */
    public static function createCardRouteProvider(): array
    {
        return [
            'nested /api/columns/{columnId}/cards' => [true],
            'flat /api/cards'                      => [false],
        ];
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('invalidCardPayloadProvider')]
    public function testStoreValidatesCardInput(array $payload, string $expectedErrorField): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);

        $response = $this->jsonRequest('POST', "/api/columns/{$column->id}/cards", $payload);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertArrayHasKey($expectedErrorField, $response->getPayload()['errors']);
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function invalidCardPayloadProvider(): array
    {
        return [
            'missing title'        => [['description' => 'Без заголовка'], 'title'],
            'title over 200 chars' => [['title' => str_repeat('a', 201)], 'title'],
            'invalid due_date'     => [['title' => 'Задача', 'due_date' => 'not-a-date'], 'due_date'],
            'unknown assignee'     => [['title' => 'Задача', 'assignee_id' => 9999], 'assignee_id'],
            'negative position'    => [['title' => 'Задача', 'position' => -2], 'position'],
        ];
    }

    public function testShowReturnsCardWithoutNestedColumn(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);
        $card = $this->createCard($column, 'Детали карточки', 0, 'Подробное описание');

        $response = $this->jsonRequest('GET', "/api/cards/{$card->id}");

        $this->assertSame(200, $response->getStatusCode());
        $data = $response->getPayload()['data']['card'];
        $this->assertSame('Детали карточки', $data['title']);
        $this->assertSame('Подробное описание', $data['description']);
        $this->assertArrayNotHasKey('column', $data);
    }

    public function testUpdateChangesTitleDescriptionAndAssignee(): void
    {
        $owner = $this->actingAs($this->createUser('owner@example.com'));
        $assignee = $this->createUser('dev@example.com', 'Разработчик');
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);
        $card = $this->createCard($column, 'Черновик', 0);

        $response = $this->jsonRequest('PATCH', "/api/cards/{$card->id}", [
            'title'       => 'Готовая задача',
            'description' => 'Обновлённое описание',
            'assignee_id' => $assignee->id,
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $data = $response->getPayload()['data']['card'];
        $this->assertSame('Готовая задача', $data['title']);
        $this->assertSame($assignee->id, $data['assignee_id']);
    }

    /**
     * @param list<string> $expectedSourceOrder
     * @param list<string> $expectedTargetOrder
     */
    #[DataProvider('moveCardScenarioProvider')]
    public function testMoveCardReindexesSourceAndTargetColumns(
        ?int $targetPosition,
        array $expectedSourceOrder,
        array $expectedTargetOrder
    ): void {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $sourceCol = $this->createColumn($board, 'To Do', 0);
        $targetCol = $this->createColumn($board, 'In Progress', 1);

        $cardToMove = $this->createCard($sourceCol, 'A', 0);
        $this->createCard($sourceCol, 'B', 1);
        $this->createCard($targetCol, 'X', 0);
        $this->createCard($targetCol, 'Y', 1);

        $payload = ['target_column_id' => $targetCol->id];
        if ($targetPosition !== null) {
            $payload['position'] = $targetPosition;
        }

        $response = $this->jsonRequest('PATCH', "/api/cards/{$cardToMove->id}/move", $payload);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($targetCol->id, $response->getPayload()['data']['card']['column_id']);

        $sourceTitles = Card::where('column_id', $sourceCol->id)->orderBy('position')->pluck('title')->all();
        $targetTitles = Card::where('column_id', $targetCol->id)->orderBy('position')->pluck('title')->all();

        $this->assertSame($expectedSourceOrder, $sourceTitles);
        $this->assertSame($expectedTargetOrder, $targetTitles);
    }

    /** @return array<string, array{0: int|null, 1: list<string>, 2: list<string>}> */
    public static function moveCardScenarioProvider(): array
    {
        return [
            'move to start of target column'  => [0, ['B'], ['A', 'X', 'Y']],
            'move to middle of target column' => [1, ['B'], ['X', 'A', 'Y']],
            'append when position omitted'    => [null, ['B'], ['X', 'Y', 'A']],
        ];
    }

    public function testDestroyRemovesCard(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);
        $card = $this->createCard($column);

        $response = $this->jsonRequest('DELETE', "/api/cards/{$card->id}");

        $this->assertSame(200, $response->getStatusCode());
        $this->assertNull(Card::find($card->id));
    }

    public function testForeignUserCannotAccessOrDeleteAnotherUsersCard(): void
    {
        $owner = $this->createUser('owner@example.com');
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);
        $card = $this->createCard($column);

        $this->actingAs($this->createUser('intruder@example.com'));

        $this->assertSame(403, $this->jsonRequest('GET', "/api/cards/{$card->id}")->getStatusCode());
        $this->assertSame(
            403,
            $this->jsonRequest('PATCH', "/api/cards/{$card->id}", ['title' => 'Hacked'])->getStatusCode()
        );
        $this->assertSame(403, $this->jsonRequest('DELETE', "/api/cards/{$card->id}")->getStatusCode());
    }
}
