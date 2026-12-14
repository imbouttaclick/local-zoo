import { useState } from 'react';
import type { FormEvent } from 'react';
import { boardApi } from '@/entities/board';
import type { Board } from '@/entities/board';
import { ApiError } from '@/shared/api';
import { Button, Input } from '@/shared/ui';

interface CreateBoardFormProps {
  onCreated: (board: Board) => void;
}

export function CreateBoardForm({ onCreated }: CreateBoardFormProps) {
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [withDefaultColumns, setWithDefaultColumns] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    if (!title.trim()) return;

    setError(null);
    setSubmitting(true);

    try {
      const board = await boardApi.createBoard({
        title: title.trim(),
        description: description.trim() || null,
        with_default_columns: withDefaultColumns,
      });
      setTitle('');
      setDescription('');
      onCreated(board);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Ошибка при создании доски.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <form
      onSubmit={handleSubmit}
      className="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
    >
      <h2 className="text-base font-semibold text-slate-800">Новая доска</h2>

      {error && (
        <div className="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{error}</div>
      )}

      <Input
        id="new-board-title"
        label="Название"
        value={title}
        onChange={(e) => setTitle(e.target.value)}
        placeholder="Например, Дипломный проект"
        maxLength={150}
        required
      />

      <div className="flex flex-col gap-1">
        <label htmlFor="new-board-desc" className="text-sm font-medium text-slate-700">
          Описание
        </label>
        <textarea
          id="new-board-desc"
          rows={2}
          value={description}
          onChange={(e) => setDescription(e.target.value)}
          placeholder="Необязательное описание доски"
          className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
        />
      </div>

      <label className="flex items-center gap-2 text-sm text-slate-600">
        <input
          type="checkbox"
          checked={withDefaultColumns}
          onChange={(e) => setWithDefaultColumns(e.target.checked)}
          className="h-4 w-4 rounded border-slate-300 text-blue-600"
        />
        Создать стандартные колонки («Нужно сделать», «В работе», «Готово»)
      </label>

      <div>
        <Button type="submit" disabled={submitting}>
          {submitting ? 'Создание...' : '+ Создать доску'}
        </Button>
      </div>
    </form>
  );
}
