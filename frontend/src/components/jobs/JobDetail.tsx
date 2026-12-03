import React from 'react';
import { Bookmark, Building2, Calendar, ExternalLink, Eye, GraduationCap, MapPin } from 'lucide-react';
import type { Job } from '../../types/job';
import { Badge } from '../common/Badge';
import { DepartmentIcon } from '../common/DepartmentIcon';

interface JobDetailProps {
  job: Job;
  isSaved?: boolean;
  onToggleSave?: (jobId: number) => void;
}

function stripHtmlTags(raw: string): string {
  return raw
    .replace(/<br\s*\/?>/gi, '\n')
    .replace(/<\/(p|div|li|h[1-6])>/gi, '\n')
    .replace(/<[^>]+>/g, '')
    .replace(/&nbsp;/g, ' ')
    .replace(/&amp;/g, '&')
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/\n{3,}/g, '\n\n')
    .trim();
}

export const JobDetail: React.FC<JobDetailProps> = ({ job, isSaved = false, onToggleSave }) => {
  const formattedDescription = job.description ? stripHtmlTags(job.description) : null;

  return (
    <div className="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 sm:p-8">
      <div className="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b border-gray-100 pb-6">
        <div className="space-y-2">
          <div className="flex flex-wrap items-center gap-2">
            {job.sector && <Badge variant="blue">{job.sector}</Badge>}
            {job.job_type && <Badge variant="gray">{job.job_type}</Badge>}
            {job.category && (
              <Badge variant="gold">
                <span className="inline-flex items-center gap-1">
                  <DepartmentIcon icon={job.category.icon} className="w-3.5 h-3.5" />
                  {job.category.name}
                </span>
              </Badge>
            )}
          </div>
          <h1 className="text-2xl sm:text-3xl font-bold text-gray-900">{job.title}</h1>
          <p className="text-gray-700 font-medium flex items-center gap-2">
            <Building2 className="w-4 h-4 text-brand-blue" /> {job.organization_name}
          </p>
        </div>

        <div className="flex items-center gap-3 shrink-0">
          {onToggleSave && (
            <button
              type="button"
              onClick={() => onToggleSave(job.id)}
              className={`inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border text-sm font-medium transition-colors ${
                isSaved
                  ? 'border-brand-gold bg-amber-50 text-brand-gold-dark'
                  : 'border-gray-200 text-gray-700 hover:border-brand-blue hover:text-brand-blue'
              }`}
            >
              <Bookmark className="w-4 h-4" fill={isSaved ? 'currentColor' : 'none'} />
              {isSaved ? 'Saved' : 'Save'}
            </button>
          )}
          <a
            href={job.source_url}
            target="_blank"
            rel="noopener noreferrer"
            className="inline-flex items-center gap-2 bg-brand-blue hover:bg-brand-blue-dark text-white px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors"
          >
            Apply Now <ExternalLink className="w-4 h-4" />
          </a>
        </div>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 py-5 border-b border-gray-100 text-sm">
        <div className="flex items-center gap-2 text-gray-600">
          <MapPin className="w-4 h-4 text-brand-blue shrink-0" />
          <span>{job.location ?? 'Ethiopia'}</span>
        </div>
        <div className="flex items-center gap-2 text-gray-600">
          <Calendar className="w-4 h-4 text-brand-blue shrink-0" />
          <span>
            Deadline: {job.deadline ? new Date(job.deadline).toLocaleDateString('en-ET') : 'Open'}
          </span>
        </div>
        <div className="flex items-center gap-2 text-gray-600">
          <GraduationCap className="w-4 h-4 text-brand-blue shrink-0" />
          <span>{job.qualification_required ?? 'Not specified'}</span>
        </div>
        <div className="flex items-center gap-2 text-gray-600">
          <Eye className="w-4 h-4 text-brand-blue shrink-0" />
          <span>{job.view_count} views</span>
        </div>
      </div>

      {job.experience_required && (
        <div className="mt-5 p-3.5 rounded-xl bg-brand-blue-light/60 text-sm text-gray-800">
          <span className="font-semibold">Experience Required:</span> {job.experience_required}
          {job.salary && <span className="ml-4 font-semibold">· Salary: {job.salary}</span>}
        </div>
      )}

      <div className="mt-6 space-y-6">
        <div>
          <h2 className="text-lg font-semibold text-gray-900 mb-3">Job Description</h2>
          {formattedDescription ? (
            <div className="text-gray-700 leading-relaxed whitespace-pre-line text-sm sm:text-base">
              {formattedDescription}
            </div>
          ) : (
            <p className="text-gray-500 text-sm">
              Full details are available on the official posting page.
            </p>
          )}
        </div>

        {job.requirements && (
          <div>
            <h2 className="text-lg font-semibold text-gray-900 mb-3">Requirements</h2>
            <div className="text-gray-700 leading-relaxed whitespace-pre-line text-sm sm:text-base">
              {stripHtmlTags(job.requirements)}
            </div>
          </div>
        )}
      </div>
    </div>
  );
};
