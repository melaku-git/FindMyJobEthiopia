import React, { useMemo, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useMutation, useQuery } from '@tanstack/react-query';
import {
  ArrowRight,
  Bell,
  CheckCircle2,
  ChevronDown,
  ClipboardList,
  ExternalLink,
  GraduationCap,
  Search,
  X,
} from 'lucide-react';
import { fetchCategories } from '../api/jobs';
import { subscribeToAlerts } from '../api/subscriptions';
import { DepartmentIcon } from '../components/common/DepartmentIcon';
import { useAuthStore } from '../store/authStore';
import type { Category } from '../types/category';

const POPULAR_DEPARTMENTS = [
  { name: 'Computer Science & IT', slug: 'computer-science', icon: 'laptop' },
  { name: 'Mechanical Engineering', slug: 'mechanical-engineering', icon: 'cog' },
  { name: 'Civil Engineering', slug: 'civil-engineering', icon: 'hard-hat' },
  { name: 'Electrical Engineering', slug: 'electrical-engineering', icon: 'zap' },
  { name: 'Accounting & Finance', slug: 'accounting-finance', icon: 'calculator' },
  { name: 'Business Administration', slug: 'business-administration', icon: 'briefcase' },
  { name: 'Public Health', slug: 'public-health', icon: 'shield-plus' },
  { name: 'Economics', slug: 'economics', icon: 'trending-up' },
  { name: 'Marketing & Sales', slug: 'marketing-sales', icon: 'bar-chart-3' },
  { name: 'Agriculture & Agronomy', slug: 'agriculture', icon: 'sprout' },
  { name: 'Education & Training', slug: 'education', icon: 'book-open' },
  { name: 'Law & Legal', slug: 'law', icon: 'scale' },
  { name: 'Nursing & Midwifery', slug: 'nursing', icon: 'heart-pulse' },
  { name: 'Logistics & Supply Chain', slug: 'logistics-supply-chain', icon: 'truck' },
];

const QUALIFICATIONS = ['Certificate', 'Diploma', "Bachelor's Degree", "Master's Degree", 'PhD'];

function levenshtein(a: string, b: string): number {
  const m = a.length;
  const n = b.length;
  if (m === 0) return n;
  if (n === 0) return m;
  const dp: number[] = Array.from({ length: n + 1 }, (_, i) => i);
  for (let i = 1; i <= m; i++) {
    let prev = dp[0];
    dp[0] = i;
    for (let j = 1; j <= n; j++) {
      const temp = dp[j];
      dp[j] =
        a[i - 1] === b[j - 1]
          ? prev
          : 1 + Math.min(prev, dp[j], dp[j - 1]);
      prev = temp;
    }
  }
  return dp[n];
}

function scoreCategoryMatch(cat: Category, rawQuery: string): number {
  const q = rawQuery.trim().toLowerCase();
  if (!q) return 1;

  const name = cat.name.toLowerCase();
  const words = name.split(/[\s,&/-]+/).filter(Boolean);
  const keywords = (cat.keywords ?? []).map((k) => k.toLowerCase());

  if (name.startsWith(q)) return 100;
  if (words.some((w) => w.startsWith(q))) return 85;
  if (name.includes(q)) return 70;
  if (keywords.some((k) => k.startsWith(q))) return 60;
  if (keywords.some((k) => k.includes(q))) return 50;

  if (q.length >= 4) {
    const tokens = q.split(/\s+/).filter((t) => t.length >= 4);
    for (const token of tokens) {
      const maxDist = token.length >= 7 ? 2 : 1;
      for (const word of words) {
        if (Math.abs(word.length - token.length) <= maxDist && levenshtein(token, word) <= maxDist) {
          return 40;
        }
      }
      for (const kw of keywords) {
        const kwWords = kw.split(/\s+/);
        if (
          kwWords.some(
            (w) => w.length >= 4 && Math.abs(w.length - token.length) <= maxDist && levenshtein(token, w) <= maxDist
          )
        ) {
          return 30;
        }
      }
    }
  }

  return 0;
}

export const HomePage: React.FC = () => {
  const navigate = useNavigate();
  const isAuthenticated = useAuthStore((s) => s.isAuthenticated);
  const [search, setSearch] = useState('');
  const [showDropdown, setShowDropdown] = useState(false);
  const [showAllDepartments, setShowAllDepartments] = useState(false);

  const [alertEmail, setAlertEmail] = useState('');
  const [alertCategoryId, setAlertCategoryId] = useState<string>('');
  const [alertQualification, setAlertQualification] = useState('');

  const { data: categories = [] } = useQuery({
    queryKey: ['categories'],
    queryFn: fetchCategories,
  });

  const subscribeMutation = useMutation({
    mutationFn: subscribeToAlerts,
  });

  const totalLiveVacancies = useMemo(
    () => categories.reduce((sum, c) => sum + (c.jobs_count ?? 0), 0),
    [categories]
  );

  const filtered = useMemo(() => {
    const trimmed = search.trim();
    if (!trimmed) {
      return categories;
    }

    return categories
      .map((cat) => ({ cat, score: scoreCategoryMatch(cat, trimmed) }))
      .filter((entry) => entry.score > 0)
      .sort((a, b) => b.score - a.score || a.cat.name.localeCompare(b.cat.name))
      .map((entry) => entry.cat);
  }, [categories, search]);

  const handleSelect = (categoryId: number, categoryName: string) => {
    navigate(`/jobs?category=${categoryId}&departmentName=${encodeURIComponent(categoryName)}`);
  };

  const handlePopularClick = (cat: (typeof POPULAR_DEPARTMENTS)[number]) => {
    const found = categories.find(
      (c: Category) =>
        c.slug === cat.slug ||
        c.name.toLowerCase().includes(cat.name.split(' ')[0].toLowerCase())
    );
    if (found) {
      navigate(`/jobs?category=${found.id}&departmentName=${encodeURIComponent(found.name)}`);
    } else {
      navigate(`/jobs?departmentName=${encodeURIComponent(cat.name)}&slug=${encodeURIComponent(cat.slug)}`);
    }
  };

  const handleQuickSubscribe = (e: React.FormEvent) => {
    e.preventDefault();
    subscribeMutation.mutate({
      email: alertEmail,
      category_id: alertCategoryId ? Number(alertCategoryId) : null,
      qualification: alertQualification || null,
    });
  };

  return (
    <div className="min-h-screen bg-gradient-to-b from-slate-50 via-blue-50/40 to-white overflow-x-hidden">
      {/* HERO SECTION */}
      <section className="text-center px-4 pt-10 md:pt-14 pb-10">
        <div className="max-w-3xl mx-auto">
          <div className="mb-3">
            <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-12 h-12 mx-auto" />
          </div>
          <h1 className="text-3xl sm:text-4xl md:text-5xl font-bold tracking-tight text-slate-900 mb-3">
            Find<span className="text-brand-blue">My</span>Job Ethiopia
          </h1>
          <p className="text-slate-600 text-sm sm:text-base max-w-xl mx-auto mb-3">
            Select your department or field of study to explore active vacancies across Ethiopia.
          </p>
          {categories.length > 0 && (
            <p className="inline-flex items-center gap-2 text-xs font-medium text-brand-blue bg-brand-blue-light/80 border border-blue-200/70 px-3.5 py-1 rounded-full mb-7">
              <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
              <span>
                {totalLiveVacancies > 0 ? `${totalLiveVacancies} active vacancies` : 'Live Ethiopian vacancies'} across {categories.length} fields · Scanned 24/7
              </span>
            </p>
          )}

          {/* DEPARTMENT SEARCH INPUT */}
          <div className="relative max-w-xl mx-auto mb-8 z-50">
            <label className="block text-left text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">
              Department or Field of Study
            </label>
            <div className="relative">
              <Search className="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="text"
                value={search}
                onChange={(e) => {
                  setSearch(e.target.value);
                  setShowDropdown(true);
                }}
                onFocus={() => setShowDropdown(true)}
                placeholder="Type a letter or department (e.g. Mechanical, Computer, Accounting...)"
                className="w-full min-h-[48px] pl-11 pr-10 py-3 text-base sm:text-sm border border-slate-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-blue focus:border-brand-blue bg-white text-slate-900 placeholder:text-slate-400"
              />
              {search && (
                <button
                  type="button"
                  aria-label="Clear search"
                  onClick={() => {
                    setSearch('');
                    setShowDropdown(false);
                  }}
                  className="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 rounded-lg"
                >
                  <X className="w-4 h-4" />
                </button>
              )}
            </div>

            {/* Dropdown results */}
            {showDropdown && filtered.length > 0 && (
              <div className="absolute top-full left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg z-50 overflow-hidden max-h-80 overflow-y-auto divide-y divide-slate-100">
                {filtered.map((cat: Category) => (
                  <button
                    type="button"
                    key={cat.id}
                    onClick={() => {
                      handleSelect(cat.id, cat.name);
                      setShowDropdown(false);
                      setSearch('');
                    }}
                    className="w-full min-h-[44px] flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 text-left transition-colors"
                  >
                    <span className="w-8 h-8 rounded-lg bg-brand-blue-light text-brand-blue flex items-center justify-center shrink-0">
                      <DepartmentIcon icon={cat.icon} className="w-4 h-4" />
                    </span>
                    <div className="min-w-0 flex-1">
                      <p className="font-medium text-slate-900 text-sm truncate">{cat.name}</p>
                      <p className="text-xs text-slate-400">
                        {typeof cat.jobs_count === 'number'
                          ? `${cat.jobs_count} ${cat.jobs_count === 1 ? 'vacancy' : 'vacancies'}`
                          : 'View matching vacancies'}
                      </p>
                    </div>
                    <ArrowRight className="w-4 h-4 text-slate-400 shrink-0" />
                  </button>
                ))}
              </div>
            )}

            {showDropdown && search.trim() && filtered.length === 0 && (
              <div className="absolute top-full left-0 right-0 mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg z-50 p-4 text-center text-sm text-slate-500">
                No matching department found for &ldquo;{search}&rdquo;.{' '}
                <button
                  type="button"
                  onClick={() => navigate(`/jobs?search=${encodeURIComponent(search.trim())}`)}
                  className="text-brand-blue underline font-medium"
                >
                  Search all jobs instead
                </button>
              </div>
            )}
          </div>

          {/* OR divider */}
          <div className="flex items-center gap-3 max-w-xl mx-auto mb-5">
            <div className="flex-1 h-px bg-slate-200" />
            <span className="text-xs font-medium uppercase tracking-wider text-slate-400">
              Popular departments
            </span>
            <div className="flex-1 h-px bg-slate-200" />
          </div>

          {/* POPULAR DEPARTMENT BUTTONS */}
          <div className="flex flex-wrap justify-center gap-2 max-w-3xl mx-auto">
            {POPULAR_DEPARTMENTS.map((dep) => (
              <button
                type="button"
                key={dep.slug}
                onClick={() => handlePopularClick(dep)}
                className="min-h-[40px] flex items-center gap-2 bg-white border border-slate-200 hover:border-brand-blue hover:bg-brand-blue-light/40 rounded-lg px-3.5 py-2 text-xs sm:text-sm font-medium text-slate-700 hover:text-brand-blue transition-colors shadow-xs"
              >
                <DepartmentIcon icon={dep.icon} className="w-4 h-4 text-brand-blue" />
                <span>{dep.name}</span>
              </button>
            ))}
          </div>

          {categories.length > 0 && (
            <div className="mt-5">
              <button
                type="button"
                onClick={() => setShowAllDepartments((prev) => !prev)}
                className="inline-flex items-center gap-1.5 text-xs font-medium text-brand-blue hover:underline"
              >
                <span>
                  {showAllDepartments
                    ? 'Hide full department directory'
                    : `Browse all ${categories.length} departments`}
                </span>
                <ChevronDown
                  className={`w-3.5 h-3.5 transition-transform ${showAllDepartments ? 'rotate-180' : ''}`}
                />
              </button>

              {showAllDepartments && (
                <div className="mt-4 bg-white border border-slate-200 rounded-xl p-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 text-left">
                  {categories.map((cat) => (
                    <button
                      type="button"
                      key={cat.id}
                      onClick={() => handleSelect(cat.id, cat.name)}
                      className="flex items-center justify-between gap-2 px-3 py-2 rounded-lg hover:bg-slate-50 text-xs sm:text-sm text-slate-700 hover:text-brand-blue transition-colors"
                    >
                      <span className="flex items-center gap-2 min-w-0">
                        <DepartmentIcon icon={cat.icon} className="w-4 h-4 text-brand-blue shrink-0" />
                        <span className="truncate">{cat.name}</span>
                      </span>
                      {typeof cat.jobs_count === 'number' && cat.jobs_count > 0 && (
                        <span className="text-[11px] font-semibold bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded shrink-0">
                          {cat.jobs_count}
                        </span>
                      )}
                    </button>
                  ))}
                </div>
              )}
            </div>
          )}
        </div>
      </section>

      {/* HOW IT WORKS */}
      <section className="max-w-3xl mx-auto px-4 py-8 text-center">
        <h2 className="text-lg font-semibold text-slate-900 mb-5">How it works</h2>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          {[
            {
              step: '01',
              Icon: GraduationCap,
              title: 'Select Department',
              desc: 'Choose your field of study or profession',
            },
            {
              step: '02',
              Icon: ClipboardList,
              title: '24/7 Automated Scan',
              desc: 'We continuously collect and match new openings across Ethiopia',
            },
            {
              step: '03',
              Icon: ExternalLink,
              title: 'Apply or Get Notified',
              desc: 'Receive instant Email & Telegram alerts when matching roles open',
            },
          ].map((item) => (
            <div
              key={item.step}
              className="bg-white rounded-xl border border-slate-200/80 shadow-xs p-5 text-left"
            >
              <div className="flex items-center justify-between mb-3">
                <div className="w-9 h-9 rounded-lg bg-brand-blue-light text-brand-blue flex items-center justify-center">
                  <item.Icon className="w-4 h-4" />
                </div>
                <span className="text-xs font-semibold text-slate-400">{item.step}</span>
              </div>
              <h3 className="font-semibold text-slate-900 text-sm mb-1">{item.title}</h3>
              <p className="text-xs text-slate-500 leading-relaxed">{item.desc}</p>
            </div>
          ))}
        </div>
      </section>

      {/* QUICK JOB ALERTS SUBSCRIPTION */}
      <section className="max-w-3xl mx-auto px-4 pb-12">
        <div className="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-6">
          <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
              <h2 className="text-base font-semibold text-slate-900 flex items-center gap-2">
                <Bell className="w-4 h-4 text-brand-gold" /> Never Miss a Vacancy
              </h2>
              <p className="text-xs text-slate-500 mt-0.5">
                Get free automated email alerts for your department, or create a full profile for Email + Telegram alerts.
              </p>
            </div>
            <Link
              to={isAuthenticated ? '/profile' : '/register'}
              className="text-xs font-medium text-brand-blue hover:underline shrink-0"
            >
              {isAuthenticated ? 'Manage in My Profile →' : 'Create Email + Telegram Profile →'}
            </Link>
          </div>

          {subscribeMutation.isSuccess ? (
            <div className="bg-emerald-50 border border-emerald-200/80 text-emerald-800 rounded-xl px-4 py-3 text-xs sm:text-sm flex items-center gap-2">
              <CheckCircle2 className="w-4 h-4 shrink-0" />
              <span>Subscribed! We will email you automatically whenever matching vacancies are posted.</span>
            </div>
          ) : (
            <form onSubmit={handleQuickSubscribe} className="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
              <input
                type="email"
                required
                value={alertEmail}
                onChange={(e) => setAlertEmail(e.target.value)}
                placeholder="Your email address"
                className="sm:col-span-4 border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
              />
              <select
                value={alertCategoryId}
                onChange={(e) => setAlertCategoryId(e.target.value)}
                className="sm:col-span-4 border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
              >
                <option value="">All Departments</option>
                {categories.map((cat) => (
                  <option key={cat.id} value={cat.id}>
                    {cat.name}
                  </option>
                ))}
              </select>
              <select
                value={alertQualification}
                onChange={(e) => setAlertQualification(e.target.value)}
                className="sm:col-span-2 border border-slate-200 rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
              >
                <option value="">Any Degree</option>
                {QUALIFICATIONS.map((q) => (
                  <option key={q} value={q}>
                    {q}
                  </option>
                ))}
              </select>
              <button
                type="submit"
                disabled={subscribeMutation.isPending}
                className="sm:col-span-2 bg-brand-blue hover:bg-brand-blue-dark text-white font-medium text-sm px-4 py-2 rounded-lg transition-colors disabled:opacity-60"
              >
                {subscribeMutation.isPending ? 'Saving...' : 'Subscribe'}
              </button>
            </form>
          )}
        </div>
      </section>

      {showDropdown && (
        <div className="fixed inset-0 z-40" onClick={() => setShowDropdown(false)} />
      )}
    </div>
  );
};
