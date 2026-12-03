import React, { useMemo, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import {
  ArrowRight,
  ClipboardList,
  ExternalLink,
  GraduationCap,
  Search,
  X,
} from 'lucide-react';
import { fetchCategories } from '../api/jobs';
import { DepartmentIcon } from '../components/common/DepartmentIcon';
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

  // Typo tolerance for queries >= 4 chars (e.g. "mechanichal" -> "mechanical")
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
  const [search, setSearch] = useState('');
  const [showDropdown, setShowDropdown] = useState(false);

  const { data: categories = [] } = useQuery({
    queryKey: ['categories'],
    queryFn: fetchCategories,
  });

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
          <p className="text-slate-600 text-sm sm:text-base max-w-xl mx-auto mb-8">
            Select your department or field of study to explore active vacancies across Ethiopia.
          </p>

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
                      <p className="text-xs text-slate-400">View matching vacancies</p>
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
              title: 'Review Vacancies',
              desc: 'Browse verified openings grouped by organization',
            },
            {
              step: '03',
              Icon: ExternalLink,
              title: 'Apply Directly',
              desc: 'Open any listing to apply on the official page',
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

      {showDropdown && (
        <div className="fixed inset-0 z-40" onClick={() => setShowDropdown(false)} />
      )}
    </div>
  );
};
