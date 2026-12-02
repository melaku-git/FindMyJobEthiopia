import React from 'react';
import type { Job } from '../../types/job';
import { EmptyState } from '../common/EmptyState';
import { JobCard } from './JobCard';

interface JobListProps {
  jobs: Job[];
  isLoading: boolean;
  savedJobIds?: Set<number>;
  onToggleSave?: (jobId: number) => void;
}

export const JobList: React.FC<JobListProps> = ({
  jobs,
  isLoading,
  savedJobIds,
  onToggleSave,
}) => {
  if (isLoading) {
    return (
      <div className="space-y-4">
        {[...Array(5)].map((_, i) => (
          <div key={i} className="bg-white rounded-xl h-36 animate-pulse border border-gray-100" />
        ))}
      </div>
    );
  }

  if (jobs.length === 0) {
    return (
      <EmptyState
        icon="🔍"
        title="No vacancies found"
        description="Try adjusting your filters or search terms"
      />
    );
  }

  return (
    <div className="space-y-4">
      {jobs.map((job) => (
        <JobCard
          key={job.id}
          job={job}
          isSaved={savedJobIds?.has(job.id) ?? false}
          onToggleSave={onToggleSave}
        />
      ))}
    </div>
  );
};
