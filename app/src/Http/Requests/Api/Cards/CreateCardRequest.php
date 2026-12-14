<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Cards;

use App\Http\Exceptions\HttpException;
use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Http\Validation\ValidationException;
use App\Metrics;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\User;

final class CreateCardRequest extends AbstractRequest
{
    private ?User $user = null;
    private ?BoardColumn $column = null;

    protected function authorize(): void
    {
        $this->user = $this->requireAuth();
    }

    protected function rules(): array
    {
        $rules = [
            'title'       => 'required|string|min:1|max:200',
            'description' => 'nullable|string|max:5000',
            'position'    => 'nullable|int|gte:0',
            'assignee_id' => 'nullable|int|gte:1',
            'due_date'    => 'nullable|date',
        ];

        if ($this->param('columnId') === null) {
            $rules['column_id'] = 'required|int|gte:1';
        }

        return $rules;
    }

    protected function validateLogic(): void
    {
        $columnId = $this->param('columnId') !== null
            ? $this->intParam('columnId')
            : (int) $this->get('column_id');

        $column = BoardColumn::with('board')->find($columnId);
        if ($column === null) {
            Metrics::businessError('create_card', 'column_not_found');
            throw HttpException::notFound('Колонка не найдена.');
        }

        if ($column->board === null || (int) $column->board->owner_id !== (int) $this->user?->id) {
            throw HttpException::forbidden('Нет доступа к этой колонке.');
        }

        $assigneeId = $this->get('assignee_id');
        if ($assigneeId !== null && User::find((int) $assigneeId) === null) {
            throw new ValidationException([
                'assignee_id' => 'Указанный исполнитель не найден.',
            ]);
        }

        $this->column = $column;
    }

    protected function handle(): AbstractResponse
    {
        $start = microtime(true);

        $position = $this->get('position');
        if ($position === null) {
            $position = (int) $this->column->cards()->count();
        }

        $card = Card::create([
            'column_id'   => (int) $this->column->id,
            'assignee_id' => $this->get('assignee_id'),
            'title'       => (string) $this->get('title'),
            'description' => $this->get('description'),
            'position'    => (int) $position,
            'due_date'    => $this->get('due_date'),
        ]);

        Metrics::observeDbQuery('insert', microtime(true) - $start);
        Metrics::cardCreated();
        Metrics::noteCreated();

        return new JsonResponse([
            'status' => 'ok',
            'data'   => [
                'card' => $card->toArray(),
            ],
        ], 201);
    }
}
