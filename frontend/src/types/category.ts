export interface Category {
  id: number;
  name: string;
  slug: string;
  keywords?: string[];
  icon: string | null;
  color: string | null;
  jobs_count?: number;
}
