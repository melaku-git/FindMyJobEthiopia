<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramNotificationService
{
    private string $botToken;
    private string $apiUrl;

    public function __construct()
    {
        $this->botToken = (string) config('services.telegram.bot_token', '');
        $this->apiUrl = "https://api.telegram.org/bot{$this->botToken}";
    }

    public function sendMessage(string $chatId, string $message): bool
    {
        if (empty($this->botToken) || $this->botToken === 'your_telegram_bot_token_here') {
            Log::info('Telegram bot token not configured; skipping Telegram send.', [
                'chat_id' => $chatId,
            ]);

            return false;
        }

        $response = Http::timeout(10)->post("{$this->apiUrl}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'HTML',
        ]);

        return $response->successful();
    }

    public function sendJobNotification(string $chatId, array $job): bool
    {
        $deadline = $job['deadline'] ?? 'Not specified';
        $location = $job['location'] ?? 'Ethiopia';
        $title = htmlspecialchars((string) ($job['title'] ?? 'New Job'), ENT_QUOTES, 'UTF-8');
        $org = htmlspecialchars((string) ($job['organization_name'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');
        $url = $job['source_url'] ?? '#';

        $message = "🆕 <b>New Job: {$title}</b>\n\n"
            . "🏢 <b>Organization:</b> {$org}\n"
            . "📍 <b>Location:</b> {$location}\n"
            . "⏰ <b>Deadline:</b> {$deadline}\n\n"
            . "🔗 <a href='{$url}'>Apply Now</a>\n\n"
            . '— FindMyJob Ethiopia';

        return $this->sendMessage($chatId, $message);
    }
}
