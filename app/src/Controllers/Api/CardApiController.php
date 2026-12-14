<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\AbstractController;
use App\Http\Exceptions\HttpException;
use App\Http\Requests\Api\Cards\CreateCardRequest;
use App\Http\Requests\Api\Cards\MoveCardRequest;
use App\Http\Requests\Api\Cards\UpdateCardRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\BoardColumn;
use App\Models\Card;

final class CardApiController extends AbstractController
{
    /** @param array<string, string> $params */
    public function index(array $params): JsonResponse
    {
        $user = $this->requireAuth();
        $rawColumnId = $params['columnId'] ?? '';

        if (filter_var($rawColumnId, FILTER_VALIDATE_INT) === false || (int) $rawColumnId <= 0) {
            throw HttpException::notFound('Колонка не найдена.');
        }

        $column = BoardColumn::with('board')->find((int) $rawColumnId);
        if ($column === null) {
            throw HttpException::notFound('Колонка не найдена.');
        }
        if ($column->board === null || (int) $column->board->owner_id !== (int) $user->id) {
            throw HttpException::forbidden('Нет доступа к этой колонке.');
        }

        $start = microtime(true);
        $cards = Card::where('column_id', $column->id)
            ->orderBy('position')
            ->orderBy('id')
            ->get();
        Metrics::observeDbQuery('select', microtime(true) - $start);

        return $this->apiSuccess([
            'cards' => $cards->toArray(),
        ]);
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function store(array $params = [], ?array $data = null): AbstractResponse
    {
        return (new CreateCardRequest($data, $params))->execute();
    }

    /** @param array<string, string> $params */
    public function show(array $params): JsonResponse
    {
        $user = $this->requireAuth();
        $card = $this->findOwnedCard($params['id'] ?? '', (int) $user->id);
        $card->unsetRelation('column');

        return $this->apiSuccess([
            'card' => $card->toArray(),
        ]);
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function update(array $params, ?array $data = null): AbstractResponse
    {
        return (new UpdateCardRequest($data, $params))->execute();
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function move(array $params, ?array $data = null): AbstractResponse
    {
        return (new MoveCardRequest($data, $params))->execute();
    }

    /** @param array<string, string> $params */
    public function destroy(array $params): JsonResponse
    {
        $user = $this->requireAuth();
        $card = $this->findOwnedCard($params['id'] ?? '', (int) $user->id);
        $card->unsetRelation('column');

        $start = microtime(true);
        $card->delete();
        Metrics::observeDbQuery('delete', microtime(true) - $start);

        return $this->apiSuccess(null, 200, 'Карточка удалена.');
    }

    private function findOwnedCard(string $rawId, int $userId): Card
    {
        if (filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId <= 0) {
            throw HttpException::notFound('Карточка не найдена.');
        }

        $card = Card::with('column.board')->find((int) $rawId);
        if ($card === null) {
            throw HttpException::notFound('Карточка не найдена.');
        }

        if ($card->column?->board === null || (int) $card->column->board->owner_id !== $userId) {
            throw HttpException::forbidden('Нет доступа к этой карточке.');
        }

        return $card;
    }
}
