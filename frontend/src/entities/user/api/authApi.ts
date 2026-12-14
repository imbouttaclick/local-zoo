import { apiRequest } from '@/shared/api';
import type { LoginDto, RegisterDto, User } from '../model/types';

export const authApi = {
  async me(): Promise<User> {
    const data = await apiRequest<{ user: User }>('/api/auth/me');
    return data.user;
  },

  async login(dto: LoginDto): Promise<User> {
    const data = await apiRequest<{ user: User }>('/api/auth/login', {
      method: 'POST',
      body: JSON.stringify(dto),
    });
    return data.user;
  },

  async register(dto: RegisterDto): Promise<User> {
    const data = await apiRequest<{ user: User }>('/api/auth/register', {
      method: 'POST',
      body: JSON.stringify(dto),
    });
    return data.user;
  },

  async logout(): Promise<void> {
    await apiRequest<void>('/api/auth/logout', { method: 'POST' });
  },
};
