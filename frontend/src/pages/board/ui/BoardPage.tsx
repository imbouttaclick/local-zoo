import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { boardApi } from '@/entities/board';
import type { Board } from '@/entities/board';
import { ApiError } from '@/shared/api';
import { Button } from '@/shared/ui';
import { BoardCanvas } from '@/widgets/board-canvas';
import { Header } from '@/widgets/header';

export function BoardPage() {
  const { boardId } = useParams<{ boardId: string }>();
  const navigate = useNavigate();

  const [board, setBoard] = useState<Board | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [editingTitle, setEditingTitle] = useState(false);
  const [titleDraft, setTitleDraft] = useState('');

  useEffect(() => {
    const id = Number(boardId);
    if (!Number.isInteger(id) || id <= 0) {
      setError('Некорректный идентификатор доски.');
      setLoading(false);
      return;
    }

    let active = true;
    setLoading(true);
    setError(null);

    boardApi
      .getBoard(id)
      .then((loaded) => {
        if (active) {
          setBoard(loaded);
          setTitleDraft(loaded.title);
        }
      })
      .catch((err: unknown) => {
        if (active) {
          setError(err instanceof ApiError ? err.message : 'Не удалось загрузить доску.');
        }
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, [boardId]);

  const handleRenameBoard = async () => {
    if (!board || !titleDraft.trim()) {
      setEditingTitle(false);
      return;
    }
    const updated = await boardApi.updateBoard(board.id, { title: titleDraft.trim() });
    setBoard(updated);
    setEditingTitle(false);
  };

  const handleDeleteBoard = async () => {
    if (!board) return;
    await boardApi.deleteBoard(board.id);
    void navigate('/boards', { replace: true });
  };

  return (
    <div className="min-h-screen bg-slate-100">
      <Header />

      <main className="mx-auto max-w-7xl px-4 py-6 sm:px-6">
        <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <Link
              to="/boards"
              className="rounded-lg bg-white px-3 py-1.5 text-sm font-medium text-slate-600 shadow-xs hover:text-blue-600"
            >
              ← Все доски
            </Link>

            {board &&
              (editingTitle ? (
                <input
                  autoFocus
                  value={titleDraft}
                  onChange={(e) => setTitleDraft(e.target.value)}
                  onBlur={() => void handleRenameBoard()}
                  onKeyDown={(e) => {
                    if (e.key === 'Enter') void handleRenameBoard();
                    if (e.key === 'Escape') {
                      setTitleDraft(board.title);
                      setEditingTitle(false);
                    }
                  }}
                  className="rounded-lg border border-blue-400 bg-white px-2.5 py-1 text-xl font-bold outline-none"
                />
              ) : (
                <button
                  type="button"
                  onClick={() => setEditingTitle(true)}
                  className="cursor-pointer text-left text-xl font-bold text-slate-900 hover:text-blue-600"
                  title="Нажмите, чтобы переименовать доску"
                >
                  {board.title}
                </button>
              ))}
          </div>

          {board && (
            <Button variant="danger" onClick={() => void handleDeleteBoard()}>
              Удалить доску
            </Button>
          )}
        </div>

        {board?.description && (
          <p className="mb-5 text-sm text-slate-600">{board.description}</p>
        )}

        {loading && (
          <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
            Загрузка доски...
          </div>
        )}

        {error && (
          <div className="rounded-xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-700">
            {error}
          </div>
        )}

        {!loading && !error && board && <BoardCanvas board={board} onBoardChange={setBoard} />}
      </main>
    </div>
  );
}
