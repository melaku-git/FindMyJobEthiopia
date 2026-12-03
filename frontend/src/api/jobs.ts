import api from './axios';
import type { Category } from '../types/category';
import type { Job, JobFilters, JobSource, PaginatedJobs, SavedJobItem } from '../types/job';

export const getRecentVacancies = (jobs: Job[], hours = 48): Job[] => {
  const cutoff = Date.now() - hours * 60 * 60 * 1000;
  return jobs.filter((job) => {
    if (!job.posted_at) return false;
    const timestamp = Date.parse(job.posted_at);
    return !Number.isNaN(timestamp) && timestamp >= cutoff;
  });
};

export const fetchJobs = async (filters: JobFilters): Promise<PaginatedJobs> => {
  const { data } = await api.get<PaginatedJobs>('/jobs', { params: filters });
  return data;
};

export const fetchForYouJobs = async (params?: {
  search?: string;
  page?: number;
  per_page?: number;
}): Promise<PaginatedJobs> => {
  const { data } = await api.get<PaginatedJobs>('/jobs/for-you', { params });
  return data;
};

export const fetchJob = async (id: number): Promise<Job> => {
  const { data } = await api.get<Job>(`/jobs/${id}`);
  return data;
};

export const fetchCategories = async (): Promise<Category[]> => {
  const { data } = await api.get<Category[]>('/categories');
  return data;
};

export const fetchSources = async (): Promise<JobSource[]> => {
  const { data } = await api.get<JobSource[]>('/sources');
  return data;
};

export const fetchSavedJobs = async (): Promise<SavedJobItem[]> => {
  const { data } = await api.get<SavedJobItem[]>('/saved-jobs');
  return data;
};

export const saveJob = async (jobId: number): Promise<SavedJobItem> => {
  const { data } = await api.post<{ saved_job: SavedJobItem }>(`/saved-jobs/${jobId}`);
  return data.saved_job;
};

export const toggleSavedJobApplied = async (jobId: number): Promise<SavedJobItem> => {
  const { data } = await api.post<{ saved_job: SavedJobItem }>(`/saved-jobs/${jobId}/applied`);
  return data.saved_job;
};

export const removeSavedJob = async (jobId: number): Promise<void> => {
  await api.delete(`/saved-jobs/${jobId}`);
};
