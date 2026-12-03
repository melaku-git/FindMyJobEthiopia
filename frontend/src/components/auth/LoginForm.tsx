import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight } from 'lucide-react';
import { useAuth } from '../../hooks/useAuth';
import { PasswordInput } from '../common/PasswordInput';

export const LoginForm: React.FC = () => {
  const { loginMutation } = useAuth();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    loginMutation.mutate({ email, password });
  };

  const errorMsg =
    (loginMutation.error as { response?: { data?: { message?: string } } } | null)?.response?.data
      ?.message ?? (loginMutation.isError ? 'Invalid email or password.' : null);

  return (
    <div className="bg-white/95 backdrop-blur-md rounded-2xl shadow-xl border border-white/80 p-6 sm:p-8 space-y-6">
      <div className="text-center space-y-2">
        <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-11 h-11 mx-auto" />
        <h1 className="text-2xl font-bold text-slate-900 tracking-tight">
          FindMyJob Ethiopia
        </h1>
        <p className="text-sm text-slate-600">
          Sign in or create an account before browsing vacancies across all fields.
        </p>
      </div>

      <form onSubmit={handleSubmit} className="space-y-4">
        {errorMsg && (
          <div className="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3">
            {errorMsg}
          </div>
        )}

        <div>
          <label className="block text-sm font-medium text-slate-700 mb-1">Email</label>
          <input
            type="email"
            required
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="you@example.com"
            className="w-full min-h-[44px] bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
          />
        </div>

        <div>
          <label className="block text-sm font-medium text-slate-700 mb-1">Password</label>
          <PasswordInput
            required
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            placeholder="••••••••"
            className="w-full min-h-[44px] bg-white border border-slate-200 rounded-lg px-3.5 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
          />
        </div>

        <button
          type="submit"
          disabled={loginMutation.isPending}
          className="w-full min-h-[44px] bg-brand-blue hover:bg-brand-blue-dark text-white font-semibold py-2.5 rounded-lg text-sm transition-colors disabled:opacity-60 cursor-pointer"
        >
          {loginMutation.isPending ? 'Signing in...' : 'Sign In'}
        </button>
      </form>

      <div className="pt-4 border-t border-slate-200 space-y-2.5 text-center">
        <p className="text-xs text-slate-500">
          New to FindMyJob Ethiopia? Create a profile to unlock your personalized For You feed and 24/7 alerts.
        </p>
        <Link
          to="/register"
          className="inline-flex items-center justify-center gap-2 w-full min-h-[44px] bg-slate-50 hover:bg-brand-blue-light border border-slate-200 hover:border-brand-blue text-brand-blue font-semibold py-2.5 px-4 rounded-lg text-sm transition-colors"
        >
          <span>Create Free Account</span>
          <ArrowRight className="w-4 h-4" />
        </Link>
      </div>
    </div>
  );
};
