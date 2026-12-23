<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Cards;

use App\Http\Exceptions\HttpException;
use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\BoardColumn;
use App\Models\Card;
use App\Models\User;

final class MoveCardRequest extends AbstractRequest
{
    private ?User $user = null;
    private ?Card $card = null;
    private ?BoardColumn $targetColumn = null;

    protected function authorize(): void
    {
        $this->user = $this->requireAuth();
        $cardId = $this->param('id') !== null
            ? $this->intParam('id')
            : (int) $this->get('card_id', 0);

        if ($cardId <= 0) {
            Metrics::businessError('move_card', 'not_found');
            throw HttpException::notFound('Карточка не найдена.');
        }

        $card = Card::with('column.board')->find($cardId);
        if ($card === null) {
            Metrics::businessError('move_card', 'not_found');
            throw HttpException::notFound('Карточка не найдена.');
        }

        if ($card->column?->board === null || (int) $card->column->board->owner_id !== (int) $this->user->id) {
            throw HttpException::forbidden('Нет доступа к этой карточке.');
        }

        $this->card = $card;
    }

    protected function rules(): array
    {
        $rules = [
            'position' => 'nullable|int|gte:0',
        ];

        if ($this->has('target_column_id')) {
            $rules['target_column_id'] = 'required|int|gte:1';
        } else {
            $rules['column_id'] = 'required|int|gte:1';
        }

        return $rules;
    }

    protected function validateLogic(): void
    {
        $targetColumnId = (int) ($this->get('target_column_id') ?? $this->get('column_id'));
        $targetColumn = BoardColumn::with('board')->find($targetColumnId);

        if ($targetColumn === null) {
            Metrics::businessError('move_card', 'not_found');
            throw HttpException::notFound('Целевая колонка не найдена.');
        }

        if ($targetColumn->board === null || (int) $targetColumn->board->owner_id !== (int) $this->user?->id) {
            throw HttpException::forbidden('Нет доступа к целевой колонке.');
        }

        $this->targetColumn = $targetColumn;
    }

    protected function handle(): AbstractResponse
    {
        $start = microtime(true);
        $sourceColumnId = (int) $this->card->column_id;
        $targetColumnId = (int) $this->targetColumn->id;
        $requestedPosition = $this->get('position');

        $targetCards = Card::where('column_id', $targetColumnId)
            ->where('id', '!=', $this->card->id)
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->all();

        $insertAt = $requestedPosition !== null
            ? min((int) $requestedPosition, count($targetCards))
            : count($targetCards);

        $this->card->column_id = $targetColumnId;
        array_splice($targetCards, $insertAt, 0, [$this->card]);

        foreach ($targetCards as $index => $item) {
            $item->position = $index;
            $item->save();
        }

        if ($sourceColumnId !== $targetColumnId) {
            $sourceCards = Card::where('column_id', $sourceColumnId)
                ->orderBy('position')
                ->orderBy('id')
                ->get();

            foreach ($sourceCards as $index => $item) {
                if ((int) $item->position !== $index) {
                    $item->position = $index;
                    $item->save();
                }
            }
        }

        $this->card->refresh();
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
