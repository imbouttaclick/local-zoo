import { useState } from 'react';
import type { DragEvent } from 'react';
import { boardApi } from '@/entities/board';
import type { Board, BoardColumn, Card } from '@/entities/board';
import { CardItem, CreateCardForm } from '@/features/manage-card';
import { CreateColumnForm } from '@/features/manage-column';

interface BoardCanvasProps {
  board: Board;
  onBoardChange: (board: Board) => void;
}

export function BoardCanvas({ board, onBoardChange }: BoardCanvasProps) {
  const columns = board.columns ?? [];
  const [editingColId, setEditingColId] = useState<number | null>(null);
  const [editingTitle, setEditingTitle] = useState('');
  const [dragOverColId, setDragOverColId] = useState<number | null>(null);

  const updateColumns = (nextColumns: BoardColumn[]) => {
    onBoardChange({ ...board, columns: nextColumns });
  };

  const handleColumnCreated = (column: BoardColumn) => {
    updateColumns([...columns, { ...column, cards: column.cards ?? [] }]);
  };

  const handleColumnRename = async (columnId: number) => {
    if (!editingTitle.trim()) {
      setEditingColId(null);
      return;
    }
    const updated = await boardApi.updateColumn(columnId, { title: editingTitle.trim() });
    updateColumns(columns.map((c) => (c.id === columnId ? { ...c, title: updated.title } : c)));
    setEditingColId(null);
  };

  const handleColumnDelete = async (columnId: number) => {
    await boardApi.deleteColumn(columnId);
    updateColumns(columns.filter((c) => c.id !== columnId));
  };

  const handleCardCreated = (card: Card) => {
    updateColumns(
      columns.map((col) =>
        col.id === card.column_id ? { ...col, cards: [...(col.cards ?? []), card] } : col,
      ),
    );
  };

  const handleCardUpdated = (updatedCard: Card) => {
    updateColumns(
      columns.map((col) =>
        col.id === updatedCard.column_id
          ? {
              ...col,
              cards: (col.cards ?? []).map((c) => (c.id === updatedCard.id ? updatedCard : c)),
            }
          : col,
      ),
    );
  };

  const handleCardMoved = (movedCard: Card, fromColumnId: number) => {
    updateColumns(
      columns.map((col) => {
        if (col.id === fromColumnId && col.id === movedCard.column_id) {
          return {
            ...col,
            cards: (col.cards ?? []).map((c) => (c.id === movedCard.id ? movedCard : c)),
          };
        }
        if (col.id === fromColumnId) {
          return {
            ...col,
            cards: (col.cards ?? []).filter((c) => c.id !== movedCard.id),
          };
        }
        if (col.id === movedCard.column_id) {
          return {
            ...col,
            cards: [...(col.cards ?? []).filter((c) => c.id !== movedCard.id), movedCard],
          };
        }
        return col;
      }),
    );
  };

  const handleCardDeleted = (cardId: number, columnId: number) => {
    updateColumns(
      columns.map((col) =>
        col.id === columnId
          ? { ...col, cards: (col.cards ?? []).filter((c) => c.id !== cardId) }
          : col,
      ),
    );
  };

  const handleDrop = async (e: DragEvent<HTMLDivElement>, targetColumnId: number) => {
    e.preventDefault();
    setDragOverColId(null);

    const cardId = Number(e.dataTransfer.getData('text/plain'));
    const fromColumnId = Number(e.dataTransfer.getData('application/x-source-column'));
    if (!cardId || !fromColumnId || fromColumnId === targetColumnId) {
      return;
    }

    const moved = await boardApi.moveCard(cardId, targetColumnId);
    handleCardMoved(moved, fromColumnId);
  };

  return (
    <div className="flex items-start gap-4 overflow-x-auto pb-6">
      {columns.map((column) => {
        const cards = column.cards ?? [];
        const isDragOver = dragOverColId === column.id;

        return (
          <div
            key={column.id}
            onDragOver={(e) => {
              e.preventDefault();
              setDragOverColId(column.id);
            }}
            onDragLeave={() => setDragOverColId(null)}
            onDrop={(e) => void handleDrop(e, column.id)}
            className={`flex w-76 shrink-0 flex-col rounded-xl bg-slate-200/80 p-3.5 transition ${
              isDragOver ? 'ring-2 ring-blue-500' : ''
            }`}
          >
            <div className="mb-3 flex items-center justify-between gap-2">
              {editingColId === column.id ? (
                <input
                  autoFocus
                  value={editingTitle}
                  onChange={(e) => setEditingTitle(e.target.value)}
                  onBlur={() => void handleColumnRename(column.id)}
                  onKeyDown={(e) => {
                    if (e.key === 'Enter') {
                      void handleColumnRename(column.id);
                    }
                    if (e.key === 'Escape') {
                      setEditingColId(null);
                    }
                  }}
                  className="w-full rounded border border-blue-400 bg-white px-2 py-0.5 text-sm font-semibold outline-none"
                />
              ) : (
                <button
                  type="button"
                  onClick={() => {
                    setEditingColId(column.id);
                    setEditingTitle(column.title);
                  }}
                  className="cursor-pointer truncate text-left text-sm font-bold text-slate-800 hover:text-blue-600"
                  title="Нажмите, чтобы переименовать колонку"
                >
                  {column.title}{' '}
                  <span className="font-normal text-slate-500">({cards.length})</span>
                </button>
              )}

              <button
                type="button"
                onClick={() => void handleColumnDelete(column.id)}
                className="cursor-pointer rounded px-1.5 py-0.5 text-xs text-slate-500 hover:bg-rose-100 hover:text-rose-700"
                title="Удалить колонку"
              >
                ✕
              </button>
            </div>

            <div className="flex flex-col gap-2.5">
              {cards.map((card) => (
                <CardItem
                  key={card.id}
                  card={card}
                  columns={columns}
                  onUpdated={handleCardUpdated}
                  onMoved={handleCardMoved}
                  onDeleted={handleCardDeleted}
                />
              ))}
            </div>

            <CreateCardForm columnId={column.id} onCreated={handleCardCreated} />
          </div>
        );
      })}

      <CreateColumnForm boardId={board.id} onCreated={handleColumnCreated} />
    </div>
  );
}
