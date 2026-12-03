import type { Category } from './category';

export interface Organization {
  id: number;
  name: string;
  slug: string;
  logo_url: string | null;
  website: string | null;
  type: 'NGO' | 'UN' | 'Government' | 'Private' | 'International';
}

export interface JobSource {
  id: number;
  name: string;
  slug: string;
  base_url: string;
  type: string;
  default_sector: string;
  default_location: string;
  last_scraped_at: string | null;
  last_scraped_count: number;
  jobs_count?: number;
}

export interface Job {
  id: number;
  external_id: string | null;
  title: string;
  organization_name: string;
  organization?: Organization | null;
  job_source?: Pick<JobSource, 'id' | 'name' | 'slug' | 'base_url'> | null;
  category: Category | null;
  location: string | null;
  sector: 'NGO' | 'UN' | 'Government' | 'Private' | 'International' | null;
  job_type: string;
  qualification_required: string | null;
  experience_required: string | null;
  salary: string | null;
  deadline: string | null;
  posted_at: string | null;
  source_url: string;
  source: string;
  is_verified: boolean;
  view_count: number;
  description: string | null;
  requirements: string | null;
}

export interface JobFilters {
  category?: number;
  categories?: string;
  keywords?: string;
  sector?: string;
  source?: string;
  qualification?: string;
  experience?: string;
  location?: string;
  fresh_graduate?: boolean;
  search?: string;
  sort_by?: string;
  sort_dir?: 'asc' | 'desc';
  page?: number;
  per_page?: number;
}

export interface PaginatedJobs {
  data: Job[];
  current_page: number;
  last_page: number;
  total: number;
  per_page: number;
}

export interface SavedJobItem {
  id: number;
  user_id: number;
  job_id: number;
  applied_at?: string | null;
  reminder_sent_at?: string | null;
  created_at: string;
  job: Job;
}

export interface NotificationLogItem {
  id: number;
  user_id: number;
  job_id: number;
  channel: 'email' | 'telegram';
  sent_at: string;
  job: Job;
}

export type { Category };
