import React, { useMemo, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  AlertTriangle,
  ArrowLeft,
  Bell,
  Bookmark,
  Building2,
  Clock,
  ExternalLink,
  GraduationCap,
  MapPin,
  Search,
} from 'lucide-react';
import {
  fetchCategories,
  fetchJobs,
  fetchSavedJobs,
  removeSavedJob,
  saveJob,
} from '../api/jobs';
import { useAuthStore } from '../store/authStore';
import type { Category } from '../types/category';

const QUALIFICATIONS = ['Certificate', 'Diploma', "Bachelor's Degree", "Master's Degree", 'PhD'];
const EXPERIENCE_LEVELS = ['Fresh Graduate', '0–2 years', '2–5 years', '5+ years'];
const LOCATIONS = ['Addis Ababa', 'Bahir Dar', 'Hawassa', 'Dire Dawa', 'Mekelle', 'Jimma', 'Adama', 'Remote'];

export const JobsPage: React.FC = () => {
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();
  const queryClient = useQueryClient();
  const isAuthenticated = useAuthStore((s) => s.isAuthenticated);

  const rawCategoryId = searchParams.get('category');
  const slugParam = searchParams.get('slug');
  const departmentName = searchParams.get('departmentName') ?? 'All Departments';
  const sector = searchParams.get('sector');
  const locationParam = searchParams.get('location');
  const qualificationParam = searchParams.get('qualification');
  const experienceParam = searchParams.get('experience');
  const urlSearch = searchParams.get('search') ?? '';
  const freshGrad = searchParams.get('fresh_graduate') === 'true';

  const [search, setSearch] = useState(urlSearch);

  const { data: categories = [] } = useQuery({
    queryKey: ['categories'],
    queryFn: fetchCategories,
  });

  const { data: savedJobs = [] } = useQuery({
    queryKey: ['saved-jobs'],
    queryFn: fetchSavedJobs,
    enabled: isAuthenticated,
  });

  const savedJobIds = useMemo(
    () => new Set(savedJobs.map((s) => s.job_id)),
    [savedJobs]
  );

  const toggleSaveMutation = useMutation({
    mutationFn: async (jobId: number) => {
      if (savedJobIds.has(jobId)) {
        await removeSavedJob(jobId);
      } else {
        await saveJob(jobId);
      }
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['saved-jobs'] });
    },
  });

  const handleToggleSave = (jobId: number) => {
    if (!isAuthenticated) {
      navigate('/login');
      return;
    }
    toggleSaveMutation.mutate(jobId);
  };

  // Resolve category ID even if navigated with slug/departmentName before categories loaded
  const resolvedCategoryId = useMemo(() => {
    if (rawCategoryId) return Number(rawCategoryId);
    if (slugParam) {
      const bySlug = categories.find((c: Category) => c.slug === slugParam);
      if (bySlug) return bySlug.id;
    }
    if (departmentName !== 'All Departments') {
      const byName = categories.find(
        (c: Category) =>
          c.name.toLowerCase() === departmentName.toLowerCase() ||
          c.name.toLowerCase().includes(departmentName.split(' ')[0].toLowerCase())
      );
      if (byName) return byName.id;
    }
    return undefined;
  }, [rawCategoryId, slugParam, departmentName, categories]);

  const { data: jobsData, isLoading, isError } = useQuery({
    queryKey: [
      'jobs',
      resolvedCategoryId,
      sector,
      locationParam,
      qualificationParam,
      experienceParam,
      urlSearch,
      freshGrad,
    ],
    queryFn: () =>
      fetchJobs({
        category: resolvedCategoryId,
        sector: sector ?? undefined,
        location: locationParam ?? undefined,
        qualification: qualificationParam ?? undefined,
        experience: experienceParam ?? undefined,
        search: urlSearch || undefined,
        fresh_graduate: freshGrad || undefined,
        per_page: 200,
        sort_by: 'deadline',
        sort_dir: 'asc',
      }),
  });

  const allJobs = jobsData?.data ?? [];
  const filteredJobs = search
    ? allJobs.filter(
        (j) =>
          j.title.toLowerCase().includes(search.toLowerCase()) ||
          j.organization_name.toLowerCase().includes(search.toLowerCase())
      )
    : allJobs;

  const grouped = useMemo(() => {
    const map: Record<string, { orgName: string; jobs: typeof filteredJobs }> = {};
    for (const job of filteredJobs) {
      const org = job.organization_name;
      if (!map[org]) map[org] = { orgName: org, jobs: [] };
      map[org].jobs.push(job);
    }
    return Object.values(map).sort((a, b) => b.jobs.length - a.jobs.length);
  }, [filteredJobs]);

  const navigateWithFilters = (overrides: {
    sector?: string | null;
    fresh?: boolean;
    location?: string | null;
    qualification?: string | null;
    experience?: string | null;
    search?: string | null;
  }) => {
    const params = new URLSearchParams();
    if (resolvedCategoryId) params.set('category', String(resolvedCategoryId));
    if (departmentName) params.set('departmentName', departmentName);

    const nextSector = overrides.sector !== undefined ? overrides.sector : sector;
    const nextFresh = overrides.fresh !== undefined ? overrides.fresh : freshGrad;
    const nextLocation = overrides.location !== undefined ? overrides.location : locationParam;
    const nextQual = overrides.qualification !== undefined ? overrides.qualification : qualificationParam;
    const nextExp = overrides.experience !== undefined ? overrides.experience : experienceParam;
    const nextSearch = overrides.search !== undefined ? overrides.search : urlSearch;

    if (nextSector) params.set('sector', nextSector);
    if (nextFresh) params.set('fresh_graduate', 'true');
    if (nextLocation) params.set('location', nextLocation);
    if (nextQual) params.set('qualification', nextQual);
    if (nextExp) params.set('experience', nextExp);
    if (nextSearch) params.set('search', nextSearch);

    navigate(`/jobs?${params.toString()}`);
  };

  const isExpiringSoon = (deadline: string | null) => {
    if (!deadline) return false;
    const d = new Date(deadline);
    return d > new Date() && d <= new Date(Date.now() + 3 * 24 * 60 * 60 * 1000);
  };

  const isExpired = (deadline: string | null) => {
    if (!deadline) return false;
    return new Date(deadline) < new Date();
  };

  const formatDeadline = (deadline: string) => {
    return new Date(deadline).toLocaleDateString('en-ET', {
      day: 'numeric',
      month: 'short',
    });
  };

  const hasActiveFilters = Boolean(
    sector || freshGrad || locationParam || qualificationParam || experienceParam || urlSearch
  );

  return (
    <div className="min-h-screen bg-slate-50 overflow-x-hidden">
      {/* STICKY HEADER */}
      <div className="bg-white border-b border-slate-200/80 sticky top-14 z-30">
        <div className="max-w-4xl mx-auto px-4 py-3">
          {/* Department title + change button */}
          <div className="flex items-center justify-between gap-3 mb-3">
            <div className="flex items-center gap-2 min-w-0">
              <button
                type="button"
                aria-label="Back to home"
                onClick={() => navigate('/')}
                className="min-w-[40px] min-h-[40px] flex items-center justify-center rounded-lg text-slate-500 hover:text-brand-blue hover:bg-slate-50 flex-shrink-0"
              >
                <ArrowLeft className="w-4 h-4" />
              </button>
              <div className="min-w-0">
                <h1 className="font-semibold text-slate-900 text-base md:text-lg truncate">
                  {departmentName}
                </h1>
                <p className="text-xs text-slate-500">
                  {isLoading
                    ? 'Loading...'
                    : `${filteredJobs.length} vacancies · ${grouped.length} organizations`}
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => navigate('/')}
              className="flex-shrink-0 min-h-[40px] text-xs font-medium text-brand-blue border border-blue-200 rounded-lg px-3 py-2 hover:bg-blue-50 transition-colors"
            >
              Change Dept.
            </button>
          </div>

          {/* Search within results */}
          <div className="relative">
            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Search title or organization..."
              className="w-full min-h-[42px] border border-slate-200 rounded-xl pl-10 pr-4 py-2 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue bg-slate-50 text-slate-900"
            />
          </div>

          {/* Quick sector filters */}
          <div className="flex gap-2 mt-2.5 overflow-x-auto pb-1 scrollbar-hide">
            {[
              { label: 'All Sectors', sector: null, fresh: false },
              { label: 'NGO', sector: 'NGO', fresh: false },
              { label: 'UN', sector: 'UN', fresh: false },
              { label: 'Private', sector: 'Private', fresh: false },
              { label: 'International', sector: 'International', fresh: false },
              { label: 'Government', sector: 'Government', fresh: false },
              { label: 'Fresh Graduate', sector: null, fresh: true },
            ].map((f) => {
              const isActive =
                (f.sector ? sector === f.sector : !sector) &&
                (f.fresh ? freshGrad : !freshGrad);
              return (
                <button
                  type="button"
                  key={f.label}
                  onClick={() => navigateWithFilters({ sector: f.sector, fresh: f.fresh })}
                  className={`whitespace-nowrap min-h-[34px] text-xs px-3.5 py-1.5 rounded-full font-medium flex-shrink-0 transition-colors ${
                    isActive
                      ? 'bg-brand-blue text-white'
                      : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                  }`}
                >
                  {f.label}
                </button>
              );
            })}
          </div>

          {/* Compact Location / Qualification / Experience filters */}
          <div className="grid grid-cols-3 gap-2 mt-2">
            <select
              aria-label="Filter by location"
              value={locationParam ?? ''}
              onChange={(e) => navigateWithFilters({ location: e.target.value || null })}
              className="border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-blue"
            >
              <option value="">All Locations</option>
              {LOCATIONS.map((loc) => (
                <option key={loc} value={loc}>
                  {loc}
                </option>
              ))}
            </select>

            <select
              aria-label="Filter by qualification"
              value={qualificationParam ?? ''}
              onChange={(e) => navigateWithFilters({ qualification: e.target.value || null })}
              className="border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-blue"
            >
              <option value="">Any Degree</option>
              {QUALIFICATIONS.map((q) => (
                <option key={q} value={q}>
                  {q}
                </option>
              ))}
            </select>

            <select
              aria-label="Filter by experience"
              value={experienceParam ?? ''}
              onChange={(e) => navigateWithFilters({ experience: e.target.value || null })}
              className="border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-blue"
            >
              <option value="">Any Experience</option>
              {EXPERIENCE_LEVELS.map((exp) => (
                <option key={exp} value={exp}>
                  {exp}
                </option>
              ))}
            </select>
          </div>
        </div>
      </div>

      {/* RESULTS GROUPED BY ORGANIZATION */}
      <div className="max-w-4xl mx-auto px-4 py-5 space-y-4">
        {/* Alert CTA banner */}
        <div className="bg-brand-blue-light/60 border border-blue-200/70 rounded-xl px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
          <div className="flex items-center gap-2 text-xs sm:text-sm text-slate-700">
            <Bell className="w-4 h-4 text-brand-blue shrink-0" />
            <span>
              Want automatic Email &amp; Telegram alerts when new <strong>{departmentName}</strong> vacancies open?
            </span>
          </div>
          <Link
            to={isAuthenticated ? '/profile' : '/register'}
            className="text-xs font-semibold text-brand-blue hover:underline shrink-0"
          >
            {isAuthenticated ? 'Configure in My Profile →' : 'Enable Free Alerts →'}
          </Link>
        </div>

        {isLoading ? (
          <div className="space-y-4">
            {[...Array(4)].map((_, i) => (
              <div
                key={i}
                className="bg-white rounded-xl border border-slate-200 p-5 animate-pulse"
              >
                <div className="h-5 bg-slate-100 rounded w-1/3 mb-3" />
                <div className="space-y-2">
                  {[...Array(3)].map((_, j) => (
                    <div key={j} className="h-4 bg-slate-50 rounded" />
                  ))}
                </div>
              </div>
            ))}
          </div>
        ) : isError ? (
          <div className="text-center py-20 px-4">
            <div className="w-12 h-12 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto mb-3">
              <AlertTriangle className="w-6 h-6" />
            </div>
            <h3 className="text-lg font-semibold text-slate-900 mb-1">Unable to load vacancies</h3>
            <p className="text-slate-500 text-sm">
              Could not fetch jobs from the backend API. Make sure the backend server and database are running.
            </p>
          </div>
        ) : grouped.length === 0 ? (
          <div className="text-center py-20 px-4">
            <div className="w-12 h-12 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center mx-auto mb-3">
              <Search className="w-5 h-5" />
            </div>
            <h3 className="text-lg font-semibold text-slate-900 mb-1">No vacancies found</h3>
            <p className="text-slate-500 mb-6 text-sm">
              No jobs currently match your filters for <strong>{departmentName}</strong>.
              <br />
              Our scanner checks 24/7 — enable alerts to get notified as soon as one opens.
            </p>
            <div className="flex flex-wrap justify-center gap-3">
              {(hasActiveFilters || search) && (
                <button
                  type="button"
                  onClick={() => {
                    setSearch('');
                    navigateWithFilters({
                      sector: null,
                      fresh: false,
                      location: null,
                      qualification: null,
                      experience: null,
                      search: null,
                    });
                  }}
                  className="min-h-[42px] border border-slate-200 bg-white text-slate-700 px-5 py-2.5 rounded-xl text-sm font-medium hover:bg-slate-50"
                >
                  Clear Filters
                </button>
              )}
              <button
                type="button"
                onClick={() => navigate('/')}
                className="min-h-[42px] bg-brand-blue text-white px-5 py-2.5 rounded-xl text-sm font-medium hover:bg-brand-blue-dark"
              >
                Try Another Department
              </button>
            </div>
          </div>
        ) : (
          <div className="space-y-4">
            {grouped.map((group) => (
              <div
                key={group.orgName}
                className="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden"
              >
                {/* Organization header */}
                <div className="flex items-center justify-between px-4 sm:px-5 py-3.5 border-b border-slate-100 bg-slate-50/70">
                  <div className="flex items-center gap-3 min-w-0">
                    <div className="w-9 h-9 rounded-lg bg-brand-blue-light text-brand-blue flex items-center justify-center flex-shrink-0">
                      <Building2 className="w-4 h-4" />
                    </div>
                    <div className="min-w-0">
                      <h2 className="font-semibold text-slate-900 text-sm md:text-base truncate">
                        {group.orgName}
                      </h2>
                      <p className="text-xs text-slate-400">
                        {group.jobs.length} {group.jobs.length === 1 ? 'vacancy' : 'vacancies'}
                      </p>
                    </div>
                  </div>
                </div>

                {/* Vacancy rows under this org */}
                <div className="divide-y divide-slate-100">
                  {group.jobs.map((job) => {
                    const expired = isExpired(job.deadline);
                    const closing = isExpiringSoon(job.deadline);
                    const isSaved = savedJobIds.has(job.id);

                    return (
                      <div
                        key={job.id}
                        className={`min-h-[52px] flex items-center justify-between gap-3 px-4 sm:px-5 py-3.5 hover:bg-slate-50 transition-colors group ${
                          expired ? 'opacity-50' : ''
                        }`}
                      >
                        <Link to={`/jobs/${job.id}`} className="flex-1 min-w-0">
                          <p
                            className={`text-sm font-medium leading-snug group-hover:text-brand-blue ${
                              expired ? 'line-through text-slate-400' : 'text-slate-900'
                            }`}
                          >
                            {job.title}
                          </p>
                          <div className="flex flex-wrap gap-x-3 gap-y-0.5 mt-1">
                            {job.location && (
                              <span className="inline-flex items-center gap-1 text-xs text-slate-500">
                                <MapPin className="w-3 h-3 text-slate-400" /> {job.location}
                              </span>
                            )}
                            {job.sector && (
                              <span className="text-xs text-slate-400">{job.sector}</span>
                            )}
                            {job.experience_required && (
                              <span className="inline-flex items-center gap-1 text-xs text-slate-500">
                                <GraduationCap className="w-3 h-3 text-slate-400" /> {job.experience_required}
                              </span>
                            )}
                          </div>
                        </Link>

                        {/* Deadline + Save + Apply actions */}
                        <div className="flex items-center gap-2 flex-shrink-0">
                          {job.deadline ? (
                            <span
                              className={`hidden sm:inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-md whitespace-nowrap ${
                                expired
                                  ? 'bg-slate-100 text-slate-400'
                                  : closing
                                    ? 'bg-red-50 text-red-700 border border-red-200/70'
                                    : 'bg-emerald-50 text-emerald-700 border border-emerald-200/70'
                              }`}
                            >
                              {!expired && <Clock className="w-3 h-3" />}
                              {expired ? 'Expired' : formatDeadline(job.deadline)}
                            </span>
                          ) : (
                            <span className="hidden sm:inline text-xs text-slate-400">Open</span>
                          )}

                          <button
                            type="button"
                            onClick={() => handleToggleSave(job.id)}
                            title={
                              !isAuthenticated
                                ? 'Sign in to save jobs'
                                : isSaved
                                  ? 'Remove from saved jobs'
                                  : 'Save job'
                            }
                            aria-label={isSaved ? 'Remove from saved jobs' : 'Save job'}
                            className={`p-2 rounded-lg border transition-colors ${
                              isSaved
                                ? 'border-brand-gold bg-amber-50 text-brand-gold-dark'
                                : 'border-slate-200 text-slate-400 hover:text-brand-blue hover:border-brand-blue'
                            }`}
                          >
                            <Bookmark className="w-4 h-4" fill={isSaved ? 'currentColor' : 'none'} />
                          </button>

                          <a
                            href={job.source_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            title="Apply on official site"
                            className="inline-flex items-center gap-1 text-xs font-medium text-brand-blue border border-blue-200 hover:bg-brand-blue hover:text-white px-2.5 py-1.5 rounded-lg transition-colors"
                          >
                            <span>Apply</span>
                            <ExternalLink className="w-3 h-3" />
                          </a>
                        </div>
                      </div>
                    );
                  })}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};
