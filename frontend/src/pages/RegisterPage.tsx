import React from 'react';
import { RegisterForm } from '../components/auth/RegisterForm';

export const RegisterPage: React.FC = () => {
  return (
    <div className="max-w-xl mx-auto px-4 py-12">
      <RegisterForm />
    </div>
  );
};
