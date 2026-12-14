<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Columns;

use App\Http\Exceptions\HttpException;
use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\User;

final class CreateColumnRequest extends AbstractRequest
{
    private ?User $user = null;
    private ?Board $board = null;

    protected function authorize(): void
    {
        $this->user = $this->requireAuth();
    }

    protected function rules(): array
    {
        $rules = [
            'title'    => 'required|string|min:1|max:120',
            'position' => 'nullable|int|gte:0',
        ];

        if ($this->param('boardId') === null) {
            $rules['board_id'] = 'required|int|gte:1';
        }

        return $rules;
    }

    protected function validateLogic(): void
    {
        $boardId = $this->param('boardId') !== null
            ? $this->intParam('boardId')
            : (int) $this->get('board_id');

        $board = Board::find($boardId);
        if ($board === null) {
            throw HttpException::notFound('Доска не найдена.');
        }

        if ((int) $board->owner_id !== (int) $this->user?->id) {
            throw HttpException::forbidden('Нет доступа к этой доске.');
        }

        $this->board = $board;
    }

    protected function handle(): AbstractResponse
    {
        $start = microtime(true);

        $position = $this->get('position');
        if ($position === null) {
            $position = (int) $this->board->columns()->count();
        }

        $column = BoardColumn::create([
            'board_id' => (int) $this->board->id,
            'title'    => (string) $this->get('title'),
            'position' => (int) $position,
        ]);

        $column->load('cards');
        Metrics::observeDbQuery('insert', microtime(true) - $start);

        return new JsonResponse([
            'status' => 'ok',
            'data'   => [
                'column' => $column->toArray(),
            ],
        ], 201);
    }
}
