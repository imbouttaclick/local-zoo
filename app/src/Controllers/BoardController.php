<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\AuthService;
use App\Http\Exceptions\HttpException;
use App\Http\Requests\AbstractRequest;
use App\Http\Requests\Api\Boards\CreateBoardRequest;
use App\Http\Requests\Api\Boards\DeleteBoardRequest;
use App\Http\Requests\Api\Boards\UpdateBoardRequest;
use App\Http\Requests\Api\Cards\CreateCardRequest;
use App\Http\Requests\Api\Cards\DeleteCardRequest;
use App\Http\Requests\Api\Cards\MoveCardRequest;
use App\Http\Requests\Api\Cards\UpdateCardRequest;
use App\Http\Requests\Api\Columns\CreateColumnRequest;
use App\Http\Requests\Api\Columns\DeleteColumnRequest;
use App\Http\Requests\Api\Columns\UpdateColumnRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Http\Validation\ValidationException;
use App\Log;
use App\Metrics;
use App\Models\Board;
use App\Models\BoardColumn;
use Illuminate\Database\Capsule\Manager as Capsule;

final class BoardController extends AbstractController
{
    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function index(array $params = [], ?array $data = null): AbstractResponse
    {
        $user = AuthService::user();
        if ($user === null) {
            return $this->redirect('/login');
        }

        $_SESSION['page_views'] = ((int) ($_SESSION['page_views'] ?? 0)) + 1;
        $flashMessage = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $dbError = null;
        $boards = [];
        $board = null;
        $columns = [];
        $dbVersion = '';

        $requestedBoardId = (int) ($params['id'] ?? $data['board_id'] ?? $this->query('board_id', 0));

        $startSelect = microtime(true);
        try {
            $boards = Board::where('owner_id', $user->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

            if ($requestedBoardId > 0) {
                $board = $boards->firstWhere('id', $requestedBoardId);
            }
            if ($board === null) {
                $board = $boards->first();
            }

            if ($board !== null) {
                $columns = BoardColumn::with('cards')
                    ->where('board_id', $board->id)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->get();
            }

            if (Capsule::connection()->getDriverName() === 'pgsql') {
                $versionRow = Capsule::selectOne('SELECT version() AS version');
                $dbVersion = (string) ($versionRow->version ?? '');
            }

            Metrics::observeDbQuery('select', microtime(true) - $startSelect);
        } catch (\Throwable $e) {
            Metrics::observeDbQuery('select', microtime(true) - $startSelect);
            Metrics::businessError('load_board', 'db_error');
            $dbError = $e->getMessage();
            Log::error('Failed to load board', ['exception' => $dbError]);
        }

        return $this->view('board', [
            'boards'       => $boards,
            'board'        => $board,
            'columns'      => $columns,
            'dbError'      => $dbError,
            'dbVersion'    => $dbVersion,
            'pageViews'    => $_SESSION['page_views'],
            'sessionId'    => session_id(),
            'flashMessage' => $flashMessage,
        ]);
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function createBoard(array $params = [], ?array $data = null): AbstractResponse
    {
        return $this->executeWebRequest(
            new CreateBoardRequest($data, $params),
            static function (JsonResponse $response): array {
                $board = $response->getPayload()['data']['board'] ?? [];
                $boardId = (int) ($board['id'] ?? 0);
                $title = (string) ($board['title'] ?? '');

                return [
                    $boardId > 0 ? "/?board_id={$boardId}" : '/',
                    "Доска «{$title}» создана.",
                ];
            }
        );
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function updateBoard(array $params = [], ?array $data = null): AbstractResponse
    {
        $boardId = (int) ($params['id'] ?? 0);

        return $this->executeWebRequest(
            new UpdateBoardRequest($data, $params),
            static function (JsonResponse $response) use ($boardId): array {
                $title = (string) ($response->getPayload()['data']['board']['title'] ?? '');
                return [
                    $boardId > 0 ? "/?board_id={$boardId}" : '/',
                    "Доска «{$title}» обновлена.",
                ];
            },
            $boardId > 0 ? "/?board_id={$boardId}" : '/'
        );
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function deleteBoard(array $params = [], ?array $data = null): AbstractResponse
    {
        return $this->executeWebRequest(
            new DeleteBoardRequest($data, $params),
            static fn (): array => ['/', 'Доска удалена.']
        );
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function createColumn(array $params = [], ?array $data = null): AbstractResponse
    {
        $fallback = $this->boardRedirectUrl($params, $data);

        return $this->executeWebRequest(
            new CreateColumnRequest($data, $params),
            static function (JsonResponse $response): array {
                $column = $response->getPayload()['data']['column'] ?? [];
                $boardId = (int) ($column['board_id'] ?? 0);
                $title = (string) ($column['title'] ?? '');

                return [
                    $boardId > 0 ? "/?board_id={$boardId}" : '/',
                    "Колонка «{$title}» добавлена.",
                ];
            },
            $fallback
        );
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function updateColumn(array $params = [], ?array $data = null): AbstractResponse
    {
        $fallback = $this->boardRedirectUrl($params, $data);

        return $this->executeWebRequest(
            new UpdateColumnRequest($data, $params),
            static function (JsonResponse $response): array {
                $column = $response->getPayload()['data']['column'] ?? [];
                $boardId = (int) ($column['board_id'] ?? 0);
                $title = (string) ($column['title'] ?? '');

                return [
                    $boardId > 0 ? "/?board_id={$boardId}" : '/',
                    "Колонка «{$title}» обновлена.",
                ];
            },
            $fallback
        );
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function deleteColumn(array $params = [], ?array $data = null): AbstractResponse
    {
        $fallback = $this->boardRedirectUrl($params, $data);

        return $this->executeWebRequest(
            new DeleteColumnRequest($data, $params),
            static function (JsonResponse $response): array {
                $boardId = (int) ($response->getPayload()['data']['board_id'] ?? 0);
                return [
                    $boardId > 0 ? "/?board_id={$boardId}" : '/',
                    'Колонка удалена.',
                ];
            },
            $fallback
        );
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function createCard(array $params = [], ?array $data = null): AbstractResponse
    {
        $fallback = $this->boardRedirectUrl($params, $data);

        return $this->executeWebRequest(
            new CreateCardRequest($data, $params),
            static function (JsonResponse $response) use ($fallback): array {
                $title = (string) ($response->getPayload()['data']['card']['title'] ?? '');
                return [$fallback, "Карточка «{$title}» добавлена."];
            },
            $fallback
        );
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function updateCard(array $params = [], ?array $data = null): AbstractResponse
    {
        $fallback = $this->boardRedirectUrl($params, $data);

        return $this->executeWebRequest(
            new UpdateCardRequest($data, $params),
            static function (JsonResponse $response) use ($fallback): array {
                $title = (string) ($response->getPayload()['data']['card']['title'] ?? '');
                return [$fallback, "Карточка «{$title}» обновлена."];
            },
            $fallback
        );
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function moveCard(array $params = [], ?array $data = null): AbstractResponse
    {
        $fallback = $this->boardRedirectUrl($params, $data);

        return $this->executeWebRequest(
            new MoveCardRequest($data, $params),
            static fn (): array => [$fallback, 'Карточка перенесена.'],
            $fallback
        );
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    public function deleteCard(array $params = [], ?array $data = null): AbstractResponse
    {
        $fallback = $this->boardRedirectUrl($params, $data);

        return $this->executeWebRequest(
            new DeleteCardRequest($data, $params),
            static function (JsonResponse $response): array {
                $boardId = (int) ($response->getPayload()['data']['board_id'] ?? 0);
                return [
                    $boardId > 0 ? "/?board_id={$boardId}" : '/',
                    'Карточка удалена.',
                ];
            },
            $fallback
        );
    }

    /**
     * Выполняет Request-обработчик и адаптирует его результат под HTML-редирект + flash-сообщение.
     *
     * @param callable(JsonResponse): array{0: string, 1: string} $onSuccess
     */
    private function executeWebRequest(
        AbstractRequest $request,
        callable $onSuccess,
        string $fallbackUrl = '/'
    ): AbstractResponse {
        try {
            $response = $request->execute();
            if ($response instanceof JsonResponse) {
                [$redirectUrl, $flash] = $onSuccess($response);
                $_SESSION['flash'] = $flash;
                return $this->redirect($redirectUrl);
            }

            return $response;
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $_SESSION['flash'] = 'Ошибка валидации: ' . (reset($errors) ?: $e->getMessage());
            return $this->redirect($fallbackUrl);
        } catch (HttpException $e) {
            if ($e->getStatusCode() === 401) {
                $_SESSION['flash'] = $e->getMessage();
                return $this->redirect('/login');
            }

            $_SESSION['flash'] = 'Ошибка: ' . $e->getMessage();
            return $this->redirect($fallbackUrl);
        } catch (\Throwable $e) {
            Log::error('Web board request failed', ['exception' => $e->getMessage()]);
            $_SESSION['flash'] = 'Внутренняя ошибка при обработке запроса.';
            return $this->redirect($fallbackUrl);
        }
    }

    /**
     * @param array<string, string> $params
     * @param array<string, mixed>|null $data
     */
    private function boardRedirectUrl(array $params, ?array $data): string
    {
        $boardId = (int) ($params['boardId'] ?? $data['board_id'] ?? $this->input('board_id', 0));
        return $boardId > 0 ? "/?board_id={$boardId}" : '/';
    }
}
