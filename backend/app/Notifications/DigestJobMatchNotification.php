<?php

namespace App\Notifications;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection as SupportCollection;

class DigestJobMatchNotification extends Notification
{
    use Queueable;

    /**
     * @param  SupportCollection<int, Job>|array<int, Job>  $jobs
     */
    public function __construct(public SupportCollection|array $jobs)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $jobList = $this->jobs instanceof SupportCollection ? $this->jobs : collect($this->jobs);
        $count = $jobList->count();
        $frontendUrl = rtrim((string) config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:5173')), '/');

        $mail = (new MailMessage)
            ->subject("{$count} New Matching Vacancies — FindMyJob Ethiopia")
            ->greeting('Hello ' . ($notifiable->name ?? 'Job Seeker') . ',')
            ->line("Here are {$count} recent vacancies matching your profile preferences:");

        foreach ($jobList as $job) {
            $deadline = $job->deadline?->format('Y-m-d') ?? 'Open';
            $location = $job->location ?? 'Ethiopia';
            $mail->line("• **{$job->title}** — {$job->organization_name} ({$location}, Deadline: {$deadline})");
        }

        return $mail
            ->action('Browse Matching Jobs', "{$frontendUrl}/jobs")
            ->line('Manage your professions and alert frequency anytime from My Profile.');
    }
}
