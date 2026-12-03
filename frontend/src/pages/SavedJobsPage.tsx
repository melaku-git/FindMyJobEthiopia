import React from 'react';
import { Link } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Bookmark } from 'lucide-react';
import { Sidebar } from '../components/layout/Sidebar';
import { JobCard } from '../components/jobs/JobCard';
import { Spinner } from '../components/common/Spinner';
import { EmptyState } from '../components/common/EmptyState';
import { fetchSavedJobs, removeSavedJob } from '../api/jobs';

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

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 py-8">
      <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div className="lg:col-span-1">
          <Sidebar />
        </div>

        <div className="lg:col-span-3 space-y-5">
          <h1 className="text-2xl font-bold text-gray-900">Saved Jobs</h1>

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
                <JobCard
                  key={item.id}
                  job={item.job}
                  isSaved
                  onToggleSave={(jobId) => removeMutation.mutate(jobId)}
                />
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
};
