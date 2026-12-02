import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { fetchCategories } from '../api/jobs';
import type { Category } from '../types/category';

const POPULAR_DEPARTMENTS = [
  { name: 'Computer Science & IT', slug: 'computer-science', icon: '💻' },
  { name: 'Accounting & Finance', slug: 'accounting-finance', icon: '💰' },
  { name: 'Public Health', slug: 'public-health', icon: '🏥' },
  { name: 'Civil Engineering', slug: 'civil-engineering', icon: '🏗️' },
  { name: 'Business Admin', slug: 'business-administration', icon: '📊' },
  { name: 'Economics', slug: 'economics', icon: '📈' },
  { name: 'Electrical Eng.', slug: 'electrical-engineering', icon: '⚡' },
  { name: 'Agriculture', slug: 'agriculture', icon: '🌾' },
  { name: 'Education', slug: 'education', icon: '📚' },
  { name: 'Law & Legal', slug: 'law', icon: '⚖️' },
  { name: 'Social Science', slug: 'social-science', icon: '🤝' },
  { name: 'Nursing', slug: 'nursing', icon: '🩺' },
];

export const HomePage: React.FC = () => {
  const navigate = useNavigate();
  const [search, setSearch] = useState('');
  const [showDropdown, setShowDropdown] = useState(false);

  const { data: categories = [] } = useQuery({
    queryKey: ['categories'],
    queryFn: fetchCategories,
  });

  const filtered = categories.filter((c: Category) =>
    c.name.toLowerCase().includes(search.toLowerCase())
  );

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
    <div className="min-h-screen bg-gradient-to-b from-blue-50 to-white overflow-x-hidden">
      {/* HERO SECTION */}
      <section className="text-center px-4 pt-12 md:pt-16 pb-10">
        <div className="max-w-2xl mx-auto">
          <div className="mb-2">
            <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-14 h-14 mx-auto" />
          </div>
          <h1 className="text-3xl sm:text-4xl md:text-5xl font-extrabold text-gray-900 mb-3">
            Find<span className="text-brand-blue">My</span>Job Ethiopia
          </h1>
          <p className="text-gray-500 text-base sm:text-lg mb-8 md:mb-10">
            Select your department — see every vacancy waiting for you.
          </p>

          {/* DEPARTMENT SEARCH INPUT */}
          <div className="relative max-w-xl mx-auto mb-8 z-50">
            <label className="block text-left text-sm font-semibold text-gray-700 mb-2">
              What is your department or field of study?
            </label>
            <div className="relative">
              <span className="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-lg">
                🔍
              </span>
              <input
                type="text"
                value={search}
                onChange={(e) => {
                  setSearch(e.target.value);
                  setShowDropdown(true);
                }}
                onFocus={() => setShowDropdown(true)}
                placeholder="e.g. Computer Science, Accounting, Health..."
                className="w-full min-h-[48px] pl-11 pr-10 py-3.5 text-base border-2 border-blue-200 rounded-2xl shadow-md focus:outline-none focus:border-brand-blue bg-white"
              />
              {search && (
                <button
                  type="button"
                  aria-label="Clear search"
                  onClick={() => {
                    setSearch('');
                    setShowDropdown(false);
                  }}
                  className="absolute right-3 top-1/2 -translate-y-1/2 min-w-[36px] min-h-[36px] flex items-center justify-center text-gray-400 hover:text-gray-600 text-xl"
                >
                  ×
                </button>
              )}
            </div>

            {/* Dropdown results */}
            {showDropdown && search && filtered.length > 0 && (
              <div className="absolute top-full left-0 right-0 mt-1 bg-white border border-gray-200 rounded-xl shadow-xl z-50 overflow-hidden max-h-80 overflow-y-auto">
                {filtered.map((cat: Category) => (
                  <button
                    type="button"
                    key={cat.id}
                    onClick={() => {
                      handleSelect(cat.id, cat.name);
                      setShowDropdown(false);
                      setSearch('');
                    }}
                    className="w-full min-h-[48px] flex items-center gap-3 px-4 py-3 hover:bg-blue-50 text-left border-b border-gray-50 last:border-0"
                  >
                    <span className="text-xl">{cat.icon ?? '💼'}</span>
                    <div>
                      <p className="font-medium text-gray-900 text-sm">{cat.name}</p>
                      <p className="text-xs text-gray-400">View all vacancies</p>
                    </div>
                    <span className="ml-auto text-brand-blue text-sm">→</span>
                  </button>
                ))}
              </div>
            )}

            {showDropdown && search && filtered.length === 0 && (
              <div className="absolute top-full left-0 right-0 mt-1 bg-white border border-gray-200 rounded-xl shadow-xl z-50 p-4 text-center text-sm text-gray-500">
                No department found.{' '}
                <button
                  type="button"
                  onClick={() => navigate('/jobs')}
                  className="text-brand-blue underline font-medium"
                >
                  Browse all jobs
                </button>
              </div>
            )}
          </div>

          {/* OR divider */}
          <div className="flex items-center gap-3 max-w-xl mx-auto mb-6">
            <div className="flex-1 h-px bg-gray-200" />
            <span className="text-sm text-gray-400">or select your department below</span>
            <div className="flex-1 h-px bg-gray-200" />
          </div>

          {/* POPULAR DEPARTMENT BUTTONS */}
          <div className="flex flex-wrap justify-center gap-2.5 max-w-2xl mx-auto">
            {POPULAR_DEPARTMENTS.map((dep) => (
              <button
                type="button"
                key={dep.slug}
                onClick={() => handlePopularClick(dep)}
                className="min-h-[44px] flex items-center gap-2 bg-white border-2 border-gray-100 hover:border-blue-400 hover:bg-blue-50 rounded-xl px-4 py-2.5 text-sm font-medium text-gray-700 hover:text-brand-blue transition-all shadow-sm"
              >
                <span>{dep.icon}</span>
                <span>{dep.name}</span>
              </button>
            ))}
          </div>
        </div>
      </section>

      {/* HOW IT WORKS */}
      <section className="max-w-3xl mx-auto px-4 py-10 text-center">
        <h2 className="text-xl font-bold text-gray-800 mb-6">How it works</h2>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          {[
            {
              step: '1',
              icon: '🎓',
              title: 'Select Department',
              desc: 'Choose your field of study or profession',
            },
            {
              step: '2',
              icon: '📋',
              title: 'See All Vacancies',
              desc: 'All matching jobs listed by organization',
            },
            {
              step: '3',
              icon: '🚀',
              title: 'Apply Directly',
              desc: 'Click any vacancy to go to the original source',
            },
          ].map((item) => (
            <div
              key={item.step}
              className="bg-white rounded-2xl border border-gray-100 shadow-sm p-6"
            >
              <div className="text-3xl mb-3">{item.icon}</div>
              <div className="text-xs font-bold text-brand-blue mb-1">STEP {item.step}</div>
              <h3 className="font-semibold text-gray-900 mb-1">{item.title}</h3>
              <p className="text-sm text-gray-500">{item.desc}</p>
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
