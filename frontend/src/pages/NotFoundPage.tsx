import React from 'react';
import { Link } from 'react-router-dom';

export const NotFoundPage: React.FC = () => {
  return (
    <div className="max-w-xl mx-auto px-4 py-20 text-center">
      <p className="text-6xl font-extrabold text-brand-blue">404</p>
      <h1 className="mt-4 text-2xl font-bold text-gray-900">Page not found</h1>
      <p className="mt-2 text-gray-500 text-sm">
        The page you are looking for does not exist or has been moved.
      </p>
      <Link
        to="/"
        className="mt-6 inline-block bg-brand-blue hover:bg-brand-blue-dark text-white px-6 py-2.5 rounded-xl text-sm font-semibold transition-colors"
      >
        Back to Home
      </Link>
    </div>
  );
};
