import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuthStore } from '../store/authStore';
import { useCategories } from '../hooks/useJobs';
import api from '../api/axios';

const FALLBACK_DEPARTMENTS = [
  'Accounting & Finance',
  'Agriculture & Agronomy',
  'Architecture & Urban Planning',
  'Banking & Insurance',
  'Business Administration & Management',
  'Chemical Engineering',
  'Civil Engineering',
  'Computer Science & IT',
  'Economics',
  'Education & Training',
  'Electrical & Electronics Engineering',
  'Human Resources',
  'Law & Legal',
  'Logistics, Procurement & Supply Chain',
  'Marketing & Sales',
  'Mechanical Engineering',
  'Medicine & Clinical Services',
  'Nursing & Midwifery',
  'Pharmacy & Medical Laboratory',
  'Public Health',
  'Social Science & Humanitarian',
  'Software Engineering',
  'Other',
];

const QUALIFICATIONS = ['Certificate', 'Diploma', "Bachelor's Degree", "Master's Degree", 'PhD'];
const EXPERIENCE_LEVELS = ['Fresh Graduate', '0–2 years', '2–5 years', '5+ years'];

export const RegisterPage: React.FC = () => {
  const navigate = useNavigate();
  const { setAuth } = useAuthStore();
  const { data: categories = [] } = useCategories();
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [form, setForm] = useState({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    department: '',
    qualification: '',
    experience_level: '',
  });

  const departmentOptions =
    categories.length > 0 ? categories.map((c) => c.name) : FALLBACK_DEPARTMENTS;

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError('');
    try {
      const { data } = await api.post('/register', form);
      setAuth(data.user, data.token);
      navigate('/dashboard');
    } catch (err: unknown) {
      const axiosErr = err as {
        response?: { data?: { message?: string; errors?: Record<string, string[]> } };
      };
      const firstFieldError = axiosErr.response?.data?.errors
        ? Object.values(axiosErr.response.data.errors).flat()[0]
        : null;
      setError(firstFieldError ?? axiosErr.response?.data?.message ?? 'Registration failed. Try again.');
    } finally {
      setLoading(false);
    }
  };

  const set = (k: string, v: string) => setForm((f) => ({ ...f, [k]: v }));

  return (
    <div className="min-h-screen bg-gray-50 flex items-center justify-center px-4 py-8">
      <div className="w-full max-w-md">
        <div className="text-center mb-6">
          <img src="/logo.svg" alt="FindMyJob Ethiopia" className="w-12 h-12 mx-auto" />
          <h1 className="text-2xl font-bold text-gray-900 mt-2">Create your account</h1>
          <p className="text-gray-500 text-sm mt-1">Get personalized job alerts for free</p>
        </div>

        <div className="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8">
          {error && (
            <div className="bg-red-50 text-red-700 text-sm rounded-lg px-4 py-3 mb-4">{error}</div>
          )}

          <form onSubmit={handleSubmit} className="space-y-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
              <input
                value={form.name}
                onChange={(e) => set('name', e.target.value)}
                required
                placeholder="Melkamu Derso"
                className="w-full min-h-[44px] border border-gray-200 rounded-xl px-4 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Email</label>
              <input
                type="email"
                value={form.email}
                onChange={(e) => set('email', e.target.value)}
                required
                placeholder="you@example.com"
                className="w-full min-h-[44px] border border-gray-200 rounded-xl px-4 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Department</label>
              <select
                value={form.department}
                onChange={(e) => set('department', e.target.value)}
                className="w-full min-h-[44px] border border-gray-200 rounded-xl px-4 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
              >
                <option value="">Select your department</option>
                {departmentOptions.map((d) => (
                  <option key={d} value={d}>
                    {d}
                  </option>
                ))}
              </select>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Qualification</label>
                <select
                  value={form.qualification}
                  onChange={(e) => set('qualification', e.target.value)}
                  className="w-full min-h-[44px] border border-gray-200 rounded-xl px-3 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                >
                  <option value="">Select</option>
                  {QUALIFICATIONS.map((q) => (
                    <option key={q} value={q}>
                      {q}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Experience</label>
                <select
                  value={form.experience_level}
                  onChange={(e) => set('experience_level', e.target.value)}
                  className="w-full min-h-[44px] border border-gray-200 rounded-xl px-3 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                >
                  <option value="">Select</option>
                  {EXPERIENCE_LEVELS.map((ex) => (
                    <option key={ex} value={ex}>
                      {ex}
                    </option>
                  ))}
                </select>
              </div>
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Password</label>
              <input
                type="password"
                value={form.password}
                onChange={(e) => set('password', e.target.value)}
                required
                minLength={8}
                placeholder="Min 8 characters"
                className="w-full min-h-[44px] border border-gray-200 rounded-xl px-4 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
              <input
                type="password"
                value={form.password_confirmation}
                onChange={(e) => set('password_confirmation', e.target.value)}
                required
                minLength={8}
                className="w-full min-h-[44px] border border-gray-200 rounded-xl px-4 py-2.5 text-base sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
              />
            </div>

            <button
              type="submit"
              disabled={loading}
              className="w-full min-h-[44px] bg-brand-blue hover:bg-brand-blue-dark text-white font-semibold py-3 rounded-xl transition-colors disabled:opacity-60"
            >
              {loading ? 'Creating account...' : 'Create Account'}
            </button>
          </form>

          <p className="text-center text-sm text-gray-500 mt-5">
            Already have an account?{' '}
            <Link to="/login" className="text-brand-blue font-medium hover:underline">
              Sign in
            </Link>
          </p>
        </div>
      </div>
    </div>
  );
};
