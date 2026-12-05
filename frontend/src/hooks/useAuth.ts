import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useNavigate } from 'react-router-dom';
import { loginUser, logoutUser, registerUser, updateProfile } from '../api/auth';
import { useAuthStore } from '../store/authStore';
import type { LoginPayload, RegisterPayload, UpdateProfilePayload } from '../types/user';

export const useAuth = () => {
  const { user, token, isAuthenticated, setAuth, setUser, logout } = useAuthStore();
  const navigate = useNavigate();
  const queryClient = useQueryClient();

  const loginMutation = useMutation({
    mutationFn: (payload: LoginPayload) => loginUser(payload),
    onSuccess: (data) => {
      setAuth(data.user, data.token);
      navigate('/');
    },
  });

  const registerMutation = useMutation({
    mutationFn: (payload: RegisterPayload) => registerUser(payload),
    onSuccess: (data) => {
      setAuth(data.user, data.token);
      navigate('/profile');
    },
  });

  const updateProfileMutation = useMutation({
    mutationFn: (payload: UpdateProfilePayload) => updateProfile(payload),
    onSuccess: (updated) => {
      setUser(updated);
      queryClient.invalidateQueries({ queryKey: ['profile'] });
      queryClient.invalidateQueries({ queryKey: ['for-you-jobs'] });
      queryClient.invalidateQueries({ queryKey: ['for-you-recent'] });
      queryClient.invalidateQueries({ queryKey: ['notifications'] });
    },
  });

  const handleLogout = async () => {
    try {
      await logoutUser();
    } catch {
      // Clear local auth state even if token is already expired
    } finally {
      logout();
      queryClient.clear();
      navigate('/');
    }
  };

  return {
    user,
    token,
    isAuthenticated,
    loginMutation,
    registerMutation,
    updateProfileMutation,
    logout: handleLogout,
  };
};
