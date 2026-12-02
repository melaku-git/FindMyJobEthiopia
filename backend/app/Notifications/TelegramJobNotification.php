<?php

namespace App\Notifications;

use App\Models\Job;
use App\Services\TelegramNotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class TelegramJobNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Job $job)
    {
    }

    public function via(object $notifiable): array
    {
        return [];
    }

    public function sendToTelegram(string $chatId): bool
    {
        return app(TelegramNotificationService::class)->sendJobNotification($chatId, [
            'title' => $this->job->title,
            'organization_name' => $this->job->organization_name,
            'location' => $this->job->location ?? 'Ethiopia',
            'deadline' => $this->job->deadline?->format('Y-m-d') ?? 'Not specified',
            'source_url' => $this->job->source_url,
        ]);
    }
}
