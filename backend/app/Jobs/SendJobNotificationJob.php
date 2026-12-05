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

    public function __construct(public int $jobId) {}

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

        if ($users->isNotEmpty()) {
            $existingLogs = NotificationLog::where('job_id', $job->id)
                ->whereIn('user_id', $users->pluck('id'))
                ->get(['user_id', 'channel'])
                ->groupBy('user_id');

            foreach ($users as $user) {
                $userChannels = $existingLogs->get($user->id)?->pluck('channel')->all() ?? [];

                if ($user->notify_email && ! in_array('email', $userChannels, true)) {
                    try {
                        $user->notify(new NewJobMatchNotification($job));
                        NotificationLog::create([
                            'user_id' => $user->id,
                            'job_id' => $job->id,
                            'channel' => 'email',
                            'sent_at' => now(),
                        ]);
                    } catch (\Throwable $e) {
                        Log::warning("Failed email alert for user {$user->id} (job {$job->id}): ".$e->getMessage());
                    }
                }

                if ($user->notify_telegram && ! empty($user->telegram_chat_id) && ! in_array('telegram', $userChannels, true)) {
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
                        Log::warning("Failed Telegram alert for user {$user->id} (job {$job->id}): ".$e->getMessage());
                    }
                }
            }
        }

        $subscriptions = Subscription::guestActive()
            ->get()
            ->filter(fn (Subscription $sub) => JobMatcherService::matchesSubscription($job, $sub));

        foreach ($subscriptions as $subscription) {
            try {
                Notification::route('mail', $subscription->email)
                    ->notify(new NewJobMatchNotification($job));
            } catch (\Throwable $e) {
                Log::warning("Failed guest subscription email ({$subscription->email}): ".$e->getMessage());
            }
        }
    }
}
