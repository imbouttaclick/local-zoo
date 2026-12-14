import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '@/entities/user';
import { Button } from '@/shared/ui';

export function Header() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();

  const handleLogout = async () => {
    await logout();
    void navigate('/login', { replace: true });
  };

  return (
    <header className="border-b border-slate-200 bg-white">
      <div className="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6">
        <Link to="/boards" className="flex items-center gap-2 text-lg font-bold text-blue-600">
          <span className="inline-flex h-7 w-7 items-center justify-center rounded-md bg-blue-600 text-sm text-white">
            T
          </span>
          <span>Trello Clone</span>
        </Link>

        {user && (
          <div className="flex items-center gap-3">
            <div className="hidden text-right sm:block">
              <p className="text-sm font-medium text-slate-800">{user.name}</p>
              <p className="text-xs text-slate-500">{user.email}</p>
            </div>
            <Button variant="secondary" onClick={() => void handleLogout()}>
              Выйти
            </Button>
          </div>
        )}
      </div>
    </header>
  );
}
