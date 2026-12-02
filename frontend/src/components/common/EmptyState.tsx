import React from 'react';

interface EmptyStateProps {
  icon?: string;
  title: string;
  description?: string;
  action?: React.ReactNode;
}

export const EmptyState: React.FC<EmptyStateProps> = ({
  icon = '🔍',
  title,
  description,
  action,
}) => {
  return (
    <div className="bg-white rounded-xl border border-gray-100 text-center py-16 px-6">
      <p className="text-4xl mb-3">{icon}</p>
      <p className="font-semibold text-gray-900 text-lg">{title}</p>
      {description && <p className="text-sm text-gray-500 mt-1">{description}</p>}
      {action && <div className="mt-5">{action}</div>}
    </div>
  );
};
