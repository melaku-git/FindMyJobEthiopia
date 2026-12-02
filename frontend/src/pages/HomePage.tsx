import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useMutation, useQuery } from '@tanstack/react-query';
import { fetchJobs, fetchCategories } from '../api/jobs';
import { subscribeToAlerts } from '../api/subscriptions';

export const HomePage: React.FC = () => {
  const navigate = useNavigate();
  const [search, setSearch] = useState('');
  const [alertEmail, setAlertEmail] = useState('');
  const [alertCategory, setAlertCategory] = useState('');
  const [subscribedMsg, setSubscribedMsg] = useState<string | null>(null);

  const { data: categories = [] } = useQuery({
    queryKey: ['categories'],
    queryFn: fetchCategories,
  });

  const { data: latestJobs } = useQuery({
    queryKey: ['latest-jobs'],
    queryFn: () => fetchJobs({ per_page: 6, sort_by: 'posted_at', sort_dir: 'desc' }),
  });

  const subscribeMutation = useMutation({
    mutationFn: subscribeToAlerts,
    onSuccess: (res) => {
      setSubscribedMsg(res.message ?? 'Subscribed successfully!');
      setAlertEmail('');
    },
  });

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    if (search.trim()) {
      navigate(`/jobs?search=${encodeURIComponent(search.trim())}`);
    } else {
      navigate('/jobs');
    }
  };

  const handleSubscribe = (e: React.FormEvent) => {
    e.preventDefault();
    setSubscribedMsg(null);
    subscribeMutation.mutate({
      email: alertEmail,
      category_id: alertCategory ? Number(alertCategory) : null,
    });
  };

  const isExpiringSoon = (deadline: string | null) => {
    if (!deadline) return false;
    return new Date(deadline).getTime() <= Date.now() + 3 * 24 * 60 * 60 * 1000;
  };

  return (
    <div className="min-h-screen bg-gray-50">
      {/* HERO */}
      <section className="bg-gradient-to-br from-brand-blue to-brand-blue-dark text-white py-12 md:py-16 px-4">
        <div className="max-w-4xl mx-auto text-center">
          <div className="inline-flex items-center gap-2 bg-white/20 rounded-full px-4 py-1.5 text-xs sm:text-sm mb-5">
            🌐 ReliefWeb · Ethiojobs · UN Jobs — Unified
          </div>
          <h1 className="text-3xl sm:text-4xl md:text-6xl font-bold mb-4">
            FindMyJob <span className="text-brand-gold">Ethiopia</span>
          </h1>
          <p className="text-base sm:text-lg md:text-xl text-blue-100 mb-8">
            Every opportunity. One platform. Personalized for you.
          </p>
          <form onSubmit={handleSearch} className="flex flex-col sm:flex-row gap-2 max-w-2xl mx-auto">
            <input
              type="text"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Job title, NGO, UN agency, or keyword..."
              className="flex-1 px-4 sm:px-5 py-3.5 rounded-xl text-gray-900 text-sm focus:outline-none shadow-lg"
            />
            <button
              type="submit"
              className="bg-brand-gold hover:bg-brand-gold-dark text-gray-900 font-semibold px-6 py-3.5 rounded-xl shadow-lg transition-colors whitespace-nowrap"
            >
              Search Jobs
            </button>
          </form>
          <div className="mt-5 flex flex-wrap justify-center gap-3 text-xs sm:text-sm">
            <Link to="/jobs?fresh_graduate=true" className="text-blue-200 hover:text-white underline underline-offset-2">
              Fresh Graduate Jobs
            </Link>
            <span className="text-blue-400">·</span>
            <Link to="/jobs?sector=NGO" className="text-blue-200 hover:text-white underline underline-offset-2">
              NGO Vacancies
            </Link>
            <span className="text-blue-400">·</span>
            <Link to="/jobs?sector=UN" className="text-blue-200 hover:text-white underline underline-offset-2">
              UN Opportunities
            </Link>
          </div>
        </div>
      </section>

      {/* STATS BAR */}
      <section className="bg-white border-b border-gray-100 py-4 px-4">
        <div className="max-w-4xl mx-auto flex flex-wrap justify-center gap-4 sm:gap-6 text-xs sm:text-sm text-gray-600">
          <span>✅ <strong>{latestJobs?.total ?? 0}+</strong> Active Vacancies</span>
          <span>🏢 <strong>{categories.length}</strong> Departments</span>
          <span>🔄 Updated every 6 hours</span>
          <span>🇪🇹 Ethiopia Only</span>
        </div>
      </section>

      {/* BROWSE BY DEPARTMENT */}
      <section className="max-w-6xl mx-auto px-4 py-10">
        <div className="flex items-center justify-between mb-6">
          <div>
            <h2 className="text-xl sm:text-2xl font-bold text-gray-900">Browse by Department</h2>
            <p className="text-gray-500 text-xs sm:text-sm mt-1">
              Automatically categorized vacancies matched to your degree
            </p>
          </div>
          <Link to="/jobs" className="text-brand-blue hover:underline text-sm font-medium whitespace-nowrap">
            All jobs →
          </Link>
        </div>

        <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
          {categories.map((cat) => (
            <Link
              key={cat.id}
              to={`/jobs?category=${cat.id}`}
              className="flex flex-col items-center gap-2 p-4 bg-white rounded-xl border border-gray-100 hover:border-blue-200 hover:shadow-md transition-all text-center group"
            >
              <span className="text-3xl">{cat.icon ?? '💼'}</span>
              <span className="text-xs font-medium text-gray-700 group-hover:text-brand-blue leading-tight">
                {cat.name}
              </span>
              {typeof cat.jobs_count === 'number' && (
                <span className="text-[11px] text-gray-400">{cat.jobs_count} open</span>
              )}
            </Link>
          ))}
        </div>
      </section>

      {/* LATEST VACANCIES */}
      <section className="max-w-6xl mx-auto px-4 pb-12">
        <div className="flex items-center justify-between mb-6">
          <h2 className="text-xl sm:text-2xl font-bold text-gray-900">Latest Vacancies</h2>
          <Link to="/jobs" className="text-brand-blue hover:underline text-sm font-medium">
            View all →
          </Link>
        </div>

        <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
          {latestJobs?.data.map((job) => (
            <Link
              key={job.id}
              to={`/jobs/${job.id}`}
              className="bg-white rounded-xl border border-gray-100 p-5 hover:shadow-md transition-shadow block"
            >
              <div className="flex items-start justify-between gap-2 mb-3">
                <h3 className="font-semibold text-gray-900 text-sm leading-tight line-clamp-2 flex-1">
                  {job.title}
                </h3>
                {job.sector && (
                  <span className="text-xs bg-blue-50 text-blue-700 px-2 py-0.5 rounded-full whitespace-nowrap">
                    {job.sector}
                  </span>
                )}
              </div>
              <p className="text-gray-500 text-sm mb-3 truncate">{job.organization_name}</p>
              <div className="flex flex-wrap gap-2 text-xs text-gray-400">
                {job.location && <span>📍 {job.location}</span>}
                {job.deadline && (
                  <span className={isExpiringSoon(job.deadline) ? 'text-red-500 font-medium' : ''}>
                    ⏰{' '}
                    {new Date(job.deadline).toLocaleDateString('en-ET', {
                      month: 'short',
                      day: 'numeric',
                      year: 'numeric',
                    })}
                  </span>
                )}
              </div>
            </Link>
          ))}
        </div>

        {(!latestJobs || latestJobs.data.length === 0) && (
          <div className="text-center py-16 text-gray-400 bg-white rounded-xl border border-gray-100">
            <p className="text-5xl mb-3">📭</p>
            <p className="font-medium text-gray-600">No vacancies yet</p>
            <p className="text-sm mt-1">
              Run <code className="bg-gray-100 px-1.5 py-0.5 rounded">php artisan scrape:reliefweb</code> to load jobs
            </p>
          </div>
        )}
      </section>

      {/* GUEST EMAIL SUBSCRIPTION BANNER */}
      <section className="max-w-6xl mx-auto px-4 pb-12">
        <div className="bg-brand-blue-light border border-blue-100 rounded-2xl p-6 sm:p-8 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-5">
          <div>
            <h3 className="text-lg sm:text-xl font-bold text-gray-900">Get Free Job Alerts by Email</h3>
            <p className="text-xs sm:text-sm text-gray-600 mt-1">
              Pick your department and receive instant notifications for new vacancies.
            </p>
          </div>
          <form onSubmit={handleSubscribe} className="w-full lg:w-auto flex flex-col sm:flex-row gap-2.5">
            <input
              type="email"
              required
              value={alertEmail}
              onChange={(e) => setAlertEmail(e.target.value)}
              placeholder="Enter your email"
              className="border border-gray-200 bg-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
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
          <p className="mt-2 text-sm text-green-700 font-medium text-right">{subscribedMsg}</p>
        )}
      </section>

      {/* CTA SECTION */}
      <section className="bg-brand-blue text-white py-12 px-4 text-center">
        <h2 className="text-2xl font-bold mb-2">Never miss a vacancy</h2>
        <p className="text-blue-100 mb-6 text-sm sm:text-base">
          Get instant Email &amp; Telegram alerts when jobs matching your profile are posted
        </p>
        <Link
          to="/register"
          className="inline-block bg-brand-gold text-gray-900 font-semibold px-8 py-3 rounded-xl hover:bg-brand-gold-dark transition-colors"
        >
          Create Free Account
        </Link>
      </section>
    </div>
  );
};
