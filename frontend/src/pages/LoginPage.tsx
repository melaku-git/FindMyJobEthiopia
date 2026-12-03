import React from 'react';
import { LoginForm } from '../components/auth/LoginForm';

export const LoginPage: React.FC = () => {
  return (
    <div className="relative min-h-screen overflow-hidden flex items-center justify-center px-4 py-10 bg-slate-900">
      <div
        className="absolute inset-0 bg-cover bg-center bg-no-repeat blur-[3px] scale-105"
        style={{ backgroundImage: "url('/images/auth-professions-bg.jpg')" }}
        aria-hidden="true"
      />
      <div className="absolute inset-0 bg-slate-950/50" aria-hidden="true" />
      <div className="relative z-10 w-full max-w-md">
        <LoginForm />
      </div>
    </div>
  );
};
