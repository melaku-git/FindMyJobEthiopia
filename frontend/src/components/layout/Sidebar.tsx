import React from 'react';
import { NavLink } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Bell, Bookmark, Briefcase, Sparkles, User } from 'lucide-react';
import { fetchForYouJobs, fetchSavedJobs, getRecentVacancies } from '../../api/jobs';
import { useAuthStore } from '../../store/authStore';

export const Sidebar: React.FC = () => {
  const isAuthenticated = useAuthStore((s) => s.isAuthenticated);
  const user = useAuthStore((s) => s.user);

  const { data: savedJobs = [] } = useQuery({
    queryKey: ['saved-jobs'],
    queryFn: fetchSavedJobs,
    enabled: isAuthenticated,
  });

  const { data: recentForYouData } = useQuery({
    queryKey: ['for-you-recent'],
    queryFn: () => fetchForYouJobs({ per_page: 50 }),
    enabled: isAuthenticated,
    refetchInterval: 1000 * 60 * 5,
  });

  const recentCount = getRecentVacancies(recentForYouData?.data ?? []).length;

  const linkClass = ({ isActive }: { isActive: boolean }) =>
    `flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition-colors duration-150 ${
      isActive
        ? 'bg-brand-blue-light/80 text-brand-blue'
        : 'text-slate-600 hover:text-brand-blue hover:bg-slate-100/80'
    }`;

  const activeChannels = [
    user?.notify_email && 'Email',
    user?.notify_telegram && user?.telegram_chat_id && 'Telegram',
  ].filter(Boolean);

  return (
    <aside className="bg-white rounded-xl border border-slate-200 p-3 space-y-1 shadow-xs">
      <NavLink to="/for-you" className={linkClass}>
        <span className="flex items-center gap-2.5">
          <Sparkles className="w-4 h-4" /> For You
        </span>
        {recentCount > 0 && (
          <span className="text-[10px] font-bold bg-red-600 text-white px-1.5 py-0.5 rounded-full leading-none">
            {recentCount > 99 ? '99+' : recentCount}
          </span>
        )}
      </NavLink>
      <NavLink to="/jobs" className={linkClass}>
        <span className="flex items-center gap-2.5">
          <Briefcase className="w-4 h-4" /> Browse All Jobs
        </span>
      </NavLink>
      <NavLink to="/saved-jobs" className={linkClass}>
        <span className="flex items-center gap-2.5">
          <Bookmark className="w-4 h-4" /> Saved Jobs
        </span>
        {savedJobs.length > 0 && (
          <span className="text-xs font-semibold bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full">
            {savedJobs.length}
          </span>
        )}
      </NavLink>
      <NavLink to="/profile" className={linkClass} end>
        <span className="flex items-center gap-2.5">
          <User className="w-4 h-4" /> My Profile
        </span>
      </NavLink>
      <div className="pt-2 px-3.5 text-xs text-slate-400 flex items-center gap-1.5">
        <Bell className="w-3.5 h-3.5 text-brand-gold shrink-0" />
        <span>
          {activeChannels.length > 0
            ? `Alerts active: ${activeChannels.join(' & ')}`
            : 'Alerts paused — enable in profile'}
        </span>
      </div>
    </aside>
  );
};
