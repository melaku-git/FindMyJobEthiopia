import React from 'react';
import { useSources } from '../../hooks/useJobs';
import type { Category } from '../../types/category';
import type { JobFilters as JobFiltersType } from '../../types/job';

interface Props {
  filters: JobFiltersType;
  categories: Category[];
  onChange: (filters: JobFiltersType) => void;
}

const QUALIFICATIONS = ['Certificate', 'Diploma', "Bachelor's Degree", "Master's Degree", 'PhD'];
const EXPERIENCE_LEVELS = ['Fresh Graduate', '0–2 years', '2–5 years', '5+ years'];
const SECTORS = ['NGO', 'UN', 'Government', 'Private', 'International'];
const LOCATIONS = ['Addis Ababa', 'Bahir Dar', 'Hawassa', 'Dire Dawa', 'Mekelle', 'Jimma', 'Remote'];

export const JobFilters: React.FC<Props> = ({ filters, categories, onChange }) => {
  const { data: sources = [] } = useSources();
  const update = (key: keyof JobFiltersType, value: string | number | boolean | undefined) =>
    onChange({ ...filters, [key]: value, page: 1 });

  return (
    <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-5">
      <h3 className="font-semibold text-gray-900">Filter Jobs</h3>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Department</label>
        <select
          value={filters.category ?? ''}
          onChange={(e) => update('category', e.target.value ? Number(e.target.value) : undefined)}
          className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
        >
          <option value="">All Departments</option>
          {categories.map((c) => (
            <option key={c.id} value={c.id}>
              {c.name}
            </option>
          ))}
        </select>
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Qualification</label>
        <select
          value={filters.qualification ?? ''}
          onChange={(e) => update('qualification', e.target.value || undefined)}
          className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
        >
          <option value="">Any Qualification</option>
          {QUALIFICATIONS.map((q) => (
            <option key={q} value={q}>
              {q}
            </option>
          ))}
        </select>
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Experience</label>
        <select
          value={filters.experience ?? ''}
          onChange={(e) => update('experience', e.target.value || undefined)}
          className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
        >
          <option value="">Any Experience</option>
          {EXPERIENCE_LEVELS.map((exp) => (
            <option key={exp} value={exp}>
              {exp}
            </option>
          ))}
        </select>
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Sector</label>
        <select
          value={filters.sector ?? ''}
          onChange={(e) => update('sector', e.target.value || undefined)}
          className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
        >
          <option value="">All Sectors</option>
          {SECTORS.map((s) => (
            <option key={s} value={s}>
              {s}
            </option>
          ))}
        </select>
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Source</label>
        <select
          value={filters.source ?? ''}
          onChange={(e) => update('source', e.target.value || undefined)}
          className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
        >
          <option value="">All Sources</option>
          {sources.map((src) => (
            <option key={src.id} value={src.slug}>
              {src.name}
            </option>
          ))}
        </select>
      </div>

      <div>
        <label className="block text-sm font-medium text-gray-700 mb-1">Location</label>
        <select
          value={filters.location ?? ''}
          onChange={(e) => update('location', e.target.value || undefined)}
          className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
        >
          <option value="">All Locations</option>
          {LOCATIONS.map((l) => (
            <option key={l} value={l}>
              {l}
            </option>
          ))}
        </select>
      </div>

      <div className="flex items-center gap-2">
        <input
          type="checkbox"
          id="fresh_graduate"
          checked={filters.fresh_graduate ?? false}
          onChange={(e) => update('fresh_graduate', e.target.checked || undefined)}
          className="rounded text-brand-blue focus:ring-brand-blue"
        />
        <label htmlFor="fresh_graduate" className="text-sm text-gray-700">
          Fresh Graduate Jobs Only
        </label>
      </div>

      <button
        type="button"
        onClick={() => onChange({})}
        className="w-full text-sm text-gray-500 hover:text-red-600 underline text-center"
      >
        Clear All Filters
      </button>
    </div>
  );
};
