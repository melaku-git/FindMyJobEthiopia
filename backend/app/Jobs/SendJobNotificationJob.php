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

        $users = User::query()
            ->where('alert_frequency', 'instant')
            ->where(function ($q) {
                $q->where('notify_email', true)
                    ->orWhere(function ($q2) {
                        $q2->where('notify_telegram', true)->whereNotNull('telegram_chat_id');
                    });
            })
            ->where(function ($q) use ($categoryName, $categorySlug) {
                // Users with no specific department receive all matches
                $q->where(function ($noDept) {
                    $noDept->where(function ($d) {
                        $d->whereNull('department')->orWhere('department', '');
                    })->where(function ($ds) {
                        $ds->whereNull('departments')->orWhereJsonLength('departments', 0);
                    });
                });

                if ($categoryName) {
                    $q->orWhere('department', $categoryName)
                        ->orWhereJsonContains('departments', $categoryName);
                }
                if ($categorySlug) {
                    $q->orWhere('department', $categorySlug)
                        ->orWhereJsonContains('departments', $categorySlug);
                }
            })
            ->get();

        foreach ($users as $user) {
            if ($user->notify_email) {
                $alreadySent = NotificationLog::where('user_id', $user->id)
                    ->where('job_id', $job->id)
                    ->where('channel', 'email')
                    ->exists();

                if (! $alreadySent) {
                    $user->notify(new NewJobMatchNotification($job));
                    NotificationLog::create([
                        'user_id' => $user->id,
                        'job_id' => $job->id,
                        'channel' => 'email',
                        'sent_at' => now(),
                    ]);
                }
            }

            if ($user->notify_telegram && ! empty($user->telegram_chat_id)) {
                $alreadySent = NotificationLog::where('user_id', $user->id)
                    ->where('job_id', $job->id)
                    ->where('channel', 'telegram')
                    ->exists();

                if (! $alreadySent) {
                    $sent = (new TelegramJobNotification($job))->sendToTelegram($user->telegram_chat_id);
                    if ($sent) {
                        NotificationLog::create([
                            'user_id' => $user->id,
                            'job_id' => $job->id,
                            'channel' => 'telegram',
                            'sent_at' => now(),
                        ]);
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
            Notification::route('mail', $subscription->email)
                ->notify(new NewJobMatchNotification($job));
        }
    }
}
