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

export interface TestNotificationResponse {
  email: string;
  telegram: string;
  messages: string[];
}

export const fetchNotifications = async (): Promise<NotificationLogItem[]> => {
  const { data } = await api.get<NotificationLogItem[]>('/notifications');
  return data;
};

export const sendTestNotification = async (): Promise<TestNotificationResponse> => {
  const { data } = await api.post<TestNotificationResponse>('/notifications/test');
  return data;
};
