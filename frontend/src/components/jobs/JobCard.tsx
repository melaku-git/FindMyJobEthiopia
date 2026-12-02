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

  return (
    <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-5 hover:shadow-md transition-shadow">
      <div className="flex items-start justify-between gap-3">
        <div className="flex-1 min-w-0">
          <Link
            to={`/jobs/${job.id}`}
            className="text-lg font-semibold text-gray-900 hover:text-brand-blue line-clamp-2"
          >
            {job.title}
          </Link>
          <p className="text-gray-600 mt-1 text-sm">{job.organization_name}</p>
        </div>

        <div className="flex items-center gap-2 shrink-0">
          {job.sector && (
            <span
              className={`text-xs font-medium px-2.5 py-1 rounded-full whitespace-nowrap ${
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

      <div className="mt-3 flex flex-wrap gap-3 text-sm text-gray-500">
        {job.category && (
          <span className="inline-flex items-center gap-1 bg-brand-blue-light text-brand-blue px-2 py-0.5 rounded-md text-xs font-medium">
            {job.category.icon} {job.category.name}
          </span>
        )}
        {job.location && <span>📍 {job.location}</span>}
        {job.experience_required && <span>🎓 {job.experience_required}</span>}
        {job.qualification_required && <span>📋 {job.qualification_required}</span>}
      </div>

      <div className="mt-4 flex items-center justify-between pt-3 border-t border-gray-50">
        <div className="text-sm">
          {job.deadline ? (
            <span className={isExpiringSoon ? 'text-red-600 font-medium' : 'text-gray-500'}>
              ⏰ Deadline: {new Date(job.deadline).toLocaleDateString('en-ET')}
              {isExpiringSoon && ' (Closing soon!)'}
            </span>
          ) : (
            <span className="text-gray-400">No deadline listed</span>
          )}
        </div>

        <div className="flex items-center gap-4">
          <Link
            to={`/jobs/${job.id}`}
            className="text-sm font-medium text-gray-600 hover:text-brand-blue"
          >
            Details
          </Link>
          <a
            href={job.source_url}
            target="_blank"
            rel="noopener noreferrer"
            className="text-sm font-medium text-brand-blue hover:text-brand-blue-dark"
          >
            Apply →
          </a>
        </div>
      </div>
    </div>
  );
};
