import api from './axios';
import type {
  AuthResponse,
  LoginPayload,
  RegisterPayload,
  UpdateProfilePayload,
  User,
} from '../types/user';
import type { NotificationLogItem } from '../types/job';

export const registerUser = async (payload: RegisterPayload): Promise<AuthResponse> => {
  const { data } = await api.post<AuthResponse>('/register', payload);
  return data;
};

export const loginUser = async (payload: LoginPayload): Promise<AuthResponse> => {
  const { data } = await api.post<AuthResponse>('/login', payload);
  return data;
};

export const logoutUser = async (): Promise<void> => {
  await api.post('/logout');
};

export const fetchProfile = async (): Promise<User> => {
  const { data } = await api.get<User>('/user');
  return data;
};

export const updateProfile = async (payload: UpdateProfilePayload): Promise<User> => {
  const { data } = await api.put<User>('/user', payload);
  return data;
};

export interface NotificationStatus {
  telegram_configured: boolean;
  telegram_bot_username: string | null;
  mail_configured: boolean;
}

export interface TestNotificationResponse {
  email: string;
  telegram: string;
  resolved_chat_id?: string | null;
  messages: string[];
}

export const fetchNotifications = async (): Promise<NotificationLogItem[]> => {
  const { data } = await api.get<NotificationLogItem[]>('/notifications');
  return data;
};

export const fetchNotificationStatus = async (): Promise<NotificationStatus> => {
  const { data } = await api.get<NotificationStatus>('/notifications/status');
  return data;
};

export const sendTestNotification = async (payload?: {
  notify_email?: boolean;
  notify_telegram?: boolean;
  telegram_chat_id?: string;
}): Promise<TestNotificationResponse> => {
  const { data } = await api.post<TestNotificationResponse>('/notifications/test', payload ?? {});
  return data;
};

export interface SendMatchingResponse {
  matched: number;
  sent_channels: number;
  message: string;
}

export const sendMatchingNotifications = async (): Promise<SendMatchingResponse> => {
  const { data } = await api.post<SendMatchingResponse>('/notifications/send-matching');
  return data;
};
