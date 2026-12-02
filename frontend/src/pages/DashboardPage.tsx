import React, { useEffect, useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Bell, CheckCircle2, Send } from 'lucide-react';
import { Sidebar } from '../components/layout/Sidebar';
import { JobCard } from '../components/jobs/JobCard';
import { useAuth } from '../hooks/useAuth';
import { useCategories, useJobs } from '../hooks/useJobs';
import { fetchNotifications, fetchProfile } from '../api/auth';

const QUALIFICATIONS = ['Certificate', 'Diploma', "Bachelor's Degree", "Master's Degree", 'PhD'];
const EXPERIENCE_LEVELS = ['Fresh Graduate', '0–2 years', '2–5 years', '5+ years'];

export const DashboardPage: React.FC = () => {
  const { user, updateProfileMutation } = useAuth();
  const { data: categories = [] } = useCategories();

  const { data: profile } = useQuery({
    queryKey: ['profile'],
    queryFn: fetchProfile,
  });

  const { data: notifications = [] } = useQuery({
    queryKey: ['notifications'],
    queryFn: fetchNotifications,
  });

  const activeUser = profile ?? user;
  const matchedCategory = categories.find((c) => c.name === activeUser?.department || c.slug === activeUser?.department);

  const { data: recommendedJobs } = useJobs({
    category: matchedCategory?.id,
    per_page: 4,
  });

  const [form, setForm] = useState({
    name: activeUser?.name ?? '',
    phone: activeUser?.phone ?? '',
    telegram_chat_id: activeUser?.telegram_chat_id ?? '',
    department: activeUser?.department ?? '',
    qualification: activeUser?.qualification ?? '',
    experience_level: activeUser?.experience_level ?? '',
    preferred_location: activeUser?.preferred_location ?? '',
    notify_email: activeUser?.notify_email ?? true,
    notify_telegram: activeUser?.notify_telegram ?? false,
  });

  const [savedBanner, setSavedBanner] = useState(false);

  useEffect(() => {
    if (activeUser) {
      setForm({
        name: activeUser.name ?? '',
        phone: activeUser.phone ?? '',
        telegram_chat_id: activeUser.telegram_chat_id ?? '',
        department: activeUser.department ?? '',
        qualification: activeUser.qualification ?? '',
        experience_level: activeUser.experience_level ?? '',
        preferred_location: activeUser.preferred_location ?? '',
        notify_email: activeUser.notify_email ?? true,
        notify_telegram: activeUser.notify_telegram ?? false,
      });
    }
  }, [activeUser]);

  const handleSave = (e: React.FormEvent) => {
    e.preventDefault();
    setSavedBanner(false);
    updateProfileMutation.mutate(form, {
      onSuccess: () => setSavedBanner(true),
    });
  };

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 py-8">
      <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div className="lg:col-span-1">
          <Sidebar />
        </div>

        <div className="lg:col-span-3 space-y-8">
          {/* Profile & Notification Settings */}
          <form
            onSubmit={handleSave}
            className="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5"
          >
            <div className="flex items-center justify-between">
              <div>
                <h1 className="text-xl font-bold text-gray-900">Profile &amp; Alert Preferences</h1>
                <p className="text-sm text-gray-500">
                  Customize your department and notification channels
                </p>
              </div>
              {savedBanner && (
                <span className="inline-flex items-center gap-1.5 text-sm text-green-700 bg-green-50 px-3 py-1 rounded-full">
                  <CheckCircle2 className="w-4 h-4" /> Saved
                </span>
              )}
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                <input
                  type="text"
                  required
                  value={form.name}
                  onChange={(e) => setForm({ ...form, name: e.target.value })}
                  className="w-full border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                <input
                  type="text"
                  value={form.phone}
                  onChange={(e) => setForm({ ...form, phone: e.target.value })}
                  placeholder="+251 9..."
                  className="w-full border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Department</label>
                <select
                  value={form.department}
                  onChange={(e) => setForm({ ...form, department: e.target.value })}
                  className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                >
                  <option value="">All Departments</option>
                  {categories.map((cat) => (
                    <option key={cat.id} value={cat.name}>
                      {cat.name}
                    </option>
                  ))}
                </select>
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Qualification</label>
                <select
                  value={form.qualification}
                  onChange={(e) => setForm({ ...form, qualification: e.target.value })}
                  className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                >
                  <option value="">Any Qualification</option>
                  {QUALIFICATIONS.map((q) => (
                    <option key={q} value={q}>
                      {q}
                    </option>
                  ))}
                </select>
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Experience Level</label>
                <select
                  value={form.experience_level}
                  onChange={(e) => setForm({ ...form, experience_level: e.target.value })}
                  className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                >
                  <option value="">Any Experience</option>
                  {EXPERIENCE_LEVELS.map((exp) => (
                    <option key={exp} value={exp}>
                      {exp}
                    </option>
                  ))}
                </select>
              </div>

              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Preferred Location</label>
                <input
                  type="text"
                  value={form.preferred_location}
                  onChange={(e) => setForm({ ...form, preferred_location: e.target.value })}
                  placeholder="Addis Ababa"
                  className="w-full border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                />
              </div>
            </div>

            <div className="border-t border-gray-100 pt-4 space-y-3">
              <h2 className="text-sm font-semibold text-gray-900 flex items-center gap-2">
                <Send className="w-4 h-4 text-brand-blue" /> Notification Channels
              </h2>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">
                    Telegram Chat ID
                  </label>
                  <input
                    type="text"
                    value={form.telegram_chat_id}
                    onChange={(e) => setForm({ ...form, telegram_chat_id: e.target.value })}
                    placeholder="e.g. 123456789"
                    className="w-full border border-gray-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                  />
                </div>

                <div className="flex flex-col gap-2 pt-2">
                  <label className="inline-flex items-center gap-2 text-sm text-gray-700">
                    <input
                      type="checkbox"
                      checked={form.notify_email}
                      onChange={(e) => setForm({ ...form, notify_email: e.target.checked })}
                      className="rounded text-brand-blue"
                    />
                    Receive Email job alerts
                  </label>
                  <label className="inline-flex items-center gap-2 text-sm text-gray-700">
                    <input
                      type="checkbox"
                      checked={form.notify_telegram}
                      onChange={(e) => setForm({ ...form, notify_telegram: e.target.checked })}
                      className="rounded text-brand-blue"
                    />
                    Receive Telegram job alerts
                  </label>
                </div>
              </div>
            </div>

            <div className="flex justify-end">
              <button
                type="submit"
                disabled={updateProfileMutation.isPending}
                className="bg-brand-blue hover:bg-brand-blue-dark text-white font-semibold px-6 py-2.5 rounded-xl text-sm transition-colors disabled:opacity-60"
              >
                {updateProfileMutation.isPending ? 'Saving...' : 'Save Preferences'}
              </button>
            </div>
          </form>

          {/* Personalized Job Recommendations */}
          <section>
            <h2 className="text-lg font-bold text-gray-900 mb-3">
              Recommended for You {matchedCategory ? `(${matchedCategory.name})` : ''}
            </h2>
            {recommendedJobs && recommendedJobs.data.length > 0 ? (
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                {recommendedJobs.data.map((job) => (
                  <JobCard key={job.id} job={job} />
                ))}
              </div>
            ) : (
              <div className="bg-white rounded-xl border border-gray-100 p-6 text-sm text-gray-500">
                No matching vacancies found yet for your selected department.
              </div>
            )}
          </section>

          {/* Recent Notifications */}
          <section className="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h2 className="text-lg font-bold text-gray-900 mb-3 flex items-center gap-2">
              <Bell className="w-4 h-4 text-brand-gold" /> Recent Notification History
            </h2>
            {notifications.length === 0 ? (
              <p className="text-sm text-gray-500">No job alerts have been sent to your account yet.</p>
            ) : (
              <ul className="divide-y divide-gray-100">
                {notifications.map((item) => (
                  <li key={item.id} className="py-3 flex items-center justify-between text-sm">
                    <div>
                      <p className="font-medium text-gray-900">{item.job?.title ?? `Job #${item.job_id}`}</p>
                      <p className="text-xs text-gray-500">
                        Sent via <span className="uppercase font-semibold">{item.channel}</span>
                      </p>
                    </div>
                    <span className="text-xs text-gray-400">
                      {new Date(item.sent_at).toLocaleDateString('en-ET')}
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </section>
        </div>
      </div>
    </div>
  );
};
