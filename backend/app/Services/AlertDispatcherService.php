<?php

namespace App\Services;

use App\Models\Job;
use App\Models\NotificationLog;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\DigestJobMatchNotification;
use App\Notifications\NewJobMatchNotification;
use App\Notifications\TelegramJobNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class AlertDispatcherService
{
    public function __construct(private readonly TelegramNotificationService $telegram)
    {
    }

    /**
     * Dispatch batched Email & Telegram notifications for a collection of newly active jobs.
     *
     * @param  Collection<int, Job>  $jobs
     */
    public function dispatchForJobs(Collection $jobs, string $frequency = 'instant'): int
    {
        if ($jobs->isEmpty()) {
            return 0;
        }

        $sentCount = 0;

        $users = User::query()
            ->where('alert_frequency', $frequency)
            ->where(function ($q) {
                $q->where('notify_email', true)
                    ->orWhere(function ($q2) {
                        $q2->where('notify_telegram', true)->whereNotNull('telegram_chat_id');
                    });
            })
            ->get();

        foreach ($users as $user) {
            $sentCount += $this->dispatchForUser($user, $jobs);
        }

        if ($frequency === 'instant') {
            $sentCount += $this->dispatchGuestSubscriptions($jobs);
        }

        return $sentCount;
    }

    /**
     * Dispatch batched Email & Telegram notifications for a specific user from candidate jobs.
     *
     * @param  Collection<int, Job>  $jobs
     */
    public function dispatchForUser(User $user, Collection $jobs, int $limit = 15): int
    {
        $matching = $jobs->filter(fn (Job $job) => JobMatcherService::matchesUser($job, $user))->take($limit);
        if ($matching->isEmpty()) {
            return 0;
        }

        $sent = 0;

        if ($user->notify_email) {
            $sent += $this->sendEmailBatchToUser($user, $matching);
        }

        if ($user->notify_telegram && ! empty($user->telegram_chat_id)) {
            $sent += $this->sendTelegramBatchToUser($user, $matching);
        }

        return $sent;
    }

    /**
     * Dispatch up to $limit active matching open vacancies immediately for a single user.
     */
    public function dispatchRecentMatchesForUser(User $user, int $limit = 5): int
    {
        $hasEmail = (bool) $user->notify_email;
        $hasTelegram = (bool) ($user->notify_telegram && ! empty($user->telegram_chat_id));

        if (! $hasEmail && ! $hasTelegram) {
            return 0;
        }

        $recentJobs = Job::with('category')
            ->activeOpen()
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        if ($recentJobs->isEmpty()) {
            return 0;
        }

        return $this->dispatchForUser($user, $recentJobs, $limit);
    }

    /**
     * @param  Collection<int, Job>  $matching
     */
    private function sendEmailBatchToUser(User $user, Collection $matching): int
    {
        $unsent = $matching->filter(fn (Job $job) => ! NotificationLog::where('user_id', $user->id)
            ->where('job_id', $job->id)
            ->where('channel', 'email')
            ->exists())->values();

        if ($unsent->isEmpty()) {
            return 0;
        }

        try {
            if ($unsent->count() === 1) {
                Notification::sendNow($user, new NewJobMatchNotification($unsent->first()));
            } else {
                Notification::sendNow($user, new DigestJobMatchNotification($unsent));
            }

            foreach ($unsent as $job) {
                NotificationLog::create([
                    'user_id' => $user->id,
                    'job_id' => $job->id,
                    'channel' => 'email',
                    'sent_at' => now(),
                ]);
            }

            return 1;
        } catch (\Throwable $e) {
            Log::warning("Email alert failed for user {$user->id}: " . $e->getMessage());

            return 0;
        }
    }

    /**
     * @param  Collection<int, Job>  $matching
     */
    private function sendTelegramBatchToUser(User $user, Collection $matching): int
    {
        $unsent = $matching->filter(fn (Job $job) => ! NotificationLog::where('user_id', $user->id)
            ->where('job_id', $job->id)
            ->where('channel', 'telegram')
            ->exists())->values();

        if ($unsent->isEmpty()) {
            return 0;
        }

        try {
            $target = trim((string) $user->telegram_chat_id);
            if (! preg_match('/^-?\d+$/', $target)) {
                $resolution = $this->telegram->resolveChatId($target);
                if (! $resolution['resolved']) {
                    return 0;
                }
                $target = $resolution['chat_id'];
                if ($target !== $user->telegram_chat_id) {
                    $user->update(['telegram_chat_id' => $target]);
                }
            }

            if ($unsent->count() === 1) {
                $ok = (new TelegramJobNotification($unsent->first()))->sendToTelegram($target);
            } else {
                $lines = ["<b>{$unsent->count()} New Matching Jobs — FindMyJob Ethiopia</b>\n"];
                foreach ($unsent->take(8) as $job) {
                    $title = htmlspecialchars($job->title, ENT_QUOTES, 'UTF-8');
                    $org = htmlspecialchars($job->organization_name, ENT_QUOTES, 'UTF-8');
                    $deadline = $job->deadline?->format('Y-m-d') ?? 'Open';
                    $lines[] = "- <a href='{$job->source_url}'>{$title}</a> ({$org} · {$deadline})";
                }
                $ok = $this->telegram->sendMessage($target, implode("\n", $lines));
            }

            if ($ok) {
                foreach ($unsent as $job) {
                    NotificationLog::create([
                        'user_id' => $user->id,
                        'job_id' => $job->id,
                        'channel' => 'telegram',
                        'sent_at' => now(),
                    ]);
                }
                usleep(40000);

                return 1;
            }
        } catch (\Throwable $e) {
            Log::warning("Telegram alert failed for user {$user->id}: " . $e->getMessage());
        }

        return 0;
    }

    /**
     * @param  Collection<int, Job>  $jobs
     */
    private function dispatchGuestSubscriptions(Collection $jobs): int
    {
        $subscriptions = Subscription::where('is_active', true)
            ->whereNull('user_id')
            ->get();

        $sent = 0;

        foreach ($subscriptions as $subscription) {
            $matching = $jobs->filter(fn (Job $job) => JobMatcherService::matchesSubscription($job, $subscription))->take(15);
            if ($matching->isEmpty()) {
                continue;
            }

            try {
                if ($matching->count() === 1) {
                    Notification::route('mail', $subscription->email)
                        ->notify(new NewJobMatchNotification($matching->first()));
                } else {
                    Notification::route('mail', $subscription->email)
                        ->notify(new DigestJobMatchNotification($matching));
                }
                $sent++;
            } catch (\Throwable $e) {
                Log::warning("Guest subscription alert failed ({$subscription->email}): " . $e->getMessage());
            }
        }

        return $sent;
    }
}
