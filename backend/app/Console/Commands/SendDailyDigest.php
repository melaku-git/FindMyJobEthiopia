<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Job;
use App\Models\NotificationLog;
use App\Models\User;
use App\Notifications\NewJobMatchNotification;
use App\Services\TelegramNotificationService;
use Illuminate\Console\Command;

class SendDailyDigest extends Command
{
    protected $signature = 'jobs:send-digest';

    protected $description = 'Send daily job alert digests for users configured with daily frequency';

    public function handle(TelegramNotificationService $telegram): int
    {
        $since = now()->subDay()->toDateString();
        $recentJobs = Job::with('category')
            ->where('is_active', true)
            ->where('created_at', '>=', now()->subDay())
            ->orderByDesc('id')
            ->get();

        if ($recentJobs->isEmpty()) {
            $this->info('No new jobs in the last 24 hours.');

            return self::SUCCESS;
        }

        $users = User::where('alert_frequency', 'daily')
            ->where(function ($q) {
                $q->where('notify_email', true)
                    ->orWhere(function ($q2) {
                        $q2->where('notify_telegram', true)->whereNotNull('telegram_chat_id');
                    });
            })
            ->get();

        $sentCount = 0;

        foreach ($users as $user) {
            $departments = $user->allDepartments();
            $categoryIds = $departments !== []
                ? Category::whereIn('name', $departments)->orWhereIn('slug', $departments)->pluck('id')->all()
                : [];

            $matching = $recentJobs->filter(function (Job $job) use ($categoryIds) {
                if ($categoryIds === []) {
                    return true;
                }

                return in_array($job->category_id, $categoryIds, true);
            })->take(10);

            if ($matching->isEmpty()) {
                continue;
            }

            if ($user->notify_email) {
                $firstNew = $matching->first(fn (Job $j) => ! NotificationLog::where('user_id', $user->id)
                    ->where('job_id', $j->id)
                    ->where('channel', 'email')
                    ->exists());

                if ($firstNew) {
                    $user->notify(new NewJobMatchNotification($firstNew));
                    NotificationLog::create([
                        'user_id' => $user->id,
                        'job_id' => $firstNew->id,
                        'channel' => 'email',
                        'sent_at' => now(),
                    ]);
                    $sentCount++;
                }
            }

            if ($user->notify_telegram && ! empty($user->telegram_chat_id)) {
                $lines = ["<b>Daily Job Digest ({$since})</b>\n"];
                $unsentJobs = [];
                foreach ($matching->take(5) as $job) {
                    $exists = NotificationLog::where('user_id', $user->id)
                        ->where('job_id', $job->id)
                        ->where('channel', 'telegram')
                        ->exists();
                    if (! $exists) {
                        $unsentJobs[] = $job;
                        $title = htmlspecialchars($job->title, ENT_QUOTES, 'UTF-8');
                        $org = htmlspecialchars($job->organization_name, ENT_QUOTES, 'UTF-8');
                        $lines[] = "- <a href='{$job->source_url}'>{$title}</a> ({$org})";
                    }
                }

                if ($unsentJobs !== [] && $telegram->sendMessage($user->telegram_chat_id, implode("\n", $lines))) {
                    foreach ($unsentJobs as $job) {
                        NotificationLog::create([
                            'user_id' => $user->id,
                            'job_id' => $job->id,
                            'channel' => 'telegram',
                            'sent_at' => now(),
                        ]);
                    }
                    $sentCount++;
                }
            }
        }

        $this->info("Sent {$sentCount} daily digest notifications.");

        return self::SUCCESS;
    }
}
