export interface ApiEnvelope<T> {
  status: 'ok' | 'error';
  message?: string;
  data?: T;
  errors?: Record<string, string>;
}

export class ApiError extends Error {
  public readonly statusCode: number;
  public readonly errors: Record<string, string>;

  constructor(message: string, statusCode: number, errors: Record<string, string> = {}) {
    super(message);
    this.name = 'ApiError';
    this.statusCode = statusCode;
    this.errors = errors;
  }
}

const API_BASE = (import.meta.env.VITE_API_URL as string | undefined) ?? '';

export async function apiRequest<T>(path: string, init: RequestInit = {}): Promise<T> {
  const headers = new Headers(init.headers);
  if (!headers.has('Accept')) {
    headers.set('Accept', 'application/json');
  }
  if (init.body !== undefined && !headers.has('Content-Type')) {
    headers.set('Content-Type', 'application/json');
  }

  const response = await fetch(`${API_BASE}${path}`, {
    ...init,
    headers,
    credentials: 'include',
  });

  if (response.status === 204) {
    return undefined as T;
  }

  const payload = (await response.json().catch(() => null)) as ApiEnvelope<T> | null;

  if (!response.ok || payload?.status === 'error') {
    throw new ApiError(
      payload?.message ?? `HTTP error ${response.status}`,
      response.status,
      payload?.errors ?? {},
    );
  }

  return (payload?.data ?? undefined) as T;
}
