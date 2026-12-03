import React from 'react';
import { Link } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { BellRing, Bookmark, CheckCircle2 } from 'lucide-react';
import { Sidebar } from '../components/layout/Sidebar';
import { JobCard } from '../components/jobs/JobCard';
import { Spinner } from '../components/common/Spinner';
import { EmptyState } from '../components/common/EmptyState';
import { fetchSavedJobs, removeSavedJob, toggleSavedJobApplied } from '../api/jobs';

export const SavedJobsPage: React.FC = () => {
  const queryClient = useQueryClient();

  const { data: savedJobs = [], isLoading } = useQuery({
    queryKey: ['saved-jobs'],
    queryFn: fetchSavedJobs,
  });

  const removeMutation = useMutation({
    mutationFn: (jobId: number) => removeSavedJob(jobId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['saved-jobs'] });
    },
  });

  const appliedMutation = useMutation({
    mutationFn: (jobId: number) => toggleSavedJobApplied(jobId),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['saved-jobs'] });
    },
  });

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 py-8">
      <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div className="lg:col-span-1">
          <Sidebar />
        </div>

        <div className="lg:col-span-3 space-y-5">
          <div>
            <h1 className="text-2xl font-bold text-slate-900">Saved Jobs</h1>
            <p className="mt-1.5 flex items-center gap-2 text-xs text-slate-600 bg-brand-blue-light/60 border border-blue-200/70 rounded-lg px-3 py-2">
              <BellRing className="w-4 h-4 text-brand-blue shrink-0" />
              <span>
                Automatic deadline reminders are active: any saved job not marked as applied will notify you via Email and Telegram before its closing date.
              </span>
            </p>
          </div>

          {isLoading ? (
            <Spinner label="Loading saved jobs..." />
          ) : savedJobs.length === 0 ? (
            <EmptyState
              icon={<Bookmark className="w-5 h-5" />}
              title="No saved jobs yet"
              description="Bookmark vacancies while browsing to revisit and apply later."
              action={
                <Link
                  to="/jobs"
                  className="inline-block bg-brand-blue text-white px-5 py-2.5 rounded-xl text-sm font-medium"
                >
                  Browse Jobs
                </Link>
              }
            />
          ) : (
            <div className="space-y-4">
              {savedJobs.map((item) => (
                <div key={item.id} className="space-y-2">
                  <JobCard
                    job={item.job}
                    isSaved
                    onToggleSave={(jobId) => removeMutation.mutate(jobId)}
                  />
                  <div className="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    <div className="flex flex-wrap items-center gap-3 text-slate-600">
                      {item.applied_at ? (
                        <span className="inline-flex items-center gap-1.5 font-medium text-emerald-700">
                          <CheckCircle2 className="w-4 h-4" />
                          Applied
                        </span>
                      ) : (
                        <span className="inline-flex items-center gap-1.5 text-amber-700 font-medium">
                          <BellRing className="w-4 h-4" />
                          {item.reminder_sent_at
                            ? 'Deadline reminder sent'
                            : item.job.deadline
                              ? `Reminder active before ${item.job.deadline}`
                              : 'Not yet marked as applied'}
                        </span>
                      )}
                    </div>
                    <button
                      type="button"
                      disabled={appliedMutation.isPending}
                      onClick={() => appliedMutation.mutate(item.job_id)}
                      className={`px-3 py-1.5 rounded-lg font-medium border transition-colors ${
                        item.applied_at
                          ? 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100'
                          : 'bg-white border-slate-300 text-slate-700 hover:border-brand-blue hover:text-brand-blue'
                      }`}
                    >
                      {item.applied_at ? 'Marked as Applied' : 'Mark as Applied'}
                    </button>
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
};
