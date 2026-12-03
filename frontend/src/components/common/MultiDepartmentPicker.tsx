import React, { useMemo, useState } from 'react';
import { Check, ChevronDown, Search, X } from 'lucide-react';
import type { Category } from '../../types/category';

interface MultiDepartmentPickerProps {
  categories: Category[];
  fallbackNames?: string[];
  selected: string[];
  onChange: (next: string[]) => void;
  placeholder?: string;
}

export const MultiDepartmentPicker: React.FC<MultiDepartmentPickerProps> = ({
  categories,
  fallbackNames = [],
  selected,
  onChange,
  placeholder = 'Search and select one or more professions...',
}) => {
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState('');

  const options = useMemo(() => {
    if (categories.length > 0) {
      return categories.map((c) => ({
        name: c.name,
        keywords: c.keywords ?? [],
      }));
    }
    return fallbackNames.map((name) => ({ name, keywords: [] as string[] }));
  }, [categories, fallbackNames]);

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return options;

    return options
      .filter(
        (opt) =>
          opt.name.toLowerCase().includes(q) ||
          opt.keywords.some((kw) => kw.toLowerCase().includes(q))
      )
      .sort((a, b) => {
        const aStarts = a.name.toLowerCase().startsWith(q) ? 0 : 1;
        const bStarts = b.name.toLowerCase().startsWith(q) ? 0 : 1;
        return aStarts - bStarts || a.name.localeCompare(b.name);
      });
  }, [options, query]);

  const toggle = (name: string) => {
    if (selected.includes(name)) {
      onChange(selected.filter((item) => item !== name));
    } else {
      onChange([...selected, name]);
    }
  };

  return (
    <div className="relative">
      {selected.length > 0 && (
        <div className="flex flex-wrap gap-1.5 mb-2">
          {selected.map((dept) => (
            <span
              key={dept}
              className="inline-flex items-center gap-1 bg-brand-blue-light text-brand-blue text-xs font-medium px-2.5 py-1 rounded-md"
            >
              <span>{dept}</span>
              <button
                type="button"
                aria-label={`Remove ${dept}`}
                onClick={() => toggle(dept)}
                className="hover:text-brand-blue-dark rounded"
              >
                <X className="w-3.5 h-3.5" />
              </button>
            </span>
          ))}
        </div>
      )}

      <button
        type="button"
        onClick={() => setOpen((prev) => !prev)}
        className="w-full min-h-[42px] flex items-center justify-between gap-2 border border-slate-200 rounded-lg px-3.5 py-2 text-sm text-left bg-white focus:outline-none focus:ring-2 focus:ring-brand-blue"
      >
        <span className={selected.length > 0 ? 'text-slate-700' : 'text-slate-400'}>
          {selected.length > 0
            ? `${selected.length} profession${selected.length > 1 ? 's' : ''} selected — click to add/edit`
            : placeholder}
        </span>
        <ChevronDown className={`w-4 h-4 text-slate-400 transition-transform ${open ? 'rotate-180' : ''}`} />
      </button>

      {open && (
        <div className="mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg z-40 overflow-hidden">
          <div className="p-2 border-b border-slate-100 relative">
            <Search className="w-4 h-4 text-slate-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              type="text"
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder="Filter professions (e.g. Computer, Management, Economics)..."
              className="w-full pl-8 pr-3 py-1.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-blue"
            />
          </div>

          <div className="max-h-56 overflow-y-auto divide-y divide-slate-50">
            {filtered.length === 0 ? (
              <p className="p-3 text-xs text-slate-500 text-center">No matching professions</p>
            ) : (
              filtered.map((opt) => {
                const isSelected = selected.includes(opt.name);
                return (
                  <button
                    type="button"
                    key={opt.name}
                    onClick={() => toggle(opt.name)}
                    className={`w-full flex items-center justify-between gap-2 px-3.5 py-2 text-sm text-left hover:bg-slate-50 ${
                      isSelected ? 'bg-blue-50/50 text-brand-blue font-medium' : 'text-slate-700'
                    }`}
                  >
                    <span className="truncate">{opt.name}</span>
                    {isSelected && <Check className="w-4 h-4 text-brand-blue shrink-0" />}
                  </button>
                );
              })
            )}
          </div>

          <div className="px-3 py-2 bg-slate-50 border-t border-slate-100 flex items-center justify-between">
            <button
              type="button"
              onClick={() => onChange([])}
              className="text-xs text-slate-500 hover:text-slate-700"
            >
              Clear all
            </button>
            <button
              type="button"
              onClick={() => setOpen(false)}
              className="text-xs font-medium text-brand-blue hover:underline"
            >
              Done
            </button>
          </div>
        </div>
      )}
    </div>
  );
};
