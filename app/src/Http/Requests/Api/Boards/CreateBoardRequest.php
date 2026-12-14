<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Boards;

use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\Board;
use App\Models\BoardColumn;
use App\Models\User;

final class CreateBoardRequest extends AbstractRequest
{
    private ?User $user = null;

    protected function authorize(): void
    {
        $this->user = $this->requireAuth();
    }

    protected function rules(): array
    {
        return [
            'title'       => 'required|string|min:1|max:150',
            'description' => 'nullable|string|max:2000',
        ];
    }

    protected function handle(): AbstractResponse
    {
        $start = microtime(true);

        $board = Board::create([
            'title'       => (string) $this->get('title'),
            'description' => $this->get('description'),
            'owner_id'    => (int) $this->user?->id,
        ]);

        if ($this->get('with_default_columns', false)) {
            foreach (['Нужно сделать', 'В работе', 'Готово'] as $index => $colTitle) {
                BoardColumn::create([
                    'board_id' => $board->id,
                    'title'    => $colTitle,
                    'position' => $index,
                ]);
            }
        }

        $board->load(['columns.cards']);
        Metrics::observeDbQuery('insert', microtime(true) - $start);

        return new JsonResponse([
            'status' => 'ok',
            'data'   => [
                'board' => $board->toArray(),
            ],
        ], 201);
    }
}
