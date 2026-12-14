import { Link } from 'react-router-dom';
import { RegisterForm } from '@/features/auth-by-email';

export function RegisterPage() {
  return (
    <div className="flex min-h-screen items-center justify-center px-4">
      <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
        <div className="mb-6 text-center">
          <h1 className="text-2xl font-bold text-slate-900">Регистрация</h1>
          <p className="mt-1 text-sm text-slate-500">Создайте аккаунт для работы с канбан-досками</p>
        </div>

        <RegisterForm />

        <p className="mt-5 text-center text-sm text-slate-600">
          Уже есть аккаунт?{' '}
          <Link to="/login" className="font-medium text-blue-600 hover:underline">
            Войти
          </Link>
        </p>
      </div>
    </div>
  );
}
