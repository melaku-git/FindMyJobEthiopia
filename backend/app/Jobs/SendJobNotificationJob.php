<?php

namespace App\Jobs;

use App\Models\Job;
use App\Models\NotificationLog;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\NewJobMatchNotification;
use App\Notifications\TelegramJobNotification;
use App\Services\JobMatcherService;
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

        $users = User::query()
            ->where('alert_frequency', 'instant')
            ->where(function ($q) {
                $q->where('notify_email', true)
                    ->orWhere(function ($q2) {
                        $q2->where('notify_telegram', true)->whereNotNull('telegram_chat_id');
                    });
            })
            ->get()
            ->filter(fn (User $user) => JobMatcherService::matchesUser($job, $user));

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
                        usleep(40000);
                    } catch (\Throwable $e) {
                        Log::warning("Failed Telegram alert for user {$user->id} (job {$job->id}): " . $e->getMessage());
                    }
                }
            }
        }

        $subscriptions = Subscription::where('is_active', true)
            ->whereNull('user_id')
            ->get()
            ->filter(fn (Subscription $sub) => JobMatcherService::matchesSubscription($job, $sub));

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
