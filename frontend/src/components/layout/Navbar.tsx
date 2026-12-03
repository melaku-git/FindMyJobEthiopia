import React, { useEffect, useMemo, useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import {
  Bell,
  Bookmark,
  Briefcase,
  Home,
  LogIn,
  LogOut,
  Menu,
  Sparkles,
  User,
  X,
} from 'lucide-react';
import { fetchForYouJobs, fetchSavedJobs, getRecentVacancies } from '../../api/jobs';
import { RecentVacanciesPopup } from '../jobs/RecentVacanciesPopup';
import { useAuthStore } from '../../store/authStore';

export const Navbar: React.FC = () => {
  const { isAuthenticated, user, logout } = useAuthStore();
  const navigate = useNavigate();
  const [menuOpen, setMenuOpen] = useState(false);
  const [recentOpen, setRecentOpen] = useState(false);
  const popupRef = useRef<HTMLDivElement>(null);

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

  const recentJobs = useMemo(
    () => getRecentVacancies(recentForYouData?.data ?? []),
    [recentForYouData]
  );

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (popupRef.current && !popupRef.current.contains(event.target as Node)) {
        setRecentOpen(false);
      }
    };
    document.addEventListener('mousedown', handleClickOutside);
    return () => document.removeEventListener('mousedown', handleClickOutside);
  }, []);

  const handleLogout = () => {
    logout();
    navigate('/');
    setMenuOpen(false);
  };

  return (
    <nav className="bg-white border-b border-slate-200/80 sticky top-0 z-50">
      <div className="max-w-6xl mx-auto px-4">
        <div className="flex items-center justify-between h-14">
          <div className="flex items-center gap-3 min-w-0">
            {isAuthenticated && user && (
              <span className="text-xs text-slate-500 font-medium border-r border-slate-200 pr-3 truncate max-w-[140px] sm:max-w-xs">
                Hi, {user.name}
              </span>
            )}
            <Link to="/" className="flex items-center gap-2 font-bold text-base sm:text-lg tracking-tight shrink-0">
              <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-6 h-6" />
              <span className="text-slate-900">
                FindMyJob <span className="text-brand-blue">Ethiopia</span>
              </span>
            </Link>
          </div>

          <div className="hidden md:flex items-center gap-6">
            <Link to="/" className="text-sm text-slate-600 hover:text-brand-blue font-medium">
              Home
            </Link>

            <div className="relative flex items-center gap-1.5" ref={popupRef}>
              <Link to="/for-you" className="text-sm text-slate-600 hover:text-brand-blue font-medium">
                For You
              </Link>
              {isAuthenticated && recentJobs.length > 0 && (
                <button
                  type="button"
                  onClick={() => setRecentOpen((prev) => !prev)}
                  aria-label="View recently released vacancies"
                  title="Recently released vacancies"
                  className="inline-flex items-center justify-center bg-red-600 hover:bg-red-700 text-white text-[10px] font-bold leading-none px-1.5 py-0.5 rounded-full transition-colors cursor-pointer"
                >
                  {recentJobs.length > 99 ? '99+' : recentJobs.length}
                </button>
              )}

              {recentOpen && recentJobs.length > 0 && (
                <RecentVacanciesPopup
                  jobs={recentJobs}
                  onClose={() => setRecentOpen(false)}
                  onSelectJob={() => setRecentOpen(false)}
                  footerLinkTo="/for-you"
                  footerLinkLabel="Open For You feed"
                  className="absolute left-0 top-full mt-2 z-50"
                />
              )}
            </div>

            <Link to="/jobs" className="text-sm text-slate-600 hover:text-brand-blue font-medium">
              Browse Jobs
            </Link>
            {isAuthenticated ? (
              <>
                <Link to="/saved-jobs" className="text-sm text-slate-600 hover:text-brand-blue font-medium inline-flex items-center gap-1.5">
                  <span>Saved Jobs</span>
                  {savedJobs.length > 0 && (
                    <span className="text-[11px] font-semibold bg-brand-blue-light text-brand-blue px-1.5 py-0.5 rounded-full">
                      {savedJobs.length}
                    </span>
                  )}
                </Link>
                <Link to="/profile" className="text-sm text-slate-600 hover:text-brand-blue font-medium">
                  My Profile
                </Link>
                <button
                  type="button"
                  onClick={handleLogout}
                  className="text-sm text-red-600 hover:text-red-700 font-medium"
                >
                  Logout
                </button>
              </>
            ) : (
              <>
                <Link to="/login" className="text-sm text-slate-600 hover:text-brand-blue font-medium">
                  Sign In
                </Link>
                <Link
                  to="/register"
                  className="bg-brand-blue text-white text-sm font-medium px-3.5 py-2 rounded-lg hover:bg-brand-blue-dark transition-colors"
                >
                  Get Alerts
                </Link>
              </>
            )}
          </div>

          <button
            type="button"
            aria-label="Toggle navigation menu"
            onClick={() => setMenuOpen(!menuOpen)}
            className="md:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100"
          >
            {menuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
          </button>
        </div>

        {menuOpen && (
          <div className="md:hidden border-t border-slate-100 py-2.5 space-y-1">
            <Link
              to="/"
              onClick={() => setMenuOpen(false)}
              className="flex items-center gap-2.5 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 rounded-lg font-medium"
            >
              <Home className="w-4 h-4 text-slate-400" /> Home
            </Link>
            <Link
              to="/for-you"
              onClick={() => setMenuOpen(false)}
              className="flex items-center justify-between px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 rounded-lg font-medium"
            >
              <span className="flex items-center gap-2.5">
                <Sparkles className="w-4 h-4 text-slate-400" /> For You
              </span>
              {isAuthenticated && recentJobs.length > 0 && (
                <span className="text-[10px] font-bold bg-red-600 text-white px-1.5 py-0.5 rounded-full leading-none">
                  {recentJobs.length > 99 ? '99+' : recentJobs.length}
                </span>
              )}
            </Link>
            <Link
              to="/jobs"
              onClick={() => setMenuOpen(false)}
              className="flex items-center gap-2.5 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 rounded-lg font-medium"
            >
              <Briefcase className="w-4 h-4 text-slate-400" /> Browse Jobs
            </Link>
            {isAuthenticated ? (
              <>
                <Link
                  to="/saved-jobs"
                  onClick={() => setMenuOpen(false)}
                  className="flex items-center justify-between px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 rounded-lg font-medium"
                >
                  <span className="flex items-center gap-2.5">
                    <Bookmark className="w-4 h-4 text-slate-400" /> Saved Jobs
                  </span>
                  {savedJobs.length > 0 && (
                    <span className="text-xs font-semibold bg-brand-blue-light text-brand-blue px-2 py-0.5 rounded-full">
                      {savedJobs.length}
                    </span>
                  )}
                </Link>
                <Link
                  to="/profile"
                  onClick={() => setMenuOpen(false)}
                  className="flex items-center gap-2.5 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 rounded-lg font-medium"
                >
                  <User className="w-4 h-4 text-slate-400" /> My Profile
                </Link>
                <button
                  type="button"
                  onClick={handleLogout}
                  className="flex items-center gap-2.5 w-full text-left px-3 py-2 text-sm text-red-600 hover:bg-red-50 rounded-lg font-medium"
                >
                  <LogOut className="w-4 h-4" /> Logout
                </button>
              </>
            ) : (
              <>
                <Link
                  to="/login"
                  onClick={() => setMenuOpen(false)}
                  className="flex items-center gap-2.5 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 rounded-lg font-medium"
                >
                  <LogIn className="w-4 h-4 text-slate-400" /> Sign In
                </Link>
                <Link
                  to="/register"
                  onClick={() => setMenuOpen(false)}
                  className="flex items-center justify-center gap-2 mx-3 mt-2 bg-brand-blue text-white text-sm font-medium px-4 py-2.5 rounded-lg hover:bg-brand-blue-dark"
                >
                  <Bell className="w-4 h-4" /> Get Alerts
                </Link>
              </>
            )}
          </div>
        )}
      </div>
    </nav>
  );
};
