<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\AbstractController;
use App\Http\Exceptions\HttpException;
use App\Http\Requests\Api\Boards\CreateBoardRequest;
use App\Http\Requests\Api\Boards\UpdateBoardRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\Board;

final class BoardApiController extends AbstractController
{
    public function index(): JsonResponse
    {
        $user = $this->requireAuth();
        $start = microtime(true);

        $boards = Board::where('owner_id', $user->id)
            ->withCount('columns')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        Metrics::observeDbQuery('select', microtime(true) - $start);

        return $this->apiSuccess([
            'boards' => $boards->toArray(),
        ]);
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function store(array $params = [], ?array $data = null): AbstractResponse
    {
        return (new CreateBoardRequest($data, $params))->execute();
    }

    /** @param array<string, string> $params */
    public function show(array $params): JsonResponse
    {
        $user = $this->requireAuth();
        $board = $this->findOwnedBoard($params['id'] ?? '', (int) $user->id);

        $start = microtime(true);
        $board->load(['columns.cards']);
        Metrics::observeDbQuery('select', microtime(true) - $start);

        return $this->apiSuccess([
            'board' => $board->toArray(),
        ]);
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function update(array $params, ?array $data = null): AbstractResponse
    {
        return (new UpdateBoardRequest($data, $params))->execute();
    }

    /** @param array<string, string> $params */
    public function destroy(array $params): JsonResponse
    {
        $user = $this->requireAuth();
        $board = $this->findOwnedBoard($params['id'] ?? '', (int) $user->id);

        $start = microtime(true);
        $board->delete();
        Metrics::observeDbQuery('delete', microtime(true) - $start);

        return $this->apiSuccess(null, 200, 'Доска удалена.');
    }

    private function findOwnedBoard(string $rawId, int $userId): Board
    {
        if (filter_var($rawId, FILTER_VALIDATE_INT) === false || (int) $rawId <= 0) {
            throw HttpException::notFound('Доска не найдена.');
        }

        $board = Board::find((int) $rawId);
        if ($board === null) {
            throw HttpException::notFound('Доска не найдена.');
        }

        if ((int) $board->owner_id !== $userId) {
            throw HttpException::forbidden('Нет доступа к этой доске.');
        }

        return $board;
    }
}
