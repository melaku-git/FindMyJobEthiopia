import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { ArrowRight, Bell, Search, Sparkles } from 'lucide-react';
import { useMutation } from '@tanstack/react-query';
import { useCategories, useJobs } from '../hooks/useJobs';
import { JobCard } from '../components/jobs/JobCard';
import { subscribeToAlerts } from '../api/subscriptions';

export const HomePage: React.FC = () => {
  const navigate = useNavigate();
  const [searchQuery, setSearchQuery] = useState('');
  const [alertEmail, setAlertEmail] = useState('');
  const [alertCategory, setAlertCategory] = useState<string>('');
  const [subscribedMsg, setSubscribedMsg] = useState<string | null>(null);

  const { data: categories = [] } = useCategories();
  const { data: latestJobs, isLoading: jobsLoading } = useJobs({ per_page: 6 });

  const subscribeMutation = useMutation({
    mutationFn: subscribeToAlerts,
    onSuccess: (res) => {
      setSubscribedMsg(res.message ?? 'Subscribed successfully!');
      setAlertEmail('');
    },
  });

  const handleSearchSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const params = new URLSearchParams();
    if (searchQuery.trim()) params.set('search', searchQuery.trim());
    navigate(`/jobs${params.toString() ? `?${params.toString()}` : ''}`);
  };

  const handleSubscribe = (e: React.FormEvent) => {
    e.preventDefault();
    setSubscribedMsg(null);
    subscribeMutation.mutate({
      email: alertEmail,
      category_id: alertCategory ? Number(alertCategory) : null,
    });
  };

  return (
    <div>
      {/* Hero Section */}
      <section className="bg-gradient-to-br from-brand-blue via-brand-blue to-brand-blue-dark text-white py-16 sm:py-20">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 text-center">
          <div className="inline-flex items-center gap-2 bg-white/15 backdrop-blur-sm px-3.5 py-1.5 rounded-full text-xs font-medium text-amber-200 mb-5">
            <Sparkles className="w-3.5 h-3.5 text-brand-gold" />
            ReliefWeb · Ethiojobs · UN Jobs — Unified
          </div>

          <h1 className="text-3xl sm:text-5xl font-extrabold tracking-tight max-w-3xl mx-auto">
            FindMyJob <span className="text-brand-gold">Ethiopia</span>
          </h1>
          <p className="mt-4 text-base sm:text-xl text-blue-100 max-w-2xl mx-auto">
            Every opportunity. One platform. Personalized for you.
          </p>

          <form
            onSubmit={handleSearchSubmit}
            className="mt-8 max-w-2xl mx-auto bg-white rounded-2xl p-2 shadow-lg flex flex-col sm:flex-row gap-2"
          >
            <div className="flex-1 flex items-center px-3 gap-2.5">
              <Search className="w-5 h-5 text-gray-400 shrink-0" />
              <input
                type="text"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                placeholder="Job title, NGO, UN agency, or keyword..."
                className="w-full py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none"
              />
            </div>
            <button
              type="submit"
              className="bg-brand-gold hover:bg-brand-gold-dark text-gray-950 font-semibold px-6 py-3 rounded-xl text-sm transition-colors shrink-0"
            >
              Search Jobs
            </button>
          </form>

          <div className="mt-6 flex flex-wrap justify-center gap-4 text-xs sm:text-sm text-blue-100">
            <Link to="/jobs?fresh_graduate=true" className="hover:text-brand-gold underline">
              Fresh Graduate Jobs
            </Link>
            <span>·</span>
            <Link to="/jobs?sector=NGO" className="hover:text-brand-gold underline">
              NGO Vacancies
            </Link>
            <span>·</span>
            <Link to="/jobs?sector=UN" className="hover:text-brand-gold underline">
              UN Opportunities
            </Link>
          </div>
        </div>
      </section>

      {/* Categories Section */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12">
        <div className="flex items-center justify-between mb-6">
          <div>
            <h2 className="text-xl sm:text-2xl font-bold text-gray-900">Browse by Department</h2>
            <p className="text-sm text-gray-500 mt-1">
              Automatically categorized vacancies matched to your degree and field
            </p>
          </div>
          <Link
            to="/jobs"
            className="text-sm font-medium text-brand-blue hover:underline inline-flex items-center gap-1"
          >
            All jobs <ArrowRight className="w-4 h-4" />
          </Link>
        </div>

        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
          {categories.map((cat) => (
            <Link
              key={cat.id}
              to={`/jobs?category=${cat.id}`}
              className="bg-white rounded-xl border border-gray-100 p-4 hover:border-brand-blue hover:shadow-md transition-all flex items-center gap-3"
            >
              <span className="text-2xl">{cat.icon ?? '💼'}</span>
              <div className="min-w-0">
                <p className="font-semibold text-gray-900 text-sm truncate">{cat.name}</p>
                <p className="text-xs text-gray-400">
                  {cat.jobs_count ?? 0} open {cat.jobs_count === 1 ? 'role' : 'roles'}
                </p>
              </div>
            </Link>
          ))}
        </div>
      </section>

      {/* Latest Jobs */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-6">
        <div className="flex items-center justify-between mb-6">
          <h2 className="text-xl sm:text-2xl font-bold text-gray-900">Latest Vacancies</h2>
          <Link
            to="/jobs"
            className="text-sm font-medium text-brand-blue hover:underline inline-flex items-center gap-1"
          >
            View all <ArrowRight className="w-4 h-4" />
          </Link>
        </div>

        {jobsLoading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {[...Array(4)].map((_, i) => (
              <div key={i} className="bg-white rounded-xl h-36 animate-pulse border border-gray-100" />
            ))}
          </div>
        ) : latestJobs && latestJobs.data.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {latestJobs.data.map((job) => (
              <JobCard key={job.id} job={job} />
            ))}
          </div>
        ) : (
          <div className="bg-white rounded-xl border border-gray-100 p-10 text-center text-gray-500">
            No active vacancies yet. Run <code className="bg-gray-100 px-2 py-0.5 rounded">php artisan scrape:reliefweb</code> to fetch live Ethiopian jobs.
          </div>
        )}
      </section>

      {/* Guest Email Subscription Banner */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 py-12">
        <div className="bg-brand-blue-light border border-blue-100 rounded-2xl p-6 sm:p-10 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
          <div className="max-w-xl">
            <div className="inline-flex items-center gap-2 text-brand-blue font-semibold text-sm mb-2">
              <Bell className="w-4 h-4 text-brand-gold" /> Instant Job Alerts
            </div>
            <h3 className="text-xl sm:text-2xl font-bold text-gray-900">
              Never miss a deadline in your field
            </h3>
            <p className="text-sm text-gray-600 mt-1">
              Subscribe with your email to get notified whenever new matching vacancies are scraped, or create a free account for Telegram alerts.
            </p>
          </div>

          <form onSubmit={handleSubscribe} className="w-full lg:w-auto flex flex-col sm:flex-row gap-3">
            <input
              type="email"
              required
              value={alertEmail}
              onChange={(e) => setAlertEmail(e.target.value)}
              placeholder="Enter your email"
              className="border border-gray-200 bg-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue min-w-[220px]"
            />
            <select
              value={alertCategory}
              onChange={(e) => setAlertCategory(e.target.value)}
              className="border border-gray-200 bg-white rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
            >
              <option value="">All Departments</option>
              {categories.map((cat) => (
                <option key={cat.id} value={cat.id}>
                  {cat.name}
                </option>
              ))}
            </select>
            <button
              type="submit"
              disabled={subscribeMutation.isPending}
              className="bg-brand-blue hover:bg-brand-blue-dark text-white font-semibold px-5 py-2.5 rounded-xl text-sm transition-colors whitespace-nowrap disabled:opacity-60"
            >
              {subscribeMutation.isPending ? 'Subscribing...' : 'Subscribe'}
            </button>
          </form>
        </div>
        {subscribedMsg && (
          <p className="mt-3 text-sm text-green-700 font-medium text-right">{subscribedMsg}</p>
        )}
      </section>
    </div>
  );
};
