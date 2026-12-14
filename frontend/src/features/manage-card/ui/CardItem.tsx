import { useState } from 'react';
import type { FormEvent } from 'react';
import { boardApi } from '@/entities/board';
import type { BoardColumn, Card } from '@/entities/board';
import { Button } from '@/shared/ui';

interface CardItemProps {
  card: Card;
  columns: BoardColumn[];
  onUpdated: (card: Card) => void;
  onMoved: (card: Card, fromColumnId: number) => void;
  onDeleted: (cardId: number, columnId: number) => void;
}

export function CardItem({ card, columns, onUpdated, onMoved, onDeleted }: CardItemProps) {
  const [editing, setEditing] = useState(false);
  const [title, setTitle] = useState(card.title);
  const [description, setDescription] = useState(card.description ?? '');
  const [busy, setBusy] = useState(false);

  const handleSave = async (e: FormEvent) => {
    e.preventDefault();
    if (!title.trim()) return;
    setBusy(true);
    try {
      const updated = await boardApi.updateCard(card.id, {
        title: title.trim(),
        description: description.trim() || null,
      });
      onUpdated(updated);
      setEditing(false);
    } finally {
      setBusy(false);
    }
  };

  const handleMove = async (newColId: number) => {
    if (newColId === card.column_id) return;
    setBusy(true);
    try {
      const moved = await boardApi.moveCard(card.id, newColId);
      onMoved(moved, card.column_id);
    } finally {
      setBusy(false);
    }
  };

  const handleDelete = async () => {
    setBusy(true);
    try {
      await boardApi.deleteCard(card.id);
      onDeleted(card.id, card.column_id);
    } finally {
      setBusy(false);
    }
  };

  if (editing) {
    return (
      <form
        onSubmit={handleSave}
        className="flex flex-col gap-2 rounded-lg border border-blue-300 bg-white p-3 shadow-sm"
      >
        <input
          type="text"
          value={title}
          onChange={(e) => setTitle(e.target.value)}
          className="rounded border border-slate-300 px-2 py-1 text-sm font-medium outline-none focus:border-blue-500"
          maxLength={200}
          required
        />
        <textarea
          rows={2}
          value={description}
          onChange={(e) => setDescription(e.target.value)}
          placeholder="Описание"
          className="rounded border border-slate-300 px-2 py-1 text-xs outline-none focus:border-blue-500"
        />
        <div className="flex gap-1.5">
          <Button type="submit" disabled={busy} className="px-2.5 py-1 text-xs">
            Сохранить
          </Button>
          <Button
            variant="secondary"
            onClick={() => {
              setTitle(card.title);
              setDescription(card.description ?? '');
              setEditing(false);
            }}
            className="px-2.5 py-1 text-xs"
          >
            Отмена
          </Button>
        </div>
      </form>
    );
  }

  return (
    <div
      draggable
      onDragStart={(e) => {
        e.dataTransfer.setData('text/plain', String(card.id));
        e.dataTransfer.setData('application/x-source-column', String(card.column_id));
      }}
      className="group rounded-lg border border-slate-200 bg-white p-3 shadow-xs transition hover:border-slate-300 hover:shadow-sm"
    >
      <div className="flex items-start justify-between gap-2">
        <p className="text-sm font-semibold text-slate-800">{card.title}</p>
        <div className="flex shrink-0 gap-1 opacity-0 transition group-hover:opacity-100">
          <button
            type="button"
            onClick={() => setEditing(true)}
            className="cursor-pointer rounded px-1.5 py-0.5 text-xs text-slate-500 hover:bg-slate-100 hover:text-slate-800"
            title="Редактировать"
          >
            ✎
          </button>
          <button
            type="button"
            onClick={() => void handleDelete()}
            disabled={busy}
            className="cursor-pointer rounded px-1.5 py-0.5 text-xs text-rose-500 hover:bg-rose-50 hover:text-rose-700"
            title="Удалить"
          >
            ✕
          </button>
        </div>
      </div>

      {card.description && (
        <p className="mt-1 whitespace-pre-wrap text-xs text-slate-600">{card.description}</p>
      )}

      {columns.length > 1 && (
        <div className="mt-2.5 flex items-center gap-1.5">
          <select
            aria-label="Переместить карточку в колонку"
            value={card.column_id}
            disabled={busy}
            onChange={(e) => void handleMove(Number(e.target.value))}
            className="w-full rounded border border-slate-200 bg-slate-50 px-2 py-1 text-xs text-slate-700 outline-none focus:border-blue-400"
          >
            {columns.map((col) => (
              <option key={col.id} value={col.id}>
                → {col.title}
              </option>
            ))}
          </select>
        </div>
      )}
    </div>
  );
}
