<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Boards;

use App\Http\Exceptions\HttpException;
use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\Board;

final class DeleteBoardRequest extends AbstractRequest
{
    private ?Board $board = null;

    protected function authorize(): void
    {
        $user = $this->requireAuth();
        $boardId = $this->intParam('id');

        $board = Board::find($boardId);
        if ($board === null) {
            throw HttpException::notFound('Доска не найдена.');
        }

        if ((int) $board->owner_id !== (int) $user->id) {
            throw HttpException::forbidden('Нет доступа к этой доске.');
        }

        $this->board = $board;
    }

    protected function rules(): array
    {
        return [];
    }

    protected function handle(): AbstractResponse
    {
        $start = microtime(true);
        $deletedId = (int) $this->board->id;
        $this->board->delete();
        Metrics::observeDbQuery('delete', microtime(true) - $start);

        return new JsonResponse([
            'status'  => 'ok',
            'message' => 'Доска удалена.',
            'data'    => ['deleted_id' => $deletedId],
        ]);
    }
}
