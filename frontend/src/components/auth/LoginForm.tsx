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
    <div className="p-4 sm:p-6 space-y-6">
      <div className="text-center space-y-2">
        <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-11 h-11 mx-auto drop-shadow" />
        <h1 className="text-2xl font-bold text-white tracking-tight drop-shadow-sm">
          FindMyJob Ethiopia
        </h1>
        <p className="text-sm text-white/85">
          Sign in or create an account before browsing vacancies across all fields.
        </p>
      </div>

      <form onSubmit={handleSubmit} className="space-y-4">
        {errorMsg && (
          <div className="bg-red-500/20 backdrop-blur-sm text-red-100 text-sm rounded-xl px-4 py-3">
            {errorMsg}
          </div>
        )}

        <div>
          <label className="block text-sm font-medium text-white/95 mb-1.5">Email</label>
          <input
            type="email"
            required
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="you@example.com"
            className="w-full min-h-[44px] bg-white/85 backdrop-blur-sm text-slate-900 placeholder:text-slate-500 rounded-xl px-4 py-2.5 text-base sm:text-sm border-0 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-blue"
          />
        </div>

        <div>
          <label className="block text-sm font-medium text-white/95 mb-1.5">Password</label>
          <PasswordInput
            required
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            placeholder="••••••••"
            className="w-full min-h-[44px] bg-white/85 backdrop-blur-sm text-slate-900 placeholder:text-slate-500 rounded-xl px-4 py-2.5 text-base sm:text-sm border-0 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-blue"
          />
        </div>

        <button
          type="submit"
          disabled={loginMutation.isPending}
          className="w-full min-h-[44px] bg-brand-blue hover:bg-brand-blue-dark text-white font-semibold py-2.5 rounded-xl text-sm shadow-sm transition-colors disabled:opacity-60 cursor-pointer"
        >
          {loginMutation.isPending ? 'Signing in...' : 'Sign In'}
        </button>
      </form>

      <div className="pt-1 space-y-2.5 text-center">
        <p className="text-xs text-white/80">
          New to FindMyJob Ethiopia? Create a profile to unlock your personalized For You feed and 24/7 alerts.
        </p>
        <Link
          to="/register"
          className="inline-flex items-center justify-center gap-2 w-full min-h-[44px] bg-white/15 hover:bg-white/25 backdrop-blur-sm text-white font-semibold py-2.5 px-4 rounded-xl text-sm transition-colors"
        >
          <span>Create Free Account</span>
          <ArrowRight className="w-4 h-4" />
        </Link>
      </div>
    </div>
  );
};
