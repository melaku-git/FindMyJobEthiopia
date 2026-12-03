import { useQuery } from '@tanstack/react-query';
import { fetchCategories, fetchJob, fetchJobs, fetchSources } from '../api/jobs';
import type { JobFilters } from '../types/job';

export const useJobs = (filters: JobFilters) => {
  return useQuery({
    queryKey: ['jobs', filters],
    queryFn: () => fetchJobs(filters),
  });
};

export const useJob = (id: number) => {
  return useQuery({
    queryKey: ['job', id],
    queryFn: () => fetchJob(id),
    enabled: Number.isFinite(id) && id > 0,
  });
};

export const useCategories = () => {
  return useQuery({
    queryKey: ['categories'],
    queryFn: fetchCategories,
  });
};

export const useSources = () => {
  return useQuery({
    queryKey: ['sources'],
    queryFn: fetchSources,
  });
};
