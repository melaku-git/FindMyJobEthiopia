import React, { useMemo, useState } from 'react';
import { Check, ChevronDown, Plus, Search, X } from 'lucide-react';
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
  placeholder = 'Select or type any profession (e.g. Computer Science, Management)...',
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

  const trimmedQuery = query.trim();
  const exactInOptions = options.some(
    (opt) => opt.name.toLowerCase() === trimmedQuery.toLowerCase()
  );
  const alreadySelected = selected.some(
    (s) => s.toLowerCase() === trimmedQuery.toLowerCase()
  );
  const canAddCustom = trimmedQuery.length >= 2 && !exactInOptions && !alreadySelected;

  const addCustom = () => {
    if (!trimmedQuery) return;
    if (!alreadySelected) {
      onChange([...selected, trimmedQuery]);
    }
    setQuery('');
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
            ? `${selected.length} profession${selected.length > 1 ? 's' : ''} selected — click to add or type custom`
            : placeholder}
        </span>
        <ChevronDown className={`w-4 h-4 text-slate-400 transition-transform ${open ? 'rotate-180' : ''}`} />
      </button>

      {open && (
        <div className="mt-1.5 bg-white border border-slate-200 rounded-xl shadow-lg z-40 overflow-hidden">
          <div className="p-2 border-b border-slate-100 flex items-center gap-2">
            <div className="relative flex-1">
              <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                type="text"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                onKeyDown={(e) => {
                  if (e.key === 'Enter') {
                    e.preventDefault();
                    if (canAddCustom) {
                      addCustom();
                    } else if (filtered.length > 0) {
                      toggle(filtered[0].name);
                      setQuery('');
                    }
                  }
                }}
                placeholder="Type to search or add a custom profession..."
                className="w-full pl-9 pr-3 py-1.5 text-sm border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-blue"
              />
            </div>
            {canAddCustom && (
              <button
                type="button"
                onClick={addCustom}
                className="inline-flex items-center gap-1 bg-brand-blue hover:bg-brand-blue-dark text-white text-xs font-medium px-3 py-2 rounded-lg shrink-0"
              >
                <Plus className="w-3.5 h-3.5" /> Add
              </button>
            )}
          </div>

          <div className="max-h-56 overflow-y-auto divide-y divide-slate-50">
            {canAddCustom && (
              <button
                type="button"
                onClick={addCustom}
                className="w-full flex items-center gap-2 px-3.5 py-2.5 text-sm text-left text-brand-blue bg-blue-50/40 hover:bg-blue-50 font-medium"
              >
                <Plus className="w-4 h-4 shrink-0" />
                <span>Add custom profession: &ldquo;{trimmedQuery}&rdquo;</span>
              </button>
            )}

            {filtered.length === 0 && !canAddCustom ? (
              <p className="p-3 text-xs text-slate-500 text-center">
                Type at least 2 characters to add a custom profession.
              </p>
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
