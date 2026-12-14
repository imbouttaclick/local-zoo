<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Columns;

use App\Http\Exceptions\HttpException;
use App\Http\Requests\AbstractRequest;
use App\Http\Responses\AbstractResponse;
use App\Http\Responses\JsonResponse;
use App\Metrics;
use App\Models\BoardColumn;

final class UpdateColumnRequest extends AbstractRequest
{
    private ?BoardColumn $column = null;

    protected function authorize(): void
    {
        $user = $this->requireAuth();
        $columnId = $this->intParam('id');

        $column = BoardColumn::with('board')->find($columnId);
        if ($column === null) {
            throw HttpException::notFound('Колонка не найдена.');
        }

        if ($column->board === null || (int) $column->board->owner_id !== (int) $user->id) {
            throw HttpException::forbidden('Нет доступа к этой колонке.');
        }

        $this->column = $column;
    }

    protected function rules(): array
    {
        $rules = [];
        if ($this->has('title')) {
            $rules['title'] = 'required|string|min:1|max:120';
        }
        if ($this->has('position')) {
            $rules['position'] = 'required|int|gte:0';
        }

        return $rules;
    }

    protected function handle(): AbstractResponse
    {
        $start = microtime(true);

        if ($this->has('title')) {
            $this->column->title = (string) $this->get('title');
        }
        if ($this->has('position')) {
            $this->column->position = (int) $this->get('position');
        }

        $this->column->save();
        $this->column->unsetRelation('board');
        $this->column->load('cards');
        Metrics::observeDbQuery('update', microtime(true) - $start);

        return new JsonResponse([
            'status' => 'ok',
            'data'   => [
                'column' => $this->column->toArray(),
            ],
        ]);
    }
}
