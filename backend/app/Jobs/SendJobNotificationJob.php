<?php

namespace App\Jobs;

use App\Models\Job;
use App\Models\NotificationLog;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\NewJobMatchNotification;
use App\Notifications\TelegramJobNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SendJobNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $jobId)
    {
    }

    public function handle(): void
    {
        $job = Job::with('category')->find($this->jobId);
        if (! $job || ! $job->is_active) {
            return;
        }

        $categoryName = $job->category?->name;
        $categorySlug = $job->category?->slug;

        $candidates = User::query()
            ->where('alert_frequency', 'instant')
            ->where(function ($q) {
                $q->where('notify_email', true)
                    ->orWhere(function ($q2) {
                        $q2->where('notify_telegram', true)->whereNotNull('telegram_chat_id');
                    });
            })
            ->get();

        $users = $candidates->filter(function (User $user) use ($job, $categoryName, $categorySlug) {
            $depts = $user->allDepartments();
            if ($depts === []) {
                return true;
            }

            foreach ($depts as $dept) {
                if ($categoryName && strcasecmp($dept, $categoryName) === 0) {
                    return true;
                }
                if ($categorySlug && strcasecmp($dept, $categorySlug) === 0) {
                    return true;
                }
                if (stripos($job->title, $dept) !== false || stripos((string) $job->description, $dept) !== false) {
                    return true;
                }
            }

            return false;
        });

        foreach ($users as $user) {
            if ($user->notify_email) {
                $alreadySent = NotificationLog::where('user_id', $user->id)
                    ->where('job_id', $job->id)
                    ->where('channel', 'email')
                    ->exists();

                if (! $alreadySent) {
                    try {
                        $user->notify(new NewJobMatchNotification($job));
                        NotificationLog::create([
                            'user_id' => $user->id,
                            'job_id' => $job->id,
                            'channel' => 'email',
                            'sent_at' => now(),
                        ]);
                    } catch (\Throwable $e) {
                        Log::warning("Failed email alert for user {$user->id} (job {$job->id}): " . $e->getMessage());
                    }
                }
            }

            if ($user->notify_telegram && ! empty($user->telegram_chat_id)) {
                $alreadySent = NotificationLog::where('user_id', $user->id)
                    ->where('job_id', $job->id)
                    ->where('channel', 'telegram')
                    ->exists();

                if (! $alreadySent) {
                    try {
                        $sent = (new TelegramJobNotification($job))->sendToTelegram($user->telegram_chat_id);
                        if ($sent) {
                            NotificationLog::create([
                                'user_id' => $user->id,
                                'job_id' => $job->id,
                                'channel' => 'telegram',
                                'sent_at' => now(),
                            ]);
                        }
                        // Respect Telegram Bot API global rate limit (~30 msgs/sec)
                        usleep(40000);
                    } catch (\Throwable $e) {
                        Log::warning("Failed Telegram alert for user {$user->id} (job {$job->id}): " . $e->getMessage());
                    }
                }
            }
        }

        // Notify guest / category email subscriptions
        $subscriptions = Subscription::where('is_active', true)
            ->whereNull('user_id')
            ->where(function ($q) use ($job) {
                $q->whereNull('category_id');
                if ($job->category_id) {
                    $q->orWhere('category_id', $job->category_id);
                }
            })
            ->get();

        foreach ($subscriptions as $subscription) {
            try {
                Notification::route('mail', $subscription->email)
                    ->notify(new NewJobMatchNotification($job));
            } catch (\Throwable $e) {
                Log::warning("Failed guest subscription email ({$subscription->email}): " . $e->getMessage());
            }
        }
    }
}
