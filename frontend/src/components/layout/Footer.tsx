import React from 'react';
import { Link } from 'react-router-dom';
import { useSources } from '../../hooks/useJobs';

export const Footer: React.FC = () => {
  const { data: sources = [], isLoading } = useSources();

  return (
    <footer className="bg-gray-900 text-gray-400 py-10 px-4 mt-auto">
      <div className="max-w-6xl mx-auto">
        <div className="grid grid-cols-2 md:grid-cols-4 gap-8 mb-8">
          <div className="col-span-2 md:col-span-1">
            <div className="flex items-center gap-2 text-white font-bold text-lg mb-2">
              <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-6 h-6" />
              <span>FindMyJob Ethiopia</span>
            </div>
            <p className="text-sm">Every opportunity. One platform. Personalized for you.</p>
          </div>
          <div>
            <h4 className="text-white font-semibold mb-3 text-sm">Browse Jobs</h4>
            <ul className="space-y-2 text-sm">
              <li><Link to="/jobs?sector=NGO" className="hover:text-white">NGO Jobs</Link></li>
              <li><Link to="/jobs?sector=UN" className="hover:text-white">UN Jobs</Link></li>
              <li><Link to="/jobs?sector=Private" className="hover:text-white">Private Sector</Link></li>
              <li><Link to="/jobs?sector=International" className="hover:text-white">International Jobs</Link></li>
              <li><Link to="/jobs?fresh_graduate=true" className="hover:text-white">Fresh Graduate</Link></li>
            </ul>
          </div>
          <div>
            <h4 className="text-white font-semibold mb-3 text-sm">Account</h4>
            <ul className="space-y-2 text-sm">
              <li><Link to="/register" className="hover:text-white">Create Account</Link></li>
              <li><Link to="/login" className="hover:text-white">Sign In</Link></li>
              <li><Link to="/dashboard" className="hover:text-white">Dashboard</Link></li>
              <li><Link to="/saved-jobs" className="hover:text-white">Saved Jobs</Link></li>
            </ul>
          </div>
          <div>
            <h4 className="text-white font-semibold mb-3 text-sm">
              Sources {sources.length > 0 ? `(${sources.length})` : ''}
            </h4>
            {isLoading ? (
              <p className="text-xs text-gray-500">Loading active sources...</p>
            ) : sources.length === 0 ? (
              <p className="text-xs text-gray-500">No active sources configured.</p>
            ) : (
              <ul className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-1 lg:grid-cols-2 gap-x-4 gap-y-2 text-sm">
                {sources.map((source) => (
                  <li key={source.id}>
                    <a
                      href={source.base_url}
                      target="_blank"
                      rel="noreferrer"
                      className="hover:text-white transition-colors"
                    >
                      {source.name}
                    </a>
                  </li>
                ))}
              </ul>
            )}
          </div>
        </div>
        <div className="border-t border-gray-800 pt-6 text-xs text-center">
          © {new Date().getFullYear()} FindMyJob Ethiopia. All vacancies link to official original sources.
        </div>
      </div>
    </footer>
  );
};
