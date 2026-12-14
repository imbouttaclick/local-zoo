import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { boardApi } from '@/entities/board';
import type { Board } from '@/entities/board';
import { CreateBoardForm } from '@/features/create-board';
import { ApiError } from '@/shared/api';
import { Button } from '@/shared/ui';
import { Header } from '@/widgets/header';

export function BoardsPage() {
  const [boards, setBoards] = useState<Board[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    let active = true;
    boardApi
      .listBoards()
      .then((list) => {
        if (active) setBoards(list);
      })
      .catch((err: unknown) => {
        if (active) {
          setError(err instanceof ApiError ? err.message : 'Не удалось загрузить доски.');
        }
      })
      .finally(() => {
        if (active) setLoading(false);
      });

    return () => {
      active = false;
    };
  }, []);

  const handleCreated = (board: Board) => {
    setBoards((prev) => [
      { ...board, columns_count: board.columns?.length ?? 0 },
      ...prev,
    ]);
  };

  const handleDelete = async (boardId: number) => {
    await boardApi.deleteBoard(boardId);
    setBoards((prev) => prev.filter((b) => b.id !== boardId));
  };

  return (
    <div className="min-h-screen bg-slate-100">
      <Header />

      <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <div className="mb-6">
          <h1 className="text-2xl font-bold text-slate-900">Мои доски</h1>
          <p className="mt-1 text-sm text-slate-500">
            Создавайте доски, добавляйте колонки и управляйте задачами
          </p>
        </div>

        <div className="grid gap-6 lg:grid-cols-3">
          <div className="lg:col-span-1">
            <CreateBoardForm onCreated={handleCreated} />
          </div>

          <div className="lg:col-span-2">
            {error && (
              <div className="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                {error}
              </div>
            )}

            {loading ? (
              <div className="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                Загрузка досок...
              </div>
            ) : boards.length === 0 ? (
              <div className="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                У вас пока нет ни одной доски. Создайте первую слева!
              </div>
            ) : (
              <div className="grid gap-4 sm:grid-cols-2">
                {boards.map((board) => (
                  <div
                    key={board.id}
                    className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-blue-300 hover:shadow-sm"
                  >
                    <div>
                      <Link
                        to={`/boards/${board.id}`}
                        className="text-lg font-semibold text-slate-900 hover:text-blue-600"
                      >
                        {board.title}
                      </Link>
                      {board.description && (
                        <p className="mt-1.5 line-clamp-2 text-sm text-slate-600">
                          {board.description}
                        </p>
                      )}
                    </div>

                    <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                      <span className="text-xs text-slate-500">
                        Колонок: {board.columns_count ?? board.columns?.length ?? 0}
                      </span>
                      <div className="flex items-center gap-2">
                        <Link
                          to={`/boards/${board.id}`}
                          className="text-xs font-medium text-blue-600 hover:underline"
                        >
                          Открыть →
                        </Link>
                        <Button
                          variant="ghost"
                          onClick={() => void handleDelete(board.id)}
                          className="px-2 py-1 text-xs text-rose-600 hover:bg-rose-50"
                        >
                          Удалить
                        </Button>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>
      </main>
    </div>
  );
}
