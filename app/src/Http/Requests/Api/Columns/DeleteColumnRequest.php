<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Columns;

use App\Http\Exceptions\HttpException;
use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\BoardColumn;

final class DeleteColumnRequest extends AbstractRequest
{
    private ?BoardColumn $column = null;

    protected function authorize(): void
    {
        $user = $this->requireAuth();
        $columnId = $this->intParam('id');

        $column = BoardColumn::with('board')->find($columnId);
        if ($column === null) {
            throw HttpException::notFound('Колонка не найдена.');
        }

        if ($column->board === null || (int) $column->board->owner_id !== (int) $user->id) {
            throw HttpException::forbidden('Нет доступа к этой колонке.');
        }

        $this->column = $column;
    }

    protected function rules(): array
    {
        return [];
    }

    protected function handle(): AbstractResponse
    {
        $start = microtime(true);
        $deletedId = (int) $this->column->id;
        $boardId = (int) $this->column->board_id;
        $this->column->delete();
        Metrics::observeDbQuery('delete', microtime(true) - $start);

        return new JsonResponse([
            'status'  => 'ok',
            'message' => 'Колонка удалена.',
            'data'    => [
                'deleted_id' => $deletedId,
                'board_id'   => $boardId,
            ],
        ]);
    }
}
