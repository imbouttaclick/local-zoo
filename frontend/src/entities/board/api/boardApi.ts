import { apiRequest } from '@/shared/api';
import type {
  Board,
  BoardColumn,
  Card,
  CreateBoardDto,
  CreateCardDto,
  CreateColumnDto,
  UpdateBoardDto,
  UpdateCardDto,
  UpdateColumnDto,
} from '../model/types';

export const boardApi = {
  async listBoards(): Promise<Board[]> {
    const data = await apiRequest<{ boards: Board[] }>('/api/boards');
    return data.boards;
  },

  async getBoard(boardId: number): Promise<Board> {
    const data = await apiRequest<{ board: Board }>(`/api/boards/${boardId}`);
    return data.board;
  },

  async createBoard(dto: CreateBoardDto): Promise<Board> {
    const data = await apiRequest<{ board: Board }>('/api/boards', {
      method: 'POST',
      body: JSON.stringify(dto),
    });
    return data.board;
  },

  async updateBoard(boardId: number, dto: UpdateBoardDto): Promise<Board> {
    const data = await apiRequest<{ board: Board }>(`/api/boards/${boardId}`, {
      method: 'PATCH',
      body: JSON.stringify(dto),
    });
    return data.board;
  },

  async deleteBoard(boardId: number): Promise<void> {
    await apiRequest<void>(`/api/boards/${boardId}`, { method: 'DELETE' });
  },

  async createColumn(boardId: number, dto: CreateColumnDto): Promise<BoardColumn> {
    const data = await apiRequest<{ column: BoardColumn }>(`/api/boards/${boardId}/columns`, {
      method: 'POST',
      body: JSON.stringify(dto),
    });
    return data.column;
  },

  async updateColumn(columnId: number, dto: UpdateColumnDto): Promise<BoardColumn> {
    const data = await apiRequest<{ column: BoardColumn }>(`/api/columns/${columnId}`, {
      method: 'PATCH',
      body: JSON.stringify(dto),
    });
    return data.column;
  },

  async deleteColumn(columnId: number): Promise<void> {
    await apiRequest<void>(`/api/columns/${columnId}`, { method: 'DELETE' });
  },

  async createCard(columnId: number, dto: CreateCardDto): Promise<Card> {
    const data = await apiRequest<{ card: Card }>(`/api/columns/${columnId}/cards`, {
      method: 'POST',
      body: JSON.stringify(dto),
    });
    return data.card;
  },

  async updateCard(cardId: number, dto: UpdateCardDto): Promise<Card> {
    const data = await apiRequest<{ card: Card }>(`/api/cards/${cardId}`, {
      method: 'PATCH',
      body: JSON.stringify(dto),
    });
    return data.card;
  },

  async moveCard(cardId: number, targetColumnId: number, position?: number): Promise<Card> {
    const data = await apiRequest<{ card: Card }>(`/api/cards/${cardId}/move`, {
      method: 'PATCH',
      body: JSON.stringify({
        target_column_id: targetColumnId,
        ...(position !== undefined ? { position } : {}),
      }),
    });
    return data.card;
  },

  async deleteCard(cardId: number): Promise<void> {
    await apiRequest<void>(`/api/cards/${cardId}`, { method: 'DELETE' });
  },
};
