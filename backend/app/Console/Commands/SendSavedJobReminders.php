<?php

namespace App\Console\Commands;

use App\Models\NotificationLog;
use App\Models\SavedJob;
use App\Notifications\SavedJobDeadlineReminderNotification;
use App\Services\TelegramNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SendSavedJobReminders extends Command
{
    protected $signature = 'jobs:remind-saved';

    protected $description = 'Notify job seekers about saved jobs nearing their application deadline that have not been applied to';

    public function handle(TelegramNotificationService $telegram): int
    {
        $today = now()->toDateString();
        $windowEnd = now()->addDays(2)->toDateString();

        $savedJobs = SavedJob::with(['user', 'job'])
            ->whereNull('applied_at')
            ->whereNull('reminder_sent_at')
            ->whereHas('job', function ($q) use ($today, $windowEnd) {
                $q->where('is_active', true)
                    ->whereNotNull('deadline')
                    ->whereBetween('deadline', [$today, $windowEnd]);
            })
            ->get();

        $remindedCount = 0;

        foreach ($savedJobs as $saved) {
            $user = $saved->user;
            $job = $saved->job;

            if (! $user || ! $job) {
                continue;
            }

            $sentAny = false;

            if ($user->notify_email) {
                try {
                    Notification::sendNow($user, new SavedJobDeadlineReminderNotification($job));
                    NotificationLog::create([
                        'user_id' => $user->id,
                        'job_id' => $job->id,
                        'channel' => 'email',
                        'sent_at' => now(),
                    ]);
                    $sentAny = true;
                } catch (\Throwable $e) {
                    Log::warning("Saved job email reminder failed (user {$user->id}, job {$job->id}): " . $e->getMessage());
                }
            }

            if ($user->notify_telegram && ! empty($user->telegram_chat_id)) {
                try {
                    $title = htmlspecialchars($job->title, ENT_QUOTES, 'UTF-8');
                    $org = htmlspecialchars($job->organization_name, ENT_QUOTES, 'UTF-8');
                    $deadline = $job->deadline?->format('Y-m-d') ?? $windowEnd;
                    $message = "<b>Saved Job Deadline Reminder</b>\n\n"
                        . "You saved <b>{$title}</b> at {$org} and haven't marked it as applied yet.\n"
                        . "<b>Deadline:</b> {$deadline}\n\n"
                        . "<a href='{$job->source_url}'>Apply Now</a>";

                    if ($telegram->sendMessage($user->telegram_chat_id, $message)) {
                        NotificationLog::create([
                            'user_id' => $user->id,
                            'job_id' => $job->id,
                            'channel' => 'telegram',
                            'sent_at' => now(),
                        ]);
                        $sentAny = true;
                    }
                    usleep(40000);
                } catch (\Throwable $e) {
                    Log::warning("Saved job Telegram reminder failed (user {$user->id}, job {$job->id}): " . $e->getMessage());
                }
            }

            if ($sentAny) {
                $saved->update(['reminder_sent_at' => now()]);
                $remindedCount++;
            }
        }

        $this->info("Sent {$remindedCount} saved-job deadline reminders.");

        return self::SUCCESS;
    }
}
