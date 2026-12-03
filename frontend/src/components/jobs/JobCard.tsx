import React from 'react';
import { Link } from 'react-router-dom';
import { Bookmark } from 'lucide-react';
import type { Job } from '../../types/job';

interface Props {
  job: Job;
  isSaved?: boolean;
  onToggleSave?: (jobId: number) => void;
}

const sectorColors: Record<string, string> = {
  NGO: 'bg-green-100 text-green-800',
  UN: 'bg-blue-100 text-blue-800',
  Government: 'bg-yellow-100 text-yellow-800',
  Private: 'bg-purple-100 text-purple-800',
  International: 'bg-red-100 text-red-800',
};

export const JobCard: React.FC<Props> = ({ job, isSaved = false, onToggleSave }) => {
  const isExpiringSoon = job.deadline
    ? new Date(job.deadline).getTime() <= Date.now() + 3 * 24 * 60 * 60 * 1000
    : false;

  const isExpired = job.deadline
    ? new Date(job.deadline).getTime() < Date.now()
    : false;

  return (
    <div
      className={`bg-white rounded-xl border p-4 md:p-5 hover:shadow-md transition-shadow ${
        isExpired ? 'border-red-100 opacity-75' : 'border-gray-100'
      }`}
    >
      <div className="flex items-start justify-between gap-2">
        <div className="flex-1 min-w-0">
          <Link
            to={`/jobs/${job.id}`}
            className="text-base md:text-lg font-semibold text-gray-900 hover:text-brand-blue line-clamp-2 leading-tight"
          >
            {job.title}
          </Link>
          <p className="text-gray-500 text-sm mt-0.5 truncate">{job.organization_name}</p>
        </div>

        <div className="flex items-center gap-1.5 flex-shrink-0">
          {job.sector && (
            <span
              className={`text-xs font-medium px-2 py-1 rounded-full whitespace-nowrap ${
                sectorColors[job.sector] ?? 'bg-gray-100 text-gray-700'
              }`}
            >
              {job.sector}
            </span>
          )}
          {onToggleSave && (
            <button
              type="button"
              onClick={() => onToggleSave(job.id)}
              title={isSaved ? 'Remove from saved jobs' : 'Save job'}
              className={`p-1.5 rounded-lg border transition-colors ${
                isSaved
                  ? 'border-brand-gold bg-amber-50 text-brand-gold-dark'
                  : 'border-gray-200 text-gray-400 hover:text-brand-blue hover:border-brand-blue'
              }`}
            >
              <Bookmark className="w-4 h-4" fill={isSaved ? 'currentColor' : 'none'} />
            </button>
          )}
        </div>
      </div>

      <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-gray-500">
        {job.location && <span>📍 {job.location}</span>}
        {job.experience_required && <span>🎓 {job.experience_required}</span>}
        {job.qualification_required && <span>📋 {job.qualification_required}</span>}
        {job.category && <span>🏷️ {job.category.name}</span>}
        <span>🔗 {job.job_source?.name ?? job.source}</span>
      </div>

      <div className="mt-3 flex items-center justify-between gap-2 pt-2 border-t border-gray-50">
        <div className="text-xs">
          {job.deadline ? (
            <span
              className={
                isExpired
                  ? 'text-red-400 line-through'
                  : isExpiringSoon
                    ? 'text-orange-600 font-semibold'
                    : 'text-gray-400'
              }
            >
              {isExpired ? 'Expired' : '⏰'}{' '}
              {new Date(job.deadline).toLocaleDateString('en-ET', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
              })}
              {isExpiringSoon && !isExpired && ' · Closing soon!'}
            </span>
          ) : (
            <span className="text-gray-400">No deadline</span>
          )}
        </div>

        <a
          href={job.source_url}
          target="_blank"
          rel="noopener noreferrer"
          className="text-xs font-semibold text-white bg-brand-blue hover:bg-brand-blue-dark px-3 py-1.5 rounded-lg transition-colors"
          onClick={(e) => e.stopPropagation()}
        >
          Apply →
        </a>
      </div>
    </div>
  );
};
