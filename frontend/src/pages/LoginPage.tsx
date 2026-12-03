import React from 'react';
import { LoginForm } from '../components/auth/LoginForm';

export const LoginPage: React.FC = () => {
  return (
    <div
      className="relative min-h-screen bg-slate-900 bg-cover bg-center bg-no-repeat flex items-center justify-center px-4 py-10"
      style={{ backgroundImage: "url('/images/auth-professions-bg.jpg')" }}
    >
      <div className="absolute inset-0 bg-slate-900/35" aria-hidden="true" />
      <div className="relative z-10 w-full max-w-md">
        <LoginForm />
      </div>
    </div>
  );
};
