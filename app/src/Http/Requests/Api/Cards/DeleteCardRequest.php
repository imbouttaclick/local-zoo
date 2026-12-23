<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Cards;

use App\Http\Exceptions\HttpException;
use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\Card;

final class DeleteCardRequest extends AbstractRequest
{
    private ?Card $card = null;

    protected function authorize(): void
    {
        $user = $this->requireAuth();
        $cardId = $this->intParam('id');

        $card = Card::with('column.board')->find($cardId);
        if ($card === null) {
            throw HttpException::notFound('Карточка не найдена.');
        }

        if ($card->column?->board === null || (int) $card->column->board->owner_id !== (int) $user->id) {
            throw HttpException::forbidden('Нет доступа к этой карточке.');
        }

        $this->card = $card;
    }

    protected function rules(): array
    {
        return [];
    }

    protected function handle(): AbstractResponse
    {
        $start = microtime(true);
        $deletedId = (int) $this->card->id;
        $boardId = (int) $this->card->column->board_id;
        $this->card->delete();
        Metrics::observeDbQuery('delete', microtime(true) - $start);

        return new JsonResponse([
            'status'  => 'ok',
            'message' => 'Карточка удалена.',
            'data'    => [
                'deleted_id' => $deletedId,
                'board_id'   => $boardId,
            ],
        ]);
    }
}
