import React from 'react';
import { LoginForm } from '../components/auth/LoginForm';

export const LoginPage: React.FC = () => {
  return (
    <div className="max-w-md mx-auto px-4 py-14">
      <LoginForm />
    </div>
  );
};
