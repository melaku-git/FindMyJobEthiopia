import React from 'react';
import { Link } from 'react-router-dom';

export const Footer: React.FC = () => {
  return (
    <footer className="bg-white border-t border-gray-100 mt-16">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 py-10">
        <div className="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
          <div className="flex items-center gap-3">
            <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-8 h-8" />
            <div>
              <p className="font-bold text-gray-900">FindMyJob Ethiopia</p>
              <p className="text-xs text-gray-500">
                Every opportunity. One platform. Personalized for you.
              </p>
            </div>
          </div>

          <div className="flex flex-wrap gap-6 text-sm text-gray-600">
            <Link to="/jobs" className="hover:text-brand-blue">
              Browse Vacancies
            </Link>
            <Link to="/register" className="hover:text-brand-blue">
              Job Alerts
            </Link>
            <Link to="/dashboard" className="hover:text-brand-blue">
              Dashboard
            </Link>
          </div>
        </div>

        <div className="mt-8 pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between text-xs text-gray-400 gap-2">
          <p>&copy; {new Date().getFullYear()} FindMyJob Ethiopia. Aggregating ReliefWeb, Ethiojobs & UN Jobs.</p>
          <p>Built for Ethiopian graduates &amp; professionals</p>
        </div>
      </div>
    </footer>
  );
};
