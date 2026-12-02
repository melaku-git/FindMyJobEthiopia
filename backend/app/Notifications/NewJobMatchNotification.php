<?php

namespace App\Notifications;

use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewJobMatchNotification extends Notification implements ShouldQueue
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
        $deadline = $this->job->deadline?->format('Y-m-d') ?? 'Not specified';

        return (new MailMessage)
            ->subject("New Job Match: {$this->job->title} — FindMyJob Ethiopia")
            ->greeting('Hello ' . ($notifiable->name ?? 'Job Seeker') . ',')
            ->line("A new vacancy matching your preferences has been posted:")
            ->line("**{$this->job->title}**")
            ->line("Organization: {$this->job->organization_name}")
            ->line('Location: ' . ($this->job->location ?? 'Ethiopia'))
            ->line("Deadline: {$deadline}")
            ->action('View & Apply', $this->job->source_url)
            ->line('Every opportunity. One platform. Personalized for you.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'job_id' => $this->job->id,
            'title' => $this->job->title,
            'organization_name' => $this->job->organization_name,
            'source_url' => $this->job->source_url,
        ];
    }
}
