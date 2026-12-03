import React from 'react';
import { Link } from 'react-router-dom';
import { Bell, X } from 'lucide-react';
import type { Job } from '../../types/job';

interface RecentVacanciesPopupProps {
  jobs: Job[];
  onClose: () => void;
  onSelectJob?: () => void;
  footerLinkTo?: string;
  footerLinkLabel?: string;
  className?: string;
}

export const RecentVacanciesPopup: React.FC<RecentVacanciesPopupProps> = ({
  jobs,
  onClose,
  onSelectJob,
  footerLinkTo,
  footerLinkLabel,
  className = '',
}) => {
  return (
    <div
      role="region"
      aria-label="Recently released vacancies notification"
      className={`w-80 sm:w-96 bg-white rounded-xl shadow-xl border border-red-200 overflow-hidden ${className}`}
    >
      <div className="bg-red-600 text-white px-3.5 py-2 flex items-center justify-between">
        <span className="inline-flex items-center gap-1.5 text-xs font-semibold">
          <Bell className="w-3.5 h-3.5" />
          Recently Released ({jobs.length})
        </span>
        <button
          type="button"
          onClick={onClose}
          aria-label="Close recently released popup"
          className="text-white/85 hover:text-white cursor-pointer"
        >
          <X className="w-3.5 h-3.5" />
        </button>
      </div>

      <div className="max-h-64 overflow-y-auto divide-y divide-slate-100">
        {jobs.map((job) => (
          <Link
            key={job.id}
            to={`/jobs/${job.id}`}
            onClick={onSelectJob}
            className="block px-3.5 py-2.5 hover:bg-red-50/40 transition-colors"
          >
            <div className="flex items-start gap-2">
              <span className="w-1.5 h-1.5 rounded-full bg-red-600 mt-1.5 shrink-0" />
              <div className="min-w-0">
                <p className="text-xs font-semibold text-slate-900 line-clamp-1">{job.title}</p>
                <p className="text-[11px] text-slate-500 truncate">
                  {job.organization_name}
                  {job.posted_at ? ` · ${new Date(job.posted_at).toLocaleDateString('en-ET')}` : ''}
                </p>
              </div>
            </div>
          </Link>
        ))}
      </div>

      {footerLinkTo && footerLinkLabel && (
        <Link
          to={footerLinkTo}
          onClick={onSelectJob}
          className="block text-center text-xs font-semibold text-red-600 hover:bg-red-50 py-2 border-t border-slate-100"
        >
          {footerLinkLabel}
        </Link>
      )}
    </div>
  );
};
