import React from 'react';
import { Link, useParams } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { ArrowLeft } from 'lucide-react';
import { JobDetail } from '../components/jobs/JobDetail';
import { Spinner } from '../components/common/Spinner';
import { EmptyState } from '../components/common/EmptyState';
import { useJob } from '../hooks/useJobs';
import { fetchSavedJobs, removeSavedJob, saveJob } from '../api/jobs';
import { useAuthStore } from '../store/authStore';

export const JobDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const jobId = Number(id);
  const isAuthenticated = useAuthStore((s) => s.isAuthenticated);
  const queryClient = useQueryClient();

  const { data: job, isLoading, isError } = useJob(jobId);

  const { data: savedJobs = [] } = useQuery({
    queryKey: ['saved-jobs'],
    queryFn: fetchSavedJobs,
    enabled: isAuthenticated,
  });

  const isSaved = savedJobs.some((s) => s.job_id === jobId);

  const toggleSaveMutation = useMutation({
    mutationFn: async () => {
      if (isSaved) {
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
    <div className="max-w-4xl mx-auto px-4 sm:px-6 py-8">
      <Link
        to="/jobs"
        className="inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-brand-blue mb-6"
      >
        <ArrowLeft className="w-4 h-4" /> Back to Jobs
      </Link>

      {isLoading ? (
        <Spinner label="Loading vacancy details..." />
      ) : isError || !job ? (
        <EmptyState
          icon="⚠️"
          title="Job not found"
          description="This vacancy may have been removed or expired."
          action={
            <Link
              to="/jobs"
              className="inline-block bg-brand-blue text-white px-5 py-2.5 rounded-xl text-sm font-medium"
            >
              Browse Active Jobs
            </Link>
          }
        />
      ) : (
        <JobDetail
          job={job}
          isSaved={isSaved}
          onToggleSave={isAuthenticated ? () => toggleSaveMutation.mutate() : undefined}
        />
      )}
    </div>
  );
};
