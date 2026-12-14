<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\AbstractController;
use App\Http\Exceptions\HttpException;
use App\Http\Requests\Api\Columns\CreateColumnRequest;
use App\Http\Requests\Api\Columns\UpdateColumnRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\Board;
use App\Models\BoardColumn;

final class ColumnApiController extends AbstractController
{
    /** @param array<string, string> $params */
    public function index(array $params): JsonResponse
    {
        $user = $this->requireAuth();
        $rawBoardId = $params['boardId'] ?? '';

        if (filter_var($rawBoardId, FILTER_VALIDATE_INT) === false || (int) $rawBoardId <= 0) {
            throw HttpException::notFound('Доска не найдена.');
        }

        $board = Board::find((int) $rawBoardId);
        if ($board === null) {
            throw HttpException::notFound('Доска не найдена.');
        }
        if ((int) $board->owner_id !== (int) $user->id) {
            throw HttpException::forbidden('Нет доступа к этой доске.');
        }

        $start = microtime(true);
        $columns = BoardColumn::with('cards')
            ->where('board_id', $board->id)
            ->orderBy('position')
            ->orderBy('id')
            ->get();
        Metrics::observeDbQuery('select', microtime(true) - $start);

        return $this->apiSuccess([
            'columns' => $columns->toArray(),
        ]);
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function store(array $params = [], ?array $data = null): AbstractResponse
    {
        return (new CreateColumnRequest($data, $params))->execute();
    }

    /** @param array<string, string> $params */
    public function show(array $params): JsonResponse
    {
        $user = $this->requireAuth();
        $column = $this->findOwnedColumn($params['id'] ?? '', (int) $user->id);
        $column->unsetRelation('board');
        $column->load('cards');

        return $this->apiSuccess([
            'column' => $column->toArray(),
        ]);
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function update(array $params, ?array $data = null): AbstractResponse
    {
        return (new UpdateColumnRequest($data, $params))->execute();
    }

    /** @param array<string, string> $params */
    public function destroy(array $params): JsonResponse
    {
        $user = $this->requireAuth();
        $column = $this->findOwnedColumn($params['id'] ?? '', (int) $user->id);

        $start = microtime(true);
        $column->delete();
        Metrics::observeDbQuery('delete', microtime(true) - $start);

        return $this->apiSuccess(null, 200, 'Колонка удалена.');
    }

    private function findOwnedColumn(string $rawId, int $userId): BoardColumn
    {
        if (filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId <= 0) {
            throw HttpException::notFound('Колонка не найдена.');
        }

        $column = BoardColumn::with('board')->find((int) $rawId);
        if ($column === null) {
            throw HttpException::notFound('Колонка не найдена.');
        }

        if ($column->board === null || (int) $column->board->owner_id !== $userId) {
            throw HttpException::forbidden('Нет доступа к этой колонке.');
        }

        return $column;
    }
}
