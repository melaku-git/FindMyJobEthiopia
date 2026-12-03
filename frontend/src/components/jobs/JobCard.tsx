import React from 'react';
import { Link } from 'react-router-dom';
import { ArrowRight, Bookmark, Clock, FileText, GraduationCap, MapPin, Tag } from 'lucide-react';
import type { Job } from '../../types/job';

interface Props {
  job: Job;
  isSaved?: boolean;
  onToggleSave?: (jobId: number) => void;
}

const sectorColors: Record<string, string> = {
  NGO: 'bg-emerald-50 text-emerald-700 border border-emerald-200/70',
  UN: 'bg-blue-50 text-blue-700 border border-blue-200/70',
  Government: 'bg-amber-50 text-amber-700 border border-amber-200/70',
  Private: 'bg-violet-50 text-violet-700 border border-violet-200/70',
  International: 'bg-rose-50 text-rose-700 border border-rose-200/70',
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
      className={`bg-white rounded-xl border p-4 md:p-5 hover:shadow-sm transition-shadow ${
        isExpired ? 'border-red-100 opacity-75' : 'border-slate-200/80'
      }`}
    >
      <div className="flex items-start justify-between gap-2">
        <div className="flex-1 min-w-0">
          <Link
            to={`/jobs/${job.id}`}
            className="text-base font-semibold text-slate-900 hover:text-brand-blue line-clamp-2 leading-snug"
          >
            {job.title}
          </Link>
          <p className="text-slate-500 text-sm mt-0.5 truncate">{job.organization_name}</p>
        </div>

        <div className="flex items-center gap-1.5 flex-shrink-0">
          {job.sector && (
            <span
              className={`text-xs font-medium px-2.5 py-0.5 rounded-full whitespace-nowrap ${
                sectorColors[job.sector] ?? 'bg-slate-100 text-slate-700'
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
                  : 'border-slate-200 text-slate-400 hover:text-brand-blue hover:border-brand-blue'
              }`}
            >
              <Bookmark className="w-4 h-4" fill={isSaved ? 'currentColor' : 'none'} />
            </button>
          )}
        </div>
      </div>

      <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-slate-500">
        {job.location && (
          <span className="inline-flex items-center gap-1">
            <MapPin className="w-3.5 h-3.5 text-slate-400" /> {job.location}
          </span>
        )}
        {job.experience_required && (
          <span className="inline-flex items-center gap-1">
            <GraduationCap className="w-3.5 h-3.5 text-slate-400" /> {job.experience_required}
          </span>
        )}
        {job.qualification_required && (
          <span className="inline-flex items-center gap-1">
            <FileText className="w-3.5 h-3.5 text-slate-400" /> {job.qualification_required}
          </span>
        )}
        {job.category && (
          <span className="inline-flex items-center gap-1">
            <Tag className="w-3.5 h-3.5 text-slate-400" /> {job.category.name}
          </span>
        )}
      </div>

      <div className="mt-3 flex items-center justify-between gap-2 pt-2.5 border-t border-slate-100">
        <div className="text-xs">
          {job.deadline ? (
            <span
              className={`inline-flex items-center gap-1 ${
                isExpired
                  ? 'text-red-400 line-through'
                  : isExpiringSoon
                    ? 'text-amber-700 font-semibold'
                    : 'text-slate-500'
              }`}
            >
              <Clock className="w-3.5 h-3.5" />
              {isExpired ? 'Expired ' : ''}
              {new Date(job.deadline).toLocaleDateString('en-ET', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
              })}
              {isExpiringSoon && !isExpired && ' · Closing soon'}
            </span>
          ) : (
            <span className="text-slate-400">No deadline</span>
          )}
        </div>

        <a
          href={job.source_url}
          target="_blank"
          rel="noopener noreferrer"
          className="inline-flex items-center gap-1 text-xs font-medium text-white bg-brand-blue hover:bg-brand-blue-dark px-3 py-1.5 rounded-lg transition-colors"
          onClick={(e) => e.stopPropagation()}
        >
          Apply <ArrowRight className="w-3.5 h-3.5" />
        </a>
      </div>
    </div>
  );
};
