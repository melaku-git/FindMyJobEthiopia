import React, { useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Bell, RefreshCw, Search, Settings, Sparkles } from 'lucide-react';
import {
  fetchForYouJobs,
  fetchSavedJobs,
  getRecentVacancies,
  removeSavedJob,
  saveJob,
} from '../api/jobs';
import { fetchProfile } from '../api/auth';
import { JobCard } from '../components/jobs/JobCard';
import { RecentVacanciesPopup } from '../components/jobs/RecentVacanciesPopup';
import { EmptyState } from '../components/common/EmptyState';
import { useAuthStore } from '../store/authStore';

export const ForYouPage: React.FC = () => {
  const user = useAuthStore((s) => s.user);
  const queryClient = useQueryClient();
  const [search, setSearch] = useState('');
  const [popupDismissed, setPopupDismissed] = useState(false);

  const { data: profile } = useQuery({
    queryKey: ['profile'],
    queryFn: fetchProfile,
  });

  const activeUser = profile ?? user;

  const userDepartments = useMemo(() => {
    const list = Array.isArray(activeUser?.departments) ? [...activeUser.departments] : [];
    if (activeUser?.department && !list.includes(activeUser.department)) {
      list.unshift(activeUser.department);
    }
    return list;
  }, [activeUser]);

  const {
    data: jobsData,
    isLoading,
    isFetching,
    refetch,
  } = useQuery({
    queryKey: ['for-you-jobs', search, userDepartments, activeUser?.qualification, activeUser?.experience_level, activeUser?.preferred_location],
    queryFn: () => fetchForYouJobs({ search: search.trim() || undefined, per_page: 50 }),
    refetchInterval: 1000 * 60 * 5,
  });

  const { data: savedJobs = [] } = useQuery({
    queryKey: ['saved-jobs'],
    queryFn: fetchSavedJobs,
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

  const jobs = useMemo(() => jobsData?.data ?? [], [jobsData]);
  const recentJobs = useMemo(() => getRecentVacancies(jobs), [jobs]);

  return (
    <div className="min-h-screen bg-slate-50">
      <div className="max-w-5xl mx-auto px-4 py-7 space-y-6">
        {/* Header */}
        <div className="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
          <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
              <h1 className="text-xl sm:text-2xl font-bold text-slate-900 flex items-center gap-2">
                <Sparkles className="w-5 h-5 text-brand-blue" />
                <span>For You</span>
              </h1>
              <p className="text-sm text-slate-500 mt-0.5">
                Automatically matched from 24/7 vacancy scans based on your profile preferences.
              </p>
            </div>

            <div className="flex items-center gap-2 shrink-0">
              {recentJobs.length > 0 && (
                <button
                  type="button"
                  onClick={() => setPopupDismissed((prev) => !prev)}
                  className="inline-flex items-center gap-1.5 text-xs font-semibold bg-red-600 hover:bg-red-700 text-white px-2.5 py-2 rounded-lg transition-colors cursor-pointer"
                >
                  <Bell className="w-3.5 h-3.5" />
                  <span>{recentJobs.length} New</span>
                </button>
              )}
              <button
                type="button"
                onClick={() => refetch()}
                disabled={isFetching}
                className="inline-flex items-center gap-1.5 text-xs font-medium border border-slate-200 hover:bg-slate-50 text-slate-700 px-3 py-2 rounded-lg transition-colors"
              >
                <RefreshCw className={`w-3.5 h-3.5 ${isFetching ? 'animate-spin' : ''}`} />
                <span>Refresh</span>
              </button>
              <Link
                to="/profile"
                className="inline-flex items-center gap-1.5 text-xs font-medium bg-brand-blue hover:bg-brand-blue-dark text-white px-3.5 py-2 rounded-lg transition-colors"
              >
                <Settings className="w-3.5 h-3.5" />
                <span>Edit Preferences</span>
              </Link>
            </div>
          </div>

          {/* Active profile criteria chips */}
          <div className="flex flex-wrap items-center gap-2 text-xs">
            {userDepartments.length > 0 ? (
              userDepartments.map((dept) => (
                <span
                  key={dept}
                  className="bg-brand-blue-light text-brand-blue font-medium px-2.5 py-1 rounded-md"
                >
                  {dept}
                </span>
              ))
            ) : (
              <span className="bg-amber-50 text-amber-800 border border-amber-200/70 px-2.5 py-1 rounded-md">
                All professions (select yours in My Profile to narrow matches)
              </span>
            )}
            {activeUser?.qualification && (
              <span className="bg-slate-100 text-slate-700 px-2.5 py-1 rounded-md">
                {activeUser.qualification}
              </span>
            )}
            {activeUser?.experience_level && (
              <span className="bg-slate-100 text-slate-700 px-2.5 py-1 rounded-md">
                {activeUser.experience_level}
              </span>
            )}
            {activeUser?.preferred_location && (
              <span className="bg-slate-100 text-slate-700 px-2.5 py-1 rounded-md">
                {activeUser.preferred_location}
              </span>
            )}
          </div>

          {/* Search input */}
          <div className="relative">
            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Search inside your matched jobs..."
              className="w-full min-h-[42px] border border-slate-200 rounded-xl pl-10 pr-4 py-2 text-sm bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-blue"
            />
          </div>
        </div>

        {/* Matched jobs grid */}
        {isLoading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {[...Array(4)].map((_, i) => (
              <div key={i} className="bg-white rounded-xl h-40 animate-pulse border border-slate-200" />
            ))}
          </div>
        ) : jobs.length === 0 ? (
          <EmptyState
            title="No matching vacancies right now"
            description="Adjust your professions, qualification, or preferred location in My Profile, or check back after the next automated scan."
            action={
              <Link
                to="/profile"
                className="inline-block bg-brand-blue text-white px-5 py-2.5 rounded-xl text-sm font-medium hover:bg-brand-blue-dark"
              >
                Update My Profile
              </Link>
            }
          />
        ) : (
          <div className="space-y-3">
            <p className="text-xs font-medium text-slate-500">
              Showing {jobs.length} of {jobsData?.total ?? jobs.length} vacancies matched for you
            </p>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              {jobs.map((job) => (
                <JobCard
                  key={job.id}
                  job={job}
                  isSaved={savedJobIds.has(job.id)}
                  onToggleSave={(id) => toggleSaveMutation.mutate(id)}
                />
              ))}
            </div>
          </div>
        )}
      </div>

      {/* Small Red Floating Pop-up Notification for Recently Released Vacancies */}
      {recentJobs.length > 0 && !popupDismissed && (
        <RecentVacanciesPopup
          jobs={recentJobs}
          onClose={() => setPopupDismissed(true)}
          className="fixed bottom-4 right-4 z-50"
        />
      )}
    </div>
  );
};
