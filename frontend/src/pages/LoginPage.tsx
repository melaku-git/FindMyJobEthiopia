import React from 'react';
import { LoginForm } from '../components/auth/LoginForm';

export const LoginPage: React.FC = () => {
  return (
    <div className="min-h-screen bg-gradient-to-b from-slate-50 via-blue-50/40 to-white flex items-center justify-center px-4 py-10">
      <div className="w-full max-w-4xl">
        <LoginForm />
      </div>
    </div>
  );
};
