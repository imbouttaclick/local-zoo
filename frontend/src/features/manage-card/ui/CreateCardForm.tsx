import { useState } from 'react';
import type { FormEvent } from 'react';
import { boardApi } from '@/entities/board';
import type { Card } from '@/entities/board';
import { ApiError } from '@/shared/api';
import { Button } from '@/shared/ui';

interface CreateCardFormProps {
  columnId: number;
  onCreated: (card: Card) => void;
}

export function CreateCardForm({ columnId, onCreated }: CreateCardFormProps) {
  const [title, setTitle] = useState('');
  const [description, setDescription] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    if (!title.trim()) return;

    setError(null);
    setSubmitting(true);

    try {
      const card = await boardApi.createCard(columnId, {
        title: title.trim(),
        description: description.trim() || null,
      });
      setTitle('');
      setDescription('');
      onCreated(card);
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Ошибка создания карточки.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <form onSubmit={handleSubmit} className="mt-3 flex flex-col gap-2 border-t border-slate-300 pt-3">
      {error && <span className="text-xs text-rose-600">{error}</span>}
      <input
        type="text"
        value={title}
        onChange={(e) => setTitle(e.target.value)}
        placeholder="Название карточки"
        maxLength={200}
        className="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm outline-none focus:border-blue-500"
        required
      />
      <textarea
        rows={2}
        value={description}
        onChange={(e) => setDescription(e.target.value)}
        placeholder="Описание (необязательно)"
        className="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs outline-none focus:border-blue-500"
      />
      <Button type="submit" disabled={submitting} className="w-full py-1.5 text-xs">
        {submitting ? 'Сохранение...' : '+ Добавить карточку'}
      </Button>
    </form>
  );
}
