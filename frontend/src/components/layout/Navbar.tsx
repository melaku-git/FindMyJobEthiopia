import React, { useState } from 'react';
import { Link, NavLink } from 'react-router-dom';
import { Bookmark, LayoutDashboard, LogOut, Menu, X } from 'lucide-react';
import { useAuth } from '../../hooks/useAuth';

export const Navbar: React.FC = () => {
  const { user, isAuthenticated, logout } = useAuth();
  const [mobileOpen, setMobileOpen] = useState(false);

  const navLinkClass = ({ isActive }: { isActive: boolean }) =>
    `text-sm font-medium transition-colors ${
      isActive ? 'text-brand-blue' : 'text-gray-600 hover:text-brand-blue'
    }`;

  return (
    <header className="bg-white border-b border-gray-100 sticky top-0 z-40">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
        <Link to="/" className="flex items-center gap-2.5">
          <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-8 h-8" />
          <div>
            <span className="font-bold text-gray-900 text-lg tracking-tight">
              FindMyJob <span className="text-brand-blue">Ethiopia</span>
            </span>
          </div>
        </Link>

        <nav className="hidden md:flex items-center gap-6">
          <NavLink to="/" className={navLinkClass} end>
            Home
          </NavLink>
          <NavLink to="/jobs" className={navLinkClass}>
            Browse Jobs
          </NavLink>
          {isAuthenticated && (
            <>
              <NavLink to="/saved-jobs" className={navLinkClass}>
                <span className="inline-flex items-center gap-1">
                  <Bookmark className="w-4 h-4" /> Saved
                </span>
              </NavLink>
              <NavLink to="/dashboard" className={navLinkClass}>
                <span className="inline-flex items-center gap-1">
                  <LayoutDashboard className="w-4 h-4" /> Dashboard
                </span>
              </NavLink>
            </>
          )}
        </nav>

        <div className="hidden md:flex items-center gap-3">
          {isAuthenticated ? (
            <>
              <span className="text-sm text-gray-600">Hi, {user?.name}</span>
              <button
                type="button"
                onClick={logout}
                className="inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-red-600 px-3 py-1.5 rounded-lg border border-gray-200 hover:border-red-200 transition-colors"
              >
                <LogOut className="w-4 h-4" /> Logout
              </button>
            </>
          ) : (
            <>
              <Link
                to="/login"
                className="text-sm font-medium text-gray-700 hover:text-brand-blue px-3 py-2"
              >
                Sign In
              </Link>
              <Link
                to="/register"
                className="text-sm font-medium bg-brand-blue hover:bg-brand-blue-dark text-white px-4 py-2 rounded-lg transition-colors"
              >
                Get Alerts
              </Link>
            </>
          )}
        </div>

        <button
          type="button"
          className="md:hidden p-2 rounded-lg text-gray-600 hover:bg-gray-100"
          onClick={() => setMobileOpen((prev) => !prev)}
          aria-label="Toggle Menu"
        >
          {mobileOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
        </button>
      </div>

      {mobileOpen && (
        <div className="md:hidden border-t border-gray-100 bg-white px-4 py-4 space-y-3">
          <Link to="/" onClick={() => setMobileOpen(false)} className="block text-sm font-medium text-gray-700">
            Home
          </Link>
          <Link to="/jobs" onClick={() => setMobileOpen(false)} className="block text-sm font-medium text-gray-700">
            Browse Jobs
          </Link>
          {isAuthenticated ? (
            <>
              <Link
                to="/saved-jobs"
                onClick={() => setMobileOpen(false)}
                className="block text-sm font-medium text-gray-700"
              >
                Saved Jobs
              </Link>
              <Link
                to="/dashboard"
                onClick={() => setMobileOpen(false)}
                className="block text-sm font-medium text-gray-700"
              >
                Dashboard
              </Link>
              <button
                type="button"
                onClick={() => {
                  setMobileOpen(false);
                  logout();
                }}
                className="block w-full text-left text-sm font-medium text-red-600"
              >
                Logout
              </button>
            </>
          ) : (
            <div className="pt-2 flex gap-3">
              <Link
                to="/login"
                onClick={() => setMobileOpen(false)}
                className="flex-1 text-center text-sm font-medium border border-gray-200 rounded-lg py-2"
              >
                Sign In
              </Link>
              <Link
                to="/register"
                onClick={() => setMobileOpen(false)}
                className="flex-1 text-center text-sm font-medium bg-brand-blue text-white rounded-lg py-2"
              >
                Get Alerts
              </Link>
            </div>
          )}
        </div>
      )}
    </header>
  );
};
