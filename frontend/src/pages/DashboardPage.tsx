import React, { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { AlertCircle, Bell, CheckCircle2, Lock, Mail, Send } from 'lucide-react';
import { Sidebar } from '../components/layout/Sidebar';
import { JobCard } from '../components/jobs/JobCard';
import { MultiDepartmentPicker } from '../components/common/MultiDepartmentPicker';
import { PasswordInput } from '../components/common/PasswordInput';
import { useAuth } from '../hooks/useAuth';
import { useCategories, useJobs } from '../hooks/useJobs';
import {
  fetchNotifications,
  fetchNotificationStatus,
  fetchProfile,
  sendMatchingNotifications,
  sendTestNotification,
} from '../api/auth';
import { fetchSavedJobs, removeSavedJob, saveJob } from '../api/jobs';

const QUALIFICATIONS = ['Certificate', 'Diploma', "Bachelor's Degree", "Master's Degree", 'PhD'];
const EXPERIENCE_LEVELS = ['Fresh Graduate', '0–2 years', '2–5 years', '5+ years'];

export const DashboardPage: React.FC = () => {
  const { user, updateProfileMutation } = useAuth();
  const { data: categories = [] } = useCategories();
  const queryClient = useQueryClient();

  const { data: profile } = useQuery({
    queryKey: ['profile'],
    queryFn: fetchProfile,
  });

  const { data: notifications = [] } = useQuery({
    queryKey: ['notifications'],
    queryFn: fetchNotifications,
  });

  const { data: notifStatus } = useQuery({
    queryKey: ['notification-status'],
    queryFn: fetchNotificationStatus,
  });

  const { data: savedJobs = [] } = useQuery({
    queryKey: ['saved-jobs'],
    queryFn: fetchSavedJobs,
  });

  const savedJobIds = useMemo(
    () => new Set(savedJobs.map((s) => s.job_id)),
    [savedJobs]
  );

  const toggleSaveMutation = useMutation({
    mutationFn: async (jobId: number) => {
      if (savedJobIds.has(jobId)) {
        await removeSavedJob(jobId);
      } else {
        await saveJob(jobId);
      }
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['saved-jobs'] });
    },
  });

  const testNotificationMutation = useMutation({
    mutationFn: sendTestNotification,
    onSuccess: (res) => {
      if (res.resolved_chat_id) {
        setForm((prev) => ({ ...prev, telegram_chat_id: res.resolved_chat_id ?? prev.telegram_chat_id }));
        queryClient.invalidateQueries({ queryKey: ['profile'] });
      }
    },
  });

  const sendMatchingMutation = useMutation({
    mutationFn: sendMatchingNotifications,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['notifications'] });
      queryClient.invalidateQueries({ queryKey: ['profile'] });
    },
  });

  const activeUser = profile ?? user;

  const userDepartments = useMemo(() => {
    const list = Array.isArray(activeUser?.departments) ? [...activeUser.departments] : [];
    if (activeUser?.department && !list.includes(activeUser.department)) {
      list.unshift(activeUser.department);
    }
    return list;
  }, [activeUser]);

  const { matchedCategoryIds, customKeywords } = useMemo(() => {
    const ids: number[] = [];
    const custom: string[] = [];

    for (const dept of userDepartments) {
      const cat = categories.find(
        (c) => c.name.toLowerCase() === dept.toLowerCase() || c.slug === dept
      );
      if (cat) {
        ids.push(cat.id);
      } else {
        custom.push(dept);
      }
    }

    return { matchedCategoryIds: ids, customKeywords: custom };
  }, [categories, userDepartments]);

  const { data: recommendedJobs } = useJobs({
    categories: matchedCategoryIds.length > 0 ? matchedCategoryIds.join(',') : undefined,
    keywords: customKeywords.length > 0 ? customKeywords.join(',') : undefined,
    per_page: 6,
  });

  const [form, setForm] = useState({
    name: activeUser?.name ?? '',
    email: activeUser?.email ?? '',
    phone: activeUser?.phone ?? '',
    telegram_chat_id: activeUser?.telegram_chat_id ?? '',
    departments: userDepartments,
    qualification: activeUser?.qualification ?? '',
    experience_level: activeUser?.experience_level ?? '',
    preferred_location: activeUser?.preferred_location ?? '',
    notify_email: activeUser?.notify_email ?? true,
    notify_telegram: activeUser?.notify_telegram ?? false,
    alert_frequency: (activeUser?.alert_frequency ?? 'instant') as 'instant' | 'daily',
    current_password: '',
    password: '',
    password_confirmation: '',
  });

  const [savedBanner, setSavedBanner] = useState(false);
  const [showPasswordFields, setShowPasswordFields] = useState(false);

  useEffect(() => {
    if (activeUser) {
      const list = Array.isArray(activeUser.departments) ? [...activeUser.departments] : [];
      if (activeUser.department && !list.includes(activeUser.department)) {
        list.unshift(activeUser.department);
      }
      setForm((prev) => ({
        ...prev,
        name: activeUser.name ?? '',
        email: activeUser.email ?? '',
        phone: activeUser.phone ?? '',
        telegram_chat_id: activeUser.telegram_chat_id ?? '',
        departments: list,
        qualification: activeUser.qualification ?? '',
        experience_level: activeUser.experience_level ?? '',
        preferred_location: activeUser.preferred_location ?? '',
        notify_email: activeUser.notify_email ?? true,
        notify_telegram: activeUser.notify_telegram ?? false,
        alert_frequency: activeUser.alert_frequency ?? 'instant',
      }));
    }
  }, [activeUser]);

  const handleSave = (e: React.FormEvent) => {
    e.preventDefault();
    setSavedBanner(false);
    const payload = {
      name: form.name,
      email: form.email,
      phone: form.phone,
      telegram_chat_id: form.telegram_chat_id,
      departments: form.departments,
      department: form.departments[0] ?? null,
      qualification: form.qualification,
      experience_level: form.experience_level,
      preferred_location: form.preferred_location,
      notify_email: form.notify_email,
      notify_telegram: form.notify_telegram,
      alert_frequency: form.alert_frequency,
      ...(form.password
        ? {
            current_password: form.current_password,
            password: form.password,
            password_confirmation: form.password_confirmation,
          }
        : {}),
    };

    updateProfileMutation.mutate(payload, {
      onSuccess: () => {
        setSavedBanner(true);
        setForm((prev) => ({
          ...prev,
          current_password: '',
          password: '',
          password_confirmation: '',
        }));
      },
    });
  };

  const errorObj = updateProfileMutation.error as {
    response?: { data?: { message?: string; errors?: Record<string, string[]> } };
  } | null;
  const firstFieldError = errorObj?.response?.data?.errors
    ? Object.values(errorObj.response.data.errors).flat()[0]
    : null;
  const updateError = updateProfileMutation.isError
    ? (firstFieldError ?? errorObj?.response?.data?.message ?? 'Could not save profile changes.')
    : null;

  const telegramReady = form.notify_telegram && form.telegram_chat_id.trim() !== '';

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 py-8">
      <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div className="lg:col-span-1">
          <Sidebar />
        </div>

        <div className="lg:col-span-3 space-y-8">
          {/* My Profile & Alert Preferences */}
          <form
            onSubmit={handleSave}
            className="bg-white rounded-2xl shadow-xs border border-slate-200 p-6 space-y-6"
          >
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h1 className="text-xl font-bold text-slate-900">My Profile &amp; Job Preferences</h1>
                <p className="text-sm text-slate-500">
                  Edit your account details, choose or type multiple professions, and manage alerts.
                </p>
              </div>
              {savedBanner && (
                <span className="inline-flex items-center gap-1.5 text-sm text-emerald-700 bg-emerald-50 border border-emerald-200/70 px-3 py-1 rounded-full">
                  <CheckCircle2 className="w-4 h-4" /> Profile Saved
                </span>
              )}
            </div>

            {updateError && (
              <div className="bg-red-50 border border-red-200 text-red-700 text-sm rounded-lg px-4 py-3 flex items-center gap-2">
                <AlertCircle className="w-4 h-4 shrink-0" />
                <span>{updateError}</span>
              </div>
            )}

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                <input
                  type="text"
                  required
                  value={form.name}
                  onChange={(e) => setForm({ ...form, name: e.target.value })}
                  className="w-full border border-slate-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                <input
                  type="email"
                  required
                  value={form.email}
                  onChange={(e) => setForm({ ...form, email: e.target.value })}
                  className="w-full border border-slate-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1">Phone Number</label>
                <input
                  type="text"
                  value={form.phone}
                  onChange={(e) => setForm({ ...form, phone: e.target.value })}
                  placeholder="+251 9..."
                  className="w-full border border-slate-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1">Preferred Location</label>
                <input
                  type="text"
                  value={form.preferred_location}
                  onChange={(e) => setForm({ ...form, preferred_location: e.target.value })}
                  placeholder="Addis Ababa"
                  className="w-full border border-slate-200 rounded-lg px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                />
              </div>

              <div className="sm:col-span-2">
                <label className="block text-sm font-medium text-slate-700 mb-1">
                  Professions / Departments (select listed or type custom)
                </label>
                <MultiDepartmentPicker
                  categories={categories}
                  selected={form.departments}
                  onChange={(departments) => setForm({ ...form, departments })}
                />
              </div>

              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1">Qualification</label>
                <select
                  value={form.qualification}
                  onChange={(e) => setForm({ ...form, qualification: e.target.value })}
                  className="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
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
                <label className="block text-sm font-medium text-slate-700 mb-1">Experience Level</label>
                <select
                  value={form.experience_level}
                  onChange={(e) => setForm({ ...form, experience_level: e.target.value })}
                  className="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                >
                  <option value="">Any Experience</option>
                  {EXPERIENCE_LEVELS.map((exp) => (
                    <option key={exp} value={exp}>
                      {exp}
                    </option>
                  ))}
                </select>
              </div>

              <div className="sm:col-span-2">
                <label className="block text-sm font-medium text-slate-700 mb-1">Alert Frequency</label>
                <select
                  value={form.alert_frequency}
                  onChange={(e) =>
                    setForm({ ...form, alert_frequency: e.target.value as 'instant' | 'daily' })
                  }
                  className="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                >
                  <option value="instant">Instant (every 2-hour 24/7 scan)</option>
                  <option value="daily">Daily Digest (every morning at 08:00 AM)</option>
                </select>
              </div>
            </div>

            {/* Optional Change Password */}
            <div className="border-t border-slate-100 pt-4">
              <button
                type="button"
                onClick={() => setShowPasswordFields((prev) => !prev)}
                className="inline-flex items-center gap-1.5 text-sm font-medium text-slate-700 hover:text-brand-blue"
              >
                <Lock className="w-4 h-4" />
                <span>{showPasswordFields ? 'Hide Password Change' : 'Change Password'}</span>
              </button>

              {showPasswordFields && (
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4">
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">
                      Current Password
                    </label>
                    <PasswordInput
                      value={form.current_password}
                      onChange={(e) => setForm({ ...form, current_password: e.target.value })}
                      placeholder="Current password"
                      className="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">
                      New Password
                    </label>
                    <PasswordInput
                      minLength={8}
                      value={form.password}
                      onChange={(e) => setForm({ ...form, password: e.target.value })}
                      placeholder="Min 8 chars"
                      className="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                    />
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">
                      Confirm New Password
                    </label>
                    <PasswordInput
                      minLength={8}
                      value={form.password_confirmation}
                      onChange={(e) =>
                        setForm({ ...form, password_confirmation: e.target.value })
                      }
                      placeholder="Repeat password"
                      className="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-blue"
                    />
                  </div>
                </div>
              )}
            </div>

            {/* Notification Channels */}
            <div className="border-t border-slate-100 pt-5 space-y-4">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <h2 className="text-sm font-semibold text-slate-900 flex items-center gap-2">
                    <Send className="w-4 h-4 text-brand-blue" /> Notification Channels
                  </h2>
                  <p className="text-xs text-slate-500 mt-0.5">
                    Use Email, Telegram, or both to get notified automatically when matching vacancies are found.
                  </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                  <button
                    type="button"
                    onClick={() => sendMatchingMutation.mutate()}
                    disabled={sendMatchingMutation.isPending}
                    className="text-xs font-medium bg-brand-blue-light text-brand-blue hover:bg-blue-100 px-3 py-1.5 rounded-lg transition-colors disabled:opacity-60"
                  >
                    {sendMatchingMutation.isPending ? 'Sending...' : 'Send Matching Jobs Now'}
                  </button>
                  <button
                    type="button"
                    onClick={() =>
                      testNotificationMutation.mutate({
                        notify_email: form.notify_email,
                        notify_telegram: form.notify_telegram,
                        telegram_chat_id: form.telegram_chat_id,
                      })
                    }
                    disabled={testNotificationMutation.isPending}
                    className="text-xs font-medium text-brand-blue border border-blue-200 hover:bg-blue-50 px-3 py-1.5 rounded-lg transition-colors disabled:opacity-60"
                  >
                    {testNotificationMutation.isPending ? 'Testing...' : 'Send Test Alert'}
                  </button>
                </div>
              </div>

              {sendMatchingMutation.data && (
                <div className="bg-emerald-50 border border-emerald-200 rounded-lg p-3 text-xs text-emerald-800">
                  {sendMatchingMutation.data.message}
                </div>
              )}

              {testNotificationMutation.data && (
                <div className="bg-slate-50 border border-slate-200 rounded-lg p-3 text-xs text-slate-700 space-y-1">
                  {testNotificationMutation.data.messages.map((msg, i) => (
                    <p key={i}>{msg}</p>
                  ))}
                </div>
              )}

              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                {/* Email Card */}
                <div className="border border-slate-200 rounded-xl p-4 space-y-2 bg-slate-50/40">
                  <div className="flex items-center justify-between">
                    <span className="inline-flex items-center gap-2 text-sm font-semibold text-slate-900">
                      <Mail className="w-4 h-4 text-brand-blue" /> Email Alerts
                    </span>
                    <span
                      className={`text-[11px] font-medium px-2 py-0.5 rounded-full ${
                        form.notify_email
                          ? 'bg-emerald-50 text-emerald-700'
                          : 'bg-slate-200 text-slate-600'
                      }`}
                    >
                      {form.notify_email ? 'Active' : 'Paused'}
                    </span>
                  </div>
                  <p className="text-xs text-slate-500">
                    Delivered to <span className="font-medium text-slate-700">{form.email || activeUser?.email}</span>
                  </p>
                  <label className="inline-flex items-center gap-2 text-sm text-slate-700 pt-1">
                    <input
                      type="checkbox"
                      checked={form.notify_email}
                      onChange={(e) => setForm({ ...form, notify_email: e.target.checked })}
                      className="rounded text-brand-blue"
                    />
                    Receive Email job alerts
                  </label>
                </div>

                {/* Telegram Card */}
                <div className="border border-slate-200 rounded-xl p-4 space-y-2.5 bg-slate-50/40">
                  <div className="flex items-center justify-between">
                    <span className="inline-flex items-center gap-2 text-sm font-semibold text-slate-900">
                      <Send className="w-4 h-4 text-brand-blue" /> Telegram Alerts
                    </span>
                    <span
                      className={`text-[11px] font-medium px-2 py-0.5 rounded-full ${
                        telegramReady
                          ? 'bg-emerald-50 text-emerald-700'
                          : form.notify_telegram
                            ? 'bg-amber-50 text-amber-700'
                            : 'bg-slate-200 text-slate-600'
                      }`}
                    >
                      {telegramReady ? 'Active' : form.notify_telegram ? 'Needs Chat ID / @username' : 'Paused'}
                    </span>
                  </div>
                  <div>
                    <label className="block text-xs font-medium text-slate-600 mb-1">
                      Telegram @username or Chat ID
                    </label>
                    <input
                      type="text"
                      value={form.telegram_chat_id}
                      onChange={(e) => {
                        const val = e.target.value;
                        setForm({
                          ...form,
                          telegram_chat_id: val,
                          notify_telegram: val.trim() !== '' ? true : form.notify_telegram,
                        });
                      }}
                      placeholder="@yourusername or 123456789"
                      className="w-full border border-slate-200 rounded-lg px-3 py-1.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-blue"
                    />
                  </div>
                  {notifStatus && !notifStatus.telegram_configured ? (
                    <p className="text-[11px] text-slate-500 leading-relaxed">
                      Telegram bot is currently offline on the server.
                    </p>
                  ) : (
                    <p className="text-[11px] text-slate-500 leading-relaxed">
                      {notifStatus?.telegram_bot_username ? (
                        <>
                          Start{' '}
                          <a
                            href={`https://t.me/${notifStatus.telegram_bot_username}`}
                            target="_blank"
                            rel="noreferrer"
                            className="text-brand-blue underline font-medium"
                          >
                            @{notifStatus.telegram_bot_username}
                          </a>{' '}
                          on Telegram first, then enter your <code className="bg-slate-200/60 px-1 rounded">@username</code> or Chat ID and click Send Test Alert.
                        </>
                      ) : (
                        <>
                          Start our alert bot on Telegram (or get your numeric ID from <code className="bg-slate-200/60 px-1 rounded">@userinfobot</code>), enter it above, and click Send Test Alert.
                        </>
                      )}
                    </p>
                  )}
                  <label className="inline-flex items-center gap-2 text-sm text-slate-700">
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
            <div className="flex items-center justify-between gap-3 mb-3">
              <h2 className="text-lg font-bold text-slate-900">For You</h2>
              <Link
                to="/for-you"
                className="text-xs font-semibold text-brand-blue hover:underline"
              >
                Open For You feed
              </Link>
            </div>
            {recommendedJobs && recommendedJobs.data.length > 0 ? (
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                {recommendedJobs.data.map((job) => (
                  <JobCard
                    key={job.id}
                    job={job}
                    isSaved={savedJobIds.has(job.id)}
                    onToggleSave={(id) => toggleSaveMutation.mutate(id)}
                  />
                ))}
              </div>
            ) : (
              <div className="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500">
                No matching vacancies found yet for your selected professions.
              </div>
            )}
          </section>

          {/* Recent Notifications */}
          <section className="bg-white rounded-2xl shadow-xs border border-slate-200 p-6">
            <h2 className="text-lg font-bold text-slate-900 mb-3 flex items-center gap-2">
              <Bell className="w-4 h-4 text-brand-gold" /> Recent Notification History
            </h2>
            {notifications.length === 0 ? (
              <p className="text-sm text-slate-500">
                No job alerts have been sent to your account yet. Enable Email or Telegram above and save your preferences.
              </p>
            ) : (
              <ul className="divide-y divide-slate-100">
                {notifications.map((item) => (
                  <li key={item.id} className="py-3 flex items-center justify-between text-sm">
                    <div>
                      <p className="font-medium text-slate-900">
                        {item.job?.title ?? `Job #${item.job_id}`}
                      </p>
                      <p className="text-xs text-slate-500">
                        Sent via <span className="uppercase font-semibold">{item.channel}</span>
                      </p>
                    </div>
                    <span className="text-xs text-slate-400">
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
