import React from 'react';
import { Link, useParams } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Bookmark } from 'lucide-react';
import { fetchJob, fetchSavedJobs, removeSavedJob, saveJob } from '../api/jobs';
import { useAuthStore } from '../store/authStore';

function sanitizeJobHtml(html: string): string {
  return html
    .replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '')
    .replace(/<iframe\b[^<]*(?:(?!<\/iframe>)<[^<]*)*<\/iframe>/gi, '')
    .replace(/\son\w+="[^"]*"/gi, '')
    .replace(/\son\w+='[^']*'/gi, '')
    .replace(/javascript:/gi, '');
}

export const JobDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>();
  const jobId = Number(id);
  const isAuthenticated = useAuthStore((s) => s.isAuthenticated);
  const queryClient = useQueryClient();

  const { data: job, isLoading } = useQuery({
    queryKey: ['job', id],
    queryFn: () => fetchJob(jobId),
    enabled: Number.isFinite(jobId) && jobId > 0,
  });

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

  if (isLoading) {
    return (
      <div className="max-w-3xl mx-auto px-4 py-8">
        <div className="bg-white rounded-xl h-96 animate-pulse border border-gray-100" />
      </div>
    );
  }

  if (!job) {
    return (
      <div className="max-w-3xl mx-auto px-4 py-16 text-center">
        <p className="text-5xl mb-3">❌</p>
        <p className="font-semibold text-gray-700">Job not found</p>
        <Link to="/jobs" className="mt-4 inline-block text-brand-blue underline">
          Back to jobs
        </Link>
      </div>
    );
  }

  const isExpired = job.deadline ? new Date(job.deadline).getTime() < Date.now() : false;

  const keyInfo = [
    { icon: '📍', label: 'Location', value: job.location },
    { icon: '🏷️', label: 'Department', value: job.category?.name },
    { icon: '💼', label: 'Job Type', value: job.job_type },
    { icon: '🎓', label: 'Experience', value: job.experience_required },
    { icon: '📋', label: 'Qualification', value: job.qualification_required },
    { icon: '💰', label: 'Salary', value: job.salary ?? 'Not disclosed' },
  ];

  return (
    <div className="min-h-screen bg-gray-50">
      <div className="max-w-3xl mx-auto px-4 py-6">
        <Link
          to="/jobs"
          className="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-brand-blue mb-4"
        >
          ← Back to Jobs
        </Link>

        <div className="bg-white rounded-xl border border-gray-100 shadow-sm p-5 md:p-8">
          {/* Header */}
          <div className="flex items-start gap-3 mb-5">
            <div className="flex-1 min-w-0">
              <h1 className="text-xl md:text-2xl font-bold text-gray-900 leading-tight">
                {job.title}
              </h1>
              <p className="text-brand-blue font-medium mt-1">{job.organization_name}</p>
            </div>
            <div className="flex items-center gap-2 flex-shrink-0">
              {job.sector && (
                <span className="text-xs bg-blue-50 text-blue-700 px-3 py-1 rounded-full font-medium">
                  {job.sector}
                </span>
              )}
              {isAuthenticated && (
                <button
                  type="button"
                  onClick={() => toggleSaveMutation.mutate()}
                  title={isSaved ? 'Remove from saved jobs' : 'Save job'}
                  className={`p-2 rounded-lg border transition-colors ${
                    isSaved
                      ? 'border-brand-gold bg-amber-50 text-brand-gold-dark'
                      : 'border-gray-200 text-gray-400 hover:text-brand-blue'
                  }`}
                >
                  <Bookmark className="w-4 h-4" fill={isSaved ? 'currentColor' : 'none'} />
                </button>
              )}
            </div>
          </div>

          {/* Key info grid */}
          <div className="grid grid-cols-2 md:grid-cols-3 gap-3 mb-6">
            {keyInfo.map(
              (item) =>
                item.value && (
                  <div key={item.label} className="bg-gray-50 rounded-lg p-3">
                    <p className="text-xs text-gray-400 mb-0.5">
                      {item.icon} {item.label}
                    </p>
                    <p className="text-sm font-medium text-gray-800">{item.value}</p>
                  </div>
                )
            )}
          </div>

          {/* Deadline banner */}
          {job.deadline && (
            <div
              className={`rounded-lg px-4 py-3 mb-6 text-sm font-medium ${
                isExpired ? 'bg-red-50 text-red-700' : 'bg-orange-50 text-orange-700'
              }`}
            >
              ⏰ Application deadline:{' '}
              {new Date(job.deadline).toLocaleDateString('en-ET', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
              })}
              {isExpired && ' — This vacancy has expired'}
            </div>
          )}

          {/* Apply button */}
          <a
            href={job.source_url}
            target="_blank"
            rel="noopener noreferrer"
            className={`block w-full text-center font-semibold py-3.5 rounded-xl mb-6 transition-colors ${
              isExpired
                ? 'bg-gray-200 text-gray-500 pointer-events-none'
                : 'bg-brand-blue hover:bg-brand-blue-dark text-white'
            }`}
          >
            {isExpired ? 'Application Closed' : '🚀 Apply Now — Original Source'}
          </a>

          {/* Description */}
          {job.description && (
            <div>
              <h2 className="text-lg font-semibold text-gray-900 mb-3">Job Description</h2>
              <div
                className="prose prose-sm max-w-none text-gray-600 leading-relaxed"
                dangerouslySetInnerHTML={{ __html: sanitizeJobHtml(job.description) }}
              />
            </div>
          )}

          {/* Source */}
          <div className="mt-6 pt-5 border-t border-gray-100 text-xs text-gray-400">
            Source: {job.job_source?.name ?? job.source} · Posted:{' '}
            {job.posted_at ? new Date(job.posted_at).toLocaleDateString() : 'Unknown'} · Views:{' '}
            {job.view_count}
          </div>
        </div>
      </div>
    </div>
  );
};
