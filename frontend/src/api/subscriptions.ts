import api from './axios';

export interface SubscribePayload {
  email: string;
  category_id?: number | null;
  qualification?: string | null;
}

export const subscribeToAlerts = async (payload: SubscribePayload) => {
  const { data } = await api.post('/subscribe', payload);
  return data;
};
