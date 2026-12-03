<?php

namespace App\Notifications;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SavedJobDeadlineReminderNotification extends Notification
{
    use Queueable;

    public function __construct(public Job $job)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $deadline = $this->job->deadline?->format('Y-m-d') ?? 'Soon';

        return (new MailMessage)
            ->subject("Deadline Reminder: {$this->job->title} — FindMyJob Ethiopia")
            ->greeting('Hello ' . ($notifiable->name ?? 'Job Seeker') . ',')
            ->line("You saved this vacancy and haven't marked it as applied yet. Its application deadline is approaching:")
            ->line("**{$this->job->title}**")
            ->line("Organization: {$this->job->organization_name}")
            ->line('Location: ' . ($this->job->location ?? 'Ethiopia'))
            ->line("Closing Date: {$deadline}")
            ->action('Apply Now Before Deadline', $this->job->source_url)
            ->line('Already applied? Mark it as Applied in Saved Jobs to stop reminders for this role.');
    }
}
