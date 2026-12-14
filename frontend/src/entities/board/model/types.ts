export interface Card {
  id: number;
  column_id: number;
  assignee_id: number | null;
  title: string;
  description: string | null;
  position: number;
  due_date: string | null;
  created_at?: string;
  updated_at?: string;
}

export interface BoardColumn {
  id: number;
  board_id: number;
  title: string;
  position: number;
  cards?: Card[];
  created_at?: string;
  updated_at?: string;
}

export interface Board {
  id: number;
  title: string;
  description: string | null;
  owner_id: number;
  columns_count?: number;
  columns?: BoardColumn[];
  created_at?: string;
  updated_at?: string;
}

export interface CreateBoardDto {
  title: string;
  description?: string | null;
  with_default_columns?: boolean;
}

export interface UpdateBoardDto {
  title?: string;
  description?: string | null;
}

export interface CreateColumnDto {
  title: string;
  position?: number;
}

export interface UpdateColumnDto {
  title?: string;
  position?: number;
}

export interface CreateCardDto {
  title: string;
  description?: string | null;
  due_date?: string | null;
  position?: number;
}

export interface UpdateCardDto {
  title?: string;
  description?: string | null;
  column_id?: number;
  position?: number;
  due_date?: string | null;
}
