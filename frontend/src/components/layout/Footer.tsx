import React from 'react';
import { Link } from 'react-router-dom';

export const Footer: React.FC = () => (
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
            <li><Link to="/jobs?sector=Government" className="hover:text-white">Government Jobs</Link></li>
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
          <h4 className="text-white font-semibold mb-3 text-sm">Sources</h4>
          <ul className="space-y-2 text-sm">
            <li><a href="https://reliefweb.int" target="_blank" rel="noreferrer" className="hover:text-white">ReliefWeb</a></li>
            <li><a href="https://ethiojobs.net" target="_blank" rel="noreferrer" className="hover:text-white">Ethiojobs</a></li>
            <li><a href="https://unjobs.org" target="_blank" rel="noreferrer" className="hover:text-white">UN Jobs</a></li>
          </ul>
        </div>
      </div>
      <div className="border-t border-gray-800 pt-6 text-xs text-center">
        © {new Date().getFullYear()} FindMyJob Ethiopia. All vacancies link to official original sources.
      </div>
    </div>
  </footer>
);
