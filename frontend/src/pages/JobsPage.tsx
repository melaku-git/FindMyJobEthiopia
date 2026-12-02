import React, { useEffect, useMemo, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { JobCard } from '../components/jobs/JobCard';
import { JobFilters as FiltersPanel } from '../components/jobs/JobFilters';
import { fetchCategories, fetchJobs, fetchSavedJobs, removeSavedJob, saveJob } from '../api/jobs';
import type { JobFilters } from '../types/job';
import { useAuthStore } from '../store/authStore';

export const JobsPage: React.FC = () => {
  const [searchParams] = useSearchParams();
  const isAuthenticated = useAuthStore((s) => s.isAuthenticated);
  const queryClient = useQueryClient();

  const [filters, setFilters] = useState<JobFilters>({
    category: searchParams.get('category') ? Number(searchParams.get('category')) : undefined,
    sector: searchParams.get('sector') ?? undefined,
    fresh_graduate: searchParams.get('fresh_graduate') === 'true' ? true : undefined,
    search: searchParams.get('search') ?? undefined,
  });
  const [showMobileFilters, setShowMobileFilters] = useState(false);

  useEffect(() => {
    setFilters({
      category: searchParams.get('category') ? Number(searchParams.get('category')) : undefined,
      sector: searchParams.get('sector') ?? undefined,
      fresh_graduate: searchParams.get('fresh_graduate') === 'true' ? true : undefined,
      search: searchParams.get('search') ?? undefined,
    });
  }, [searchParams]);

  const { data: jobsData, isLoading } = useQuery({
    queryKey: ['jobs', filters],
    queryFn: () => fetchJobs(filters),
  });

  const { data: categories = [] } = useQuery({
    queryKey: ['categories'],
    queryFn: fetchCategories,
  });

  const { data: savedJobs = [] } = useQuery({
    queryKey: ['saved-jobs'],
    queryFn: fetchSavedJobs,
    enabled: isAuthenticated,
  });

  const savedJobIds = useMemo(
    () => new Set(savedJobs.map((s) => s.job_id)),
    [savedJobs]
  );

  const toggleSaveMutation = useMutation({
    mutationFn: async (jobId: number) => {
      if (savedJobIds.has(jobId)) {
        await removeSavedJob(jobId);
      } else {
        await saveJob(jobId);
      }
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['saved-jobs'] });
    },
  });

  const activeFilterCount = Object.entries(filters).filter(
    ([key, value]) => !['page', 'per_page', 'sort_by', 'sort_dir'].includes(key) && value !== undefined && value !== ''
  ).length;

  return (
    <div className="min-h-screen bg-gray-50">
      {/* Top search bar */}
      <div className="bg-white border-b border-gray-100 px-4 py-3">
        <div className="max-w-6xl mx-auto flex gap-2">
          <input
            type="text"
            placeholder="Search jobs, organizations..."
            value={filters.search ?? ''}
            onChange={(e) =>
              setFilters({ ...filters, search: e.target.value || undefined, page: 1 })
            }
            className="flex-1 border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
          />
          <button
            type="button"
            onClick={() => setShowMobileFilters(!showMobileFilters)}
            className="md:hidden relative flex items-center gap-2 border border-gray-200 rounded-xl px-3 py-2.5 text-sm font-medium text-gray-700 bg-white hover:bg-gray-50"
          >
            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={2}
                d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"
              />
            </svg>
            Filters
            {activeFilterCount > 0 && (
              <span className="absolute -top-1.5 -right-1.5 bg-brand-blue text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                {activeFilterCount}
              </span>
            )}
          </button>
        </div>
      </div>

      {/* Mobile filters overlay */}
      {showMobileFilters && (
        <div
          className="md:hidden fixed inset-0 z-50 bg-black/50"
          onClick={() => setShowMobileFilters(false)}
        >
          <div
            className="absolute right-0 top-0 h-full w-80 max-w-full bg-white shadow-xl p-4 overflow-y-auto"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="flex items-center justify-between mb-4">
              <h3 className="font-semibold text-gray-900">Filter Jobs</h3>
              <button
                type="button"
                aria-label="Close filters"
                onClick={() => setShowMobileFilters(false)}
                className="text-gray-400 hover:text-gray-600"
              >
                <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </div>
            <FiltersPanel
              filters={filters}
              categories={categories}
              onChange={(f) => {
                setFilters(f);
                setShowMobileFilters(false);
              }}
            />
          </div>
        </div>
      )}

      <div className="max-w-6xl mx-auto px-4 py-6">
        <div className="flex gap-6">
          {/* Desktop sidebar filters */}
          <div className="w-64 shrink-0 hidden md:block">
            <FiltersPanel filters={filters} categories={categories} onChange={setFilters} />
          </div>

          {/* Job list */}
          <div className="flex-1 min-w-0">
            <div className="flex items-center justify-between mb-4 gap-3">
              <p className="text-sm text-gray-500">
                {isLoading ? 'Loading...' : `${jobsData?.total ?? 0} vacancies found`}
              </p>
              <select
                value={filters.sort_by ?? 'posted_at'}
                onChange={(e) => setFilters({ ...filters, sort_by: e.target.value, page: 1 })}
                className="border border-gray-200 rounded-lg px-3 py-1.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-blue"
              >
                <option value="posted_at">Newest First</option>
                <option value="deadline">Deadline Soon</option>
                <option value="view_count">Most Viewed</option>
              </select>
            </div>

            {isLoading ? (
              <div className="space-y-3">
                {[...Array(6)].map((_, i) => (
                  <div key={i} className="bg-white rounded-xl h-32 animate-pulse border border-gray-100" />
                ))}
              </div>
            ) : jobsData?.data.length === 0 ? (
              <div className="bg-white rounded-xl border border-gray-100 text-center py-16 text-gray-400">
                <p className="text-5xl mb-3">🔍</p>
                <p className="font-medium text-gray-700">No vacancies found</p>
                <p className="text-sm mt-1">Try adjusting your filters</p>
                <button
                  type="button"
                  onClick={() => setFilters({})}
                  className="mt-3 text-sm text-brand-blue underline"
                >
                  Clear all filters
                </button>
              </div>
            ) : (
              <div className="space-y-3">
                {jobsData?.data.map((job) => (
                  <JobCard
                    key={job.id}
                    job={job}
                    isSaved={savedJobIds.has(job.id)}
                    onToggleSave={isAuthenticated ? (id) => toggleSaveMutation.mutate(id) : undefined}
                  />
                ))}
              </div>
            )}

            {/* Pagination */}
            {jobsData && jobsData.last_page > 1 && (
              <div className="mt-8 flex flex-wrap justify-center gap-2">
                <button
                  type="button"
                  onClick={() => setFilters({ ...filters, page: (filters.page ?? 1) - 1 })}
                  disabled={(filters.page ?? 1) <= 1}
                  className="px-4 py-2 rounded-lg border border-gray-200 text-sm disabled:opacity-40 hover:bg-gray-50 bg-white"
                >
                  ← Prev
                </button>
                {[...Array(Math.min(jobsData.last_page, 7))].map((_, i) => (
                  <button
                    type="button"
                    key={i}
                    onClick={() => setFilters({ ...filters, page: i + 1 })}
                    className={`w-9 h-9 rounded-lg text-sm font-medium ${
                      (filters.page ?? 1) === i + 1
                        ? 'bg-brand-blue text-white'
                        : 'border border-gray-200 text-gray-600 hover:bg-gray-50 bg-white'
                    }`}
                  >
                    {i + 1}
                  </button>
                ))}
                <button
                  type="button"
                  onClick={() => setFilters({ ...filters, page: (filters.page ?? 1) + 1 })}
                  disabled={(filters.page ?? 1) >= jobsData.last_page}
                  className="px-4 py-2 rounded-lg border border-gray-200 text-sm disabled:opacity-40 hover:bg-gray-50 bg-white"
                >
                  Next →
                </button>
              </div>
            )}
          </div>
        </div>
      </div>
    </div>
  );
};
