import { useState } from 'react';
import type { FormEvent } from 'react';
import { boardApi } from '@/entities/board';
import type { BoardColumn } from '@/entities/board';
import { ApiError } from '@/shared/api';
import { Button, Input } from '@/shared/ui';

interface CreateColumnFormProps {
  boardId: number;
  onCreated: (column: BoardColumn) => void;
}

export function CreateColumnForm({ boardId, onCreated }: CreateColumnFormProps) {
  const [title, setTitle] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    if (!title.trim()) return;

    setError(null);
    setSubmitting(true);

    try {
      const column = await boardApi.createColumn(boardId, { title: title.trim() });
      setTitle('');
      onCreated(column);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Ошибка создания колонки.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <form
      onSubmit={handleSubmit}
      className="flex w-72 shrink-0 flex-col gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-200/70 p-3.5"
    >
      <span className="text-sm font-semibold text-slate-700">+ Добавить колонку</span>
      {error && <span className="text-xs text-rose-600">{error}</span>}
      <Input
        value={title}
        onChange={(e) => setTitle(e.target.value)}
        placeholder="Название колонки"
        maxLength={120}
        required
      />
      <Button type="submit" disabled={submitting} className="w-full">
        {submitting ? 'Добавление...' : 'Добавить'}
      </Button>
    </form>
  );
}
