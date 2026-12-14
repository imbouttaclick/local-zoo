<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Boards;

use App\Http\Exceptions\HttpException;
use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\Board;

final class UpdateBoardRequest extends AbstractRequest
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
        $rules = [];
        if ($this->has('title')) {
            $rules['title'] = 'required|string|min:1|max:150';
        }
        if ($this->has('description')) {
            $rules['description'] = 'nullable|string|max:2000';
        }

        return $rules;
    }

    protected function handle(): AbstractResponse
    {
        $start = microtime(true);

        if ($this->has('title')) {
            $this->board->title = (string) $this->get('title');
        }
        if ($this->has('description')) {
            $this->board->description = $this->get('description');
        }

        $this->board->save();
        $this->board->load(['columns.cards']);
        Metrics::observeDbQuery('update', microtime(true) - $start);

        return new JsonResponse([
            'status' => 'ok',
            'data'   => [
                'board' => $this->board->toArray(),
            ],
        ]);
    }
}
