import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, Bell, BookmarkCheck, Sparkles } from 'lucide-react';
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
    <div className="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden grid grid-cols-1 md:grid-cols-12">
      {/* Left: Create Account Callout for New Users */}
      <div className="md:col-span-5 bg-slate-900 text-white p-6 sm:p-8 flex flex-col justify-between gap-6">
        <div className="space-y-4">
          <div className="flex items-center gap-2.5">
            <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-8 h-8" />
            <span className="font-bold text-lg tracking-tight">FindMyJob Ethiopia</span>
          </div>
          <div>
            <h1 className="text-xl sm:text-2xl font-bold leading-snug">
              Create your account before browsing
            </h1>
            <p className="text-slate-300 text-sm mt-2 leading-relaxed">
              Sign in or create a free job-seeker account first so we can personalize your feed and send automated vacancy alerts.
            </p>
          </div>
          <ul className="space-y-2.5 text-xs sm:text-sm text-slate-300">
            <li className="flex items-start gap-2">
              <Sparkles className="w-4 h-4 text-brand-gold shrink-0 mt-0.5" />
              <span>Personalized &ldquo;For You&rdquo; feed matched to your professions</span>
            </li>
            <li className="flex items-start gap-2">
              <Bell className="w-4 h-4 text-brand-gold shrink-0 mt-0.5" />
              <span>24/7 Email &amp; Telegram alerts when new vacancies open</span>
            </li>
            <li className="flex items-start gap-2">
              <BookmarkCheck className="w-4 h-4 text-brand-gold shrink-0 mt-0.5" />
              <span>Automatic deadline reminders for your saved jobs</span>
            </li>
          </ul>
        </div>

        <Link
          to="/register"
          className="inline-flex items-center justify-center gap-2 w-full bg-brand-blue hover:bg-brand-blue-dark text-white font-semibold py-2.5 px-4 rounded-xl text-sm transition-colors"
        >
          <span>Create Free Account</span>
          <ArrowRight className="w-4 h-4" />
        </Link>
      </div>

      {/* Right: Sign In Form */}
      <form onSubmit={handleSubmit} className="md:col-span-7 p-6 sm:p-8 space-y-5 flex flex-col justify-center">
        <div>
          <h2 className="text-2xl font-bold text-slate-900">Sign in to your account</h2>
          <p className="text-sm text-slate-500 mt-1">
            Already registered? Enter your credentials to continue.
          </p>
        </div>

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
            className="w-full min-h-[44px] border border-slate-200 rounded-lg px-3.5 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
          />
        </div>

        <div>
          <label className="block text-sm font-medium text-slate-700 mb-1">Password</label>
          <PasswordInput
            required
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            placeholder="••••••••"
            className="w-full min-h-[44px] border border-slate-200 rounded-lg px-3.5 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
          />
        </div>

        <button
          type="submit"
          disabled={loginMutation.isPending}
          className="w-full min-h-[44px] bg-brand-blue hover:bg-brand-blue-dark text-white font-semibold py-2.5 rounded-lg text-sm transition-colors disabled:opacity-60"
        >
          {loginMutation.isPending ? 'Signing in...' : 'Sign In'}
        </button>

        <p className="text-center text-sm text-slate-500">
          Don&apos;t have an account yet?{' '}
          <Link to="/register" className="text-brand-blue font-semibold hover:underline">
            Create an account
          </Link>
        </p>
      </form>
    </div>
  );
};
