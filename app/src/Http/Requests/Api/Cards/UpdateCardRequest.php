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

final class UpdateCardRequest extends AbstractRequest
{
    private ?User $user = null;
    private ?Card $card = null;

    protected function authorize(): void
    {
        $this->user = $this->requireAuth();
        $cardId = $this->intParam('id');

        $card = Card::with('column.board')->find($cardId);
        if ($card === null) {
            throw HttpException::notFound('Карточка не найдена.');
        }

        if ($card->column?->board === null || (int) $card->column->board->owner_id !== (int) $this->user->id) {
            throw HttpException::forbidden('Нет доступа к этой карточке.');
        }

        $this->card = $card;
    }

    protected function rules(): array
    {
        $rules = [];

        if ($this->has('title')) {
            $rules['title'] = 'required|string|min:1|max:200';
        }
        if ($this->has('description')) {
            $rules['description'] = 'nullable|string|max:5000';
        }
        if ($this->has('column_id')) {
            $rules['column_id'] = 'required|int|gte:1';
        }
        if ($this->has('position')) {
            $rules['position'] = 'required|int|gte:0';
        }
        if ($this->has('assignee_id')) {
            $rules['assignee_id'] = 'nullable|int|gte:1';
        }
        if ($this->has('due_date')) {
            $rules['due_date'] = 'nullable|date';
        }

        return $rules;
    }

    protected function validateLogic(): void
    {
        if ($this->has('column_id')) {
            $targetColumn = BoardColumn::with('board')->find((int) $this->get('column_id'));
            if ($targetColumn === null) {
                throw new ValidationException([
                    'column_id' => 'Целевая колонка не найдена.',
                ]);
            }
            if ($targetColumn->board === null || (int) $targetColumn->board->owner_id !== (int) $this->user?->id) {
                throw HttpException::forbidden('Нет доступа к целевой колонке.');
            }
        }

        if ($this->has('assignee_id') && $this->get('assignee_id') !== null) {
            if (User::find((int) $this->get('assignee_id')) === null) {
                throw new ValidationException([
                    'assignee_id' => 'Указанный исполнитель не найден.',
                ]);
            }
        }
    }

    protected function handle(): AbstractResponse
    {
        $start = microtime(true);

        if ($this->has('title')) {
            $this->card->title = (string) $this->get('title');
        }
        if ($this->has('description')) {
            $this->card->description = $this->get('description');
        }
        if ($this->has('column_id')) {
            $this->card->column_id = (int) $this->get('column_id');
        }
        if ($this->has('position')) {
            $this->card->position = (int) $this->get('position');
        }
        if ($this->has('assignee_id')) {
            $this->card->assignee_id = $this->get('assignee_id');
        }
        if ($this->has('due_date')) {
            $this->card->due_date = $this->get('due_date');
        }

        $this->card->save();
        $this->card->unsetRelation('column');
        Metrics::observeDbQuery('update', microtime(true) - $start);

        return new JsonResponse([
            'status' => 'ok',
            'data'   => [
                'card' => $this->card->toArray(),
            ],
        ]);
    }
}
