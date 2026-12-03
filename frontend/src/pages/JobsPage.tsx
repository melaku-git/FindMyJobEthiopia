import React, { useMemo, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { fetchCategories, fetchJobs } from '../api/jobs';
import { useSources } from '../hooks/useJobs';
import type { Category } from '../types/category';

export const JobsPage: React.FC = () => {
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();

  const rawCategoryId = searchParams.get('category');
  const slugParam = searchParams.get('slug');
  const departmentName = searchParams.get('departmentName') ?? 'All Departments';
  const sector = searchParams.get('sector');
  const sourceParam = searchParams.get('source');
  const freshGrad = searchParams.get('fresh_graduate') === 'true';

  const [search, setSearch] = useState(searchParams.get('search') ?? '');

  const { data: categories = [] } = useQuery({
    queryKey: ['categories'],
    queryFn: fetchCategories,
  });

  const { data: sources = [] } = useSources();

  const sourceNameBySlug = useMemo(() => {
    const map: Record<string, string> = {};
    for (const s of sources) {
      map[s.slug] = s.name;
    }
    return map;
  }, [sources]);

  // Resolve category ID even if navigated with slug/departmentName before categories loaded
  const resolvedCategoryId = useMemo(() => {
    if (rawCategoryId) return Number(rawCategoryId);
    if (slugParam) {
      const bySlug = categories.find((c: Category) => c.slug === slugParam);
      if (bySlug) return bySlug.id;
    }
    if (departmentName !== 'All Departments') {
      const byName = categories.find(
        (c: Category) =>
          c.name.toLowerCase() === departmentName.toLowerCase() ||
          c.name.toLowerCase().includes(departmentName.split(' ')[0].toLowerCase())
      );
      if (byName) return byName.id;
    }
    return undefined;
  }, [rawCategoryId, slugParam, departmentName, categories]);

  const { data: jobsData, isLoading, isError } = useQuery({
    queryKey: ['jobs', resolvedCategoryId, sector, sourceParam, freshGrad],
    queryFn: () =>
      fetchJobs({
        category: resolvedCategoryId,
        sector: sector ?? undefined,
        source: sourceParam ?? undefined,
        fresh_graduate: freshGrad || undefined,
        per_page: 200,
        sort_by: 'deadline',
        sort_dir: 'asc',
      }),
  });

  const allJobs = jobsData?.data ?? [];
  const filteredJobs = search
    ? allJobs.filter(
        (j) =>
          j.title.toLowerCase().includes(search.toLowerCase()) ||
          j.organization_name.toLowerCase().includes(search.toLowerCase())
      )
    : allJobs;

  const grouped = useMemo(() => {
    const map: Record<string, { orgName: string; jobs: typeof filteredJobs }> = {};
    for (const job of filteredJobs) {
      const org = job.organization_name;
      if (!map[org]) map[org] = { orgName: org, jobs: [] };
      map[org].jobs.push(job);
    }
    return Object.values(map).sort((a, b) => b.jobs.length - a.jobs.length);
  }, [filteredJobs]);

  const navigateWithFilters = (overrides: {
    sector?: string | null;
    fresh?: boolean;
    source?: string | null;
  }) => {
    const params = new URLSearchParams();
    if (resolvedCategoryId) params.set('category', String(resolvedCategoryId));
    if (departmentName) params.set('departmentName', departmentName);

    const nextSector = overrides.sector !== undefined ? overrides.sector : sector;
    const nextFresh = overrides.fresh !== undefined ? overrides.fresh : freshGrad;
    const nextSource = overrides.source !== undefined ? overrides.source : sourceParam;

    if (nextSector) params.set('sector', nextSector);
    if (nextFresh) params.set('fresh_graduate', 'true');
    if (nextSource) params.set('source', nextSource);

    navigate(`/jobs?${params.toString()}`);
  };

  const isExpiringSoon = (deadline: string | null) => {
    if (!deadline) return false;
    const d = new Date(deadline);
    return d > new Date() && d <= new Date(Date.now() + 3 * 24 * 60 * 60 * 1000);
  };

  const isExpired = (deadline: string | null) => {
    if (!deadline) return false;
    return new Date(deadline) < new Date();
  };

  const formatDeadline = (deadline: string) => {
    return new Date(deadline).toLocaleDateString('en-ET', {
      day: 'numeric',
      month: 'short',
    });
  };

  return (
    <div className="min-h-screen bg-gray-50 overflow-x-hidden">
      {/* STICKY HEADER */}
      <div className="bg-white border-b border-gray-100 shadow-sm sticky top-16 z-30">
        <div className="max-w-4xl mx-auto px-4 py-3">
          {/* Department title + change button */}
          <div className="flex items-center justify-between gap-3 mb-3">
            <div className="flex items-center gap-2 min-w-0">
              <button
                type="button"
                aria-label="Back to home"
                onClick={() => navigate('/')}
                className="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg text-gray-500 hover:text-brand-blue hover:bg-gray-50 flex-shrink-0"
              >
                ←
              </button>
              <div className="min-w-0">
                <h1 className="font-bold text-gray-900 text-base md:text-lg truncate">
                  {departmentName}
                </h1>
                <p className="text-xs text-gray-400">
                  {isLoading
                    ? 'Loading...'
                    : `${filteredJobs.length} vacancies · ${grouped.length} organizations`}
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => navigate('/')}
              className="flex-shrink-0 min-h-[44px] text-xs font-medium text-brand-blue border border-blue-200 rounded-lg px-3 py-2 hover:bg-blue-50"
            >
              Change Dept.
            </button>
          </div>

          {/* Search within results (16px font on mobile prevents iOS zoom) */}
          <input
            type="text"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Search within results..."
            className="w-full min-h-[44px] border border-gray-200 rounded-xl px-4 py-2 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue bg-gray-50"
          />

          {/* Quick sector filters */}
          <div className="flex gap-2 mt-2.5 overflow-x-auto pb-1 scrollbar-hide">
            {[
              { label: '🕐 All Sectors', sector: null, fresh: false },
              { label: '🤝 NGO', sector: 'NGO', fresh: false },
              { label: '🌐 UN', sector: 'UN', fresh: false },
              { label: '🏢 Private', sector: 'Private', fresh: false },
              { label: '🌍 International', sector: 'International', fresh: false },
              { label: '🏛️ Government', sector: 'Government', fresh: false },
              { label: '🎓 Fresh Grad', sector: null, fresh: true },
            ].map((f) => {
              const isActive =
                (f.sector ? sector === f.sector : !sector) &&
                (f.fresh ? freshGrad : !freshGrad);
              return (
                <button
                  type="button"
                  key={f.label}
                  onClick={() => navigateWithFilters({ sector: f.sector, fresh: f.fresh })}
                  className={`whitespace-nowrap min-h-[38px] text-xs px-3.5 py-2 rounded-full font-medium flex-shrink-0 transition-colors ${
                    isActive
                      ? 'bg-brand-blue text-white'
                      : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                  }`}
                >
                  {f.label}
                </button>
              );
            })}
          </div>

          {/* Dynamic source filters from /api/sources */}
          {sources.length > 0 && (
            <div className="flex items-center gap-2 mt-2 overflow-x-auto pb-1 scrollbar-hide">
              <span className="text-[11px] font-semibold uppercase tracking-wide text-gray-400 flex-shrink-0">
                Sources:
              </span>
              <button
                type="button"
                onClick={() => navigateWithFilters({ source: null })}
                className={`whitespace-nowrap min-h-[32px] text-xs px-3 py-1 rounded-full font-medium flex-shrink-0 transition-colors ${
                  !sourceParam
                    ? 'bg-gray-900 text-white'
                    : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                }`}
              >
                All Sources
              </button>
              {sources.map((src) => {
                const isActive = sourceParam === src.slug;
                return (
                  <button
                    type="button"
                    key={src.id}
                    onClick={() => navigateWithFilters({ source: isActive ? null : src.slug })}
                    className={`whitespace-nowrap min-h-[32px] text-xs px-3 py-1 rounded-full font-medium flex-shrink-0 transition-colors ${
                      isActive
                        ? 'bg-gray-900 text-white'
                        : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                    }`}
                  >
                    {src.name}
                    {typeof src.jobs_count === 'number' && src.jobs_count > 0
                      ? ` (${src.jobs_count})`
                      : ''}
                  </button>
                );
              })}
            </div>
          )}
        </div>
      </div>

      {/* RESULTS GROUPED BY ORGANIZATION */}
      <div className="max-w-4xl mx-auto px-4 py-5">
        {isLoading ? (
          <div className="space-y-4">
            {[...Array(4)].map((_, i) => (
              <div
                key={i}
                className="bg-white rounded-2xl border border-gray-100 p-5 animate-pulse"
              >
                <div className="h-5 bg-gray-100 rounded w-1/3 mb-3" />
                <div className="space-y-2">
                  {[...Array(3)].map((_, j) => (
                    <div key={j} className="h-4 bg-gray-50 rounded" />
                  ))}
                </div>
              </div>
            ))}
          </div>
        ) : isError ? (
          <div className="text-center py-20 px-4">
            <p className="text-5xl mb-4">⚠️</p>
            <h3 className="text-xl font-semibold text-gray-800 mb-2">Unable to load vacancies</h3>
            <p className="text-gray-500 mb-6 text-sm">
              Could not fetch jobs from the backend API. Make sure the backend server and database are running.
            </p>
          </div>
        ) : grouped.length === 0 ? (
          <div className="text-center py-20 px-4">
            <p className="text-6xl mb-4">🔍</p>
            <h3 className="text-xl font-semibold text-gray-800 mb-2">No vacancies found</h3>
            <p className="text-gray-500 mb-6 text-sm">
              No jobs currently listed for <strong>{departmentName}</strong>
              {sourceParam ? ` on ${sourceNameBySlug[sourceParam] ?? sourceParam}` : ''}.
              <br />
              Check back soon — we update every 6 hours.
            </p>
            <div className="flex flex-wrap justify-center gap-3">
              {(sourceParam || sector || freshGrad) && (
                <button
                  type="button"
                  onClick={() => navigateWithFilters({ sector: null, fresh: false, source: null })}
                  className="min-h-[44px] border border-gray-200 bg-white text-gray-700 px-5 py-3 rounded-xl font-medium hover:bg-gray-50"
                >
                  Clear Filters
                </button>
              )}
              <button
                type="button"
                onClick={() => navigate('/')}
                className="min-h-[44px] bg-brand-blue text-white px-6 py-3 rounded-xl font-medium hover:bg-brand-blue-dark"
              >
                Try Another Department
              </button>
            </div>
          </div>
        ) : (
          <div className="space-y-4">
            {grouped.map((group) => (
              <div
                key={group.orgName}
                className="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden"
              >
                {/* Organization header */}
                <div className="flex items-center justify-between px-4 sm:px-5 py-4 border-b border-gray-50 bg-gray-50/50">
                  <div className="flex items-center gap-3 min-w-0">
                    <div className="w-9 h-9 rounded-xl bg-blue-100 flex items-center justify-center text-lg flex-shrink-0">
                      🏢
                    </div>
                    <div className="min-w-0">
                      <h2 className="font-bold text-gray-900 text-sm md:text-base truncate">
                        {group.orgName}
                      </h2>
                      <p className="text-xs text-gray-400">
                        {group.jobs.length} {group.jobs.length === 1 ? 'vacancy' : 'vacancies'}
                      </p>
                    </div>
                  </div>
                </div>

                {/* Vacancy rows under this org */}
                <div className="divide-y divide-gray-50">
                  {group.jobs.map((job) => {
                    const expired = isExpired(job.deadline);
                    const closing = isExpiringSoon(job.deadline);
                    const sourceLabel = job.job_source?.name ?? sourceNameBySlug[job.source] ?? job.source;

                    return (
                      <a
                        key={job.id}
                        href={job.source_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className={`min-h-[52px] flex items-center justify-between gap-3 px-4 sm:px-5 py-3.5 hover:bg-blue-50 transition-colors group ${
                          expired ? 'opacity-50' : ''
                        }`}
                      >
                        <div className="flex-1 min-w-0">
                          <p
                            className={`text-sm font-medium leading-tight group-hover:text-brand-blue ${
                              expired ? 'line-through text-gray-400' : 'text-gray-900'
                            }`}
                          >
                            {job.title}
                          </p>
                          <div className="flex flex-wrap gap-x-3 gap-y-0.5 mt-1">
                            {job.location && (
                              <span className="text-xs text-gray-400">📍 {job.location}</span>
                            )}
                            {job.sector && (
                              <span className="text-xs text-gray-400">{job.sector}</span>
                            )}
                            {sourceLabel && (
                              <span className="text-xs text-blue-600 font-medium">
                                🔗 {sourceLabel}
                              </span>
                            )}
                            {job.experience_required && (
                              <span className="text-xs text-gray-400">
                                🎓 {job.experience_required}
                              </span>
                            )}
                          </div>
                        </div>

                        {/* Deadline */}
                        <div className="flex-shrink-0 text-right">
                          {job.deadline ? (
                            <span
                              className={`text-xs font-medium px-2 py-1 rounded-lg whitespace-nowrap ${
                                expired
                                  ? 'bg-gray-100 text-gray-400'
                                  : closing
                                    ? 'bg-red-100 text-red-600'
                                    : 'bg-green-50 text-green-700'
                              }`}
                            >
                              {expired
                                ? 'Expired'
                                : closing
                                  ? '⚠️ ' + formatDeadline(job.deadline)
                                  : '⏰ ' + formatDeadline(job.deadline)}
                            </span>
                          ) : (
                            <span className="text-xs text-gray-300">Open</span>
                          )}
                        </div>

                        <span className="text-gray-300 group-hover:text-brand-blue flex-shrink-0">
                          →
                        </span>
                      </a>
                    );
                  })}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};
