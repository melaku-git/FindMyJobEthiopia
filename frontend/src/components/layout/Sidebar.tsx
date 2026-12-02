import React from 'react';
import { NavLink } from 'react-router-dom';
import { Bell, Bookmark, Briefcase, User } from 'lucide-react';

export const Sidebar: React.FC = () => {
  const linkClass = ({ isActive }: { isActive: boolean }) =>
    `flex items-center gap-2.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition-colors ${
      isActive
        ? 'bg-brand-blue-light text-brand-blue'
        : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'
    }`;

  return (
    <aside className="bg-white rounded-xl border border-gray-100 p-3 space-y-1 shadow-sm">
      <NavLink to="/dashboard" className={linkClass} end>
        <User className="w-4 h-4" /> Profile &amp; Preferences
      </NavLink>
      <NavLink to="/saved-jobs" className={linkClass}>
        <Bookmark className="w-4 h-4" /> Saved Jobs
      </NavLink>
      <NavLink to="/jobs" className={linkClass}>
        <Briefcase className="w-4 h-4" /> Browse All Jobs
      </NavLink>
      <div className="pt-2 px-3.5 text-xs text-gray-400 flex items-center gap-1.5">
        <Bell className="w-3.5 h-3.5 text-brand-gold" /> Alerts active via Email &amp; Telegram
      </div>
    </aside>
  );
};
