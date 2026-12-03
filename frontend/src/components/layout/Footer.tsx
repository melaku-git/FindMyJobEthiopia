import React from 'react';

export const Footer: React.FC = () => {
  return (
    <footer className="bg-slate-900 text-slate-400 py-5 px-4 mt-auto border-t border-slate-800">
      <div className="max-w-6xl mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div className="flex items-center gap-2">
          <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-5 h-5" />
          <span className="text-white font-semibold text-sm tracking-tight">
            FindMyJob Ethiopia
          </span>
        </div>

        <div className="text-xs text-slate-400 flex flex-wrap items-center gap-3">
          <span>Every opportunity. One platform.</span>
          <span className="text-slate-600">•</span>
          <span>© {new Date().getFullYear()} FindMyJob Ethiopia</span>
        </div>
      </div>
    </footer>
  );
};
