import { create } from 'zustand';
import type { JobFilters } from '../types/job';

interface JobStoreState {
  filters: JobFilters;
  setFilters: (filters: JobFilters) => void;
  resetFilters: () => void;
}

export const useJobStore = create<JobStoreState>((set) => ({
  filters: {},
  setFilters: (filters) => set({ filters }),
  resetFilters: () => set({ filters: {} }),
}));
