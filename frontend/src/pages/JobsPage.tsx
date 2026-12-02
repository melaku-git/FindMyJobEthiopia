import React, { useEffect, useMemo, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { SlidersHorizontal } from 'lucide-react';
import { JobFilters as Filters } from '../components/jobs/JobFilters';
import { JobList } from '../components/jobs/JobList';
import { Pagination } from '../components/common/Pagination';
import { fetchCategories, fetchJobs, fetchSavedJobs, removeSavedJob, saveJob } from '../api/jobs';
import type { JobFilters } from '../types/job';
import { useAuthStore } from '../store/authStore';

export const JobsPage: React.FC = () => {
  const [searchParams] = useSearchParams();
  const [showMobileFilters, setShowMobileFilters] = useState(false);
  const isAuthenticated = useAuthStore((s) => s.isAuthenticated);
  const queryClient = useQueryClient();

  const initialFilters: JobFilters = {
    category: searchParams.get('category') ? Number(searchParams.get('category')) : undefined,
    sector: searchParams.get('sector') ?? undefined,
    search: searchParams.get('search') ?? undefined,
    fresh_graduate: searchParams.get('fresh_graduate') === 'true' ? true : undefined,
  };

  const [filters, setFilters] = useState<JobFilters>(initialFilters);

  useEffect(() => {
    setFilters({
      category: searchParams.get('category') ? Number(searchParams.get('category')) : undefined,
      sector: searchParams.get('sector') ?? undefined,
      search: searchParams.get('search') ?? undefined,
      fresh_graduate: searchParams.get('fresh_graduate') === 'true' ? true : undefined,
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

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 py-8">
      <div className="mb-6 flex gap-3">
        <input
          type="text"
          placeholder="Search jobs, organizations..."
          value={filters.search ?? ''}
          onChange={(e) =>
            setFilters({ ...filters, search: e.target.value || undefined, page: 1 })
          }
          className="flex-1 bg-white border border-gray-200 rounded-xl px-4 py-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
        />
        <button
          type="button"
          onClick={() => setShowMobileFilters((prev) => !prev)}
          className="lg:hidden inline-flex items-center gap-2 bg-white border border-gray-200 rounded-xl px-4 py-3 text-sm font-medium text-gray-700"
        >
          <SlidersHorizontal className="w-4 h-4" /> Filters
        </button>
      </div>

      {showMobileFilters && (
        <div className="lg:hidden mb-6">
          <Filters filters={filters} categories={categories} onChange={setFilters} />
        </div>
      )}

      <div className="flex gap-6">
        <div className="w-64 shrink-0 hidden lg:block">
          <Filters filters={filters} categories={categories} onChange={setFilters} />
        </div>

        <div className="flex-1 min-w-0">
          <div className="flex items-center justify-between mb-4">
            <p className="text-sm text-gray-500">
              {isLoading ? 'Loading...' : `${jobsData?.total ?? 0} vacancies found`}
            </p>
            <select
              value={filters.sort_by ?? 'posted_at'}
              onChange={(e) => setFilters({ ...filters, sort_by: e.target.value, page: 1 })}
              className="bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
            >
              <option value="posted_at">Newest First</option>
              <option value="deadline">Deadline Soon</option>
              <option value="view_count">Most Viewed</option>
            </select>
          </div>

          <JobList
            jobs={jobsData?.data ?? []}
            isLoading={isLoading}
            savedJobIds={savedJobIds}
            onToggleSave={isAuthenticated ? (id) => toggleSaveMutation.mutate(id) : undefined}
          />

          {jobsData && (
            <Pagination
              currentPage={jobsData.current_page}
              lastPage={jobsData.last_page}
              onPageChange={(page) => setFilters({ ...filters, page })}
            />
          )}
        </div>
      </div>
    </div>
  );
};
