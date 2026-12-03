import React from 'react';
import { Link } from 'react-router-dom';

export const Footer: React.FC = () => {
  return (
    <footer className="bg-slate-900 text-slate-400 py-5 px-4 mt-auto border-t border-slate-800">
      <div className="max-w-6xl mx-auto">
        <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-800">
          <div className="flex items-center gap-2">
            <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-5 h-5" />
            <span className="text-white font-semibold text-sm tracking-tight">
              FindMyJob Ethiopia
            </span>
          </div>

          <nav
            aria-label="Footer navigation"
            className="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs sm:text-sm"
          >
            <Link to="/jobs" className="hover:text-white transition-colors">
              All Jobs
            </Link>
            <Link to="/jobs?sector=NGO" className="hover:text-white transition-colors">
              NGO
            </Link>
            <Link to="/jobs?sector=UN" className="hover:text-white transition-colors">
              UN
            </Link>
            <Link to="/jobs?fresh_graduate=true" className="hover:text-white transition-colors">
              Fresh Graduate
            </Link>
            <Link to="/login" className="hover:text-white transition-colors">
              Sign In
            </Link>
            <Link to="/register" className="text-slate-200 hover:text-white font-medium transition-colors">
              Get Alerts
            </Link>
          </nav>
        </div>

        <div className="pt-3 text-[11px] sm:text-xs text-slate-500 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
          <span>© {new Date().getFullYear()} FindMyJob Ethiopia</span>
          <span>Every opportunity. One platform.</span>
        </div>
      </div>
    </footer>
  );
};
