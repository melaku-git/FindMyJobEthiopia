export interface User {
  id: number;
  name: string;
  email: string;
  phone: string | null;
  telegram_chat_id: string | null;
  department: string | null;
  departments: string[] | null;
  qualification: string | null;
  experience_level: string | null;
  preferred_location: string | null;
  notify_email: boolean;
  notify_telegram: boolean;
  alert_frequency: 'instant' | 'daily';
  telegram_warning?: string | null;
  created_at?: string;
}

export interface AuthResponse {
  user: User;
  token: string;
}

export interface RegisterPayload {
  name: string;
  email: string;
  password: string;
  password_confirmation: string;
  phone?: string;
  department?: string;
  departments?: string[];
  qualification?: string;
  experience_level?: string;
  preferred_location?: string;
}

export interface LoginPayload {
  email: string;
  password: string;
}

export interface UpdateProfilePayload {
  name?: string;
  email?: string;
  phone?: string | null;
  telegram_chat_id?: string | null;
  department?: string | null;
  departments?: string[];
  qualification?: string | null;
  experience_level?: string | null;
  preferred_location?: string | null;
  notify_email?: boolean;
  notify_telegram?: boolean;
  alert_frequency?: 'instant' | 'daily';
  current_password?: string;
  password?: string;
  password_confirmation?: string;
}
