import { Link } from 'react-router-dom';
import { LoginForm } from '@/features/auth-by-email';

export function LoginPage() {
  return (
    <div className="flex min-h-screen items-center justify-center px-4">
      <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
        <div className="mb-6 text-center">
          <h1 className="text-2xl font-bold text-slate-900">Вход в Trello</h1>
          <p className="mt-1 text-sm text-slate-500">Войдите, чтобы управлять своими досками</p>
        </div>

        <LoginForm />

        <p className="mt-5 text-center text-sm text-slate-600">
          Нет аккаунта?{' '}
          <Link to="/register" className="font-medium text-blue-600 hover:underline">
            Зарегистрироваться
          </Link>
        </p>
      </div>
    </div>
  );
}
