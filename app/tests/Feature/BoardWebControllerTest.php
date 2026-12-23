<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Responses\RedirectResponse;
use App\Http\Responses\ViewResponse;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\Card;

final class BoardWebControllerTest extends FeatureTestCase
{
    public function testGuestVisitingIndexIsRedirectedToLogin(): void
    {
        $response = $this->webRequest('GET', '/');

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/login', $response->getUrl());
    }

    public function testAuthenticatedUserCanViewIndex(): void
    {
        $owner = $this->actingAs($this->createUser());
        $this->createBoard($owner, 'Моя веб-доска');

        $response = $this->webRequest('GET', '/');

        $this->assertInstanceOf(ViewResponse::class, $response);
        $this->assertSame(200, $response->getStatusCode());
    }

    public function testCreateUpdateAndDeleteBoardViaRequestHandlers(): void
    {
        $this->actingAs($this->createUser());

        $create = $this->webRequest('POST', '/boards/create', [
            'title'                => 'Учебный проект',
            'with_default_columns' => '1',
        ]);
        $this->assertInstanceOf(RedirectResponse::class, $create);
        $board = Board::where('title', 'Учебный проект')->first();
        $this->assertNotNull($board);
        $this->assertSame(3, $board->columns()->count());
        $this->assertSame("/?board_id={$board->id}", $create->getUrl());

        $update = $this->webRequest('POST', "/boards/{$board->id}/update", [
            'title' => 'Обновлённый проект',
        ]);
        $this->assertInstanceOf(RedirectResponse::class, $update);
        $this->assertSame('Обновлённый проект', $board->fresh()?->title);

        $delete = $this->webRequest('POST', "/boards/{$board->id}/delete");
        $this->assertInstanceOf(RedirectResponse::class, $delete);
        $this->assertNull(Board::find($board->id));
    }

    public function testCreateUpdateMoveAndDeleteColumnAndCardViaRequestHandlers(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);

        $this->webRequest('POST', '/columns/create', [
            'board_id' => $board->id,
            'title'    => 'Бэклог',
        ]);
        $this->webRequest('POST', '/columns/create', [
            'board_id' => $board->id,
            'title'    => 'Готово',
        ]);

        $columns = BoardColumn::where('board_id', $board->id)->orderBy('position')->get();
        $this->assertCount(2, $columns);
        [$colA, $colB] = [$columns[0], $columns[1]];

        $this->webRequest('POST', "/columns/{$colA->id}/update", [
            'board_id' => $board->id,
            'title'    => 'К выполнению',
        ]);
        $this->assertSame('К выполнению', $colA->fresh()?->title);

        $this->webRequest('POST', '/cards/create', [
            'board_id'  => $board->id,
            'column_id' => $colA->id,
            'title'     => 'Первая карточка',
        ]);
        $card = Card::where('title', 'Первая карточка')->first();
        $this->assertNotNull($card);

        $this->webRequest('POST', "/cards/{$card->id}/update", [
            'board_id' => $board->id,
            'title'    => 'Обновлённая карточка',
        ]);
        $this->assertSame('Обновлённая карточка', $card->fresh()?->title);

        $this->webRequest('POST', '/cards/move', [
            'board_id'         => $board->id,
            'card_id'          => $card->id,
            'target_column_id' => $colB->id,
        ]);
        $this->assertSame($colB->id, $card->fresh()?->column_id);

        $this->webRequest('POST', "/cards/{$card->id}/delete", ['board_id' => $board->id]);
        $this->assertNull(Card::find($card->id));

        $this->webRequest('POST', "/columns/{$colB->id}/delete", ['board_id' => $board->id]);
        $this->assertNull(BoardColumn::find($colB->id));
    }

    public function testValidationErrorSetsFlashMessageAndRedirects(): void
    {
        $owner = $this->actingAs($this->createUser());
        $board = $this->createBoard($owner);
        $column = $this->createColumn($board);

        $response = $this->webRequest('POST', '/cards/create', [
            'board_id'  => $board->id,
            'column_id' => $column->id,
            'title'     => '',
        ]);

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('Ошибка валидации', (string) ($_SESSION['flash'] ?? ''));
    }
}
