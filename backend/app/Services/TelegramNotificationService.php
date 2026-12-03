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
        $this->botToken = trim((string) config('services.telegram.bot_token', ''));
        $this->apiUrl = "https://api.telegram.org/bot{$this->botToken}";
    }

    public function isConfigured(): bool
    {
        return $this->botToken !== '' && $this->botToken !== 'your_telegram_bot_token_here';
    }

    public function getBotInfo(): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::timeout(8)->get("{$this->apiUrl}/getMe");
            if ($response->successful() && ($response->json('ok') === true)) {
                return $response->json('result');
            }
        } catch (\Throwable $e) {
            Log::warning('Telegram getMe failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Resolve either a numeric chat_id or an @username (from recent /start updates).
     *
     * @return array{resolved: bool, chat_id: string, reason?: string}
     */
    public function resolveChatId(string $input): array
    {
        $clean = trim($input);
        if ($clean === '') {
            return ['resolved' => false, 'chat_id' => '', 'reason' => 'Telegram Chat ID or @username is empty.'];
        }

        if (preg_match('/^-?\d+$/', $clean)) {
            return ['resolved' => true, 'chat_id' => $clean];
        }

        $targetUsername = ltrim($clean, '@');
        if (! $this->isConfigured()) {
            return [
                'resolved' => false,
                'chat_id' => $clean,
                'reason' => 'Telegram bot token is not configured on the server (.env TELEGRAM_BOT_TOKEN).',
            ];
        }

        try {
            $response = Http::timeout(10)->get("{$this->apiUrl}/getUpdates", [
                'limit' => 100,
                'allowed_updates' => json_encode(['message']),
            ]);

            if ($response->successful() && is_array($response->json('result'))) {
                foreach (array_reverse($response->json('result')) as $update) {
                    $from = $update['message']['from'] ?? null;
                    $chat = $update['message']['chat'] ?? null;
                    $fromUser = is_array($from) ? (string) ($from['username'] ?? '') : '';
                    $chatUser = is_array($chat) ? (string) ($chat['username'] ?? '') : '';

                    if (
                        ($fromUser !== '' && strcasecmp($fromUser, $targetUsername) === 0) ||
                        ($chatUser !== '' && strcasecmp($chatUser, $targetUsername) === 0)
                    ) {
                        $resolvedId = (string) ($chat['id'] ?? $from['id'] ?? '');
                        if ($resolvedId !== '') {
                            return ['resolved' => true, 'chat_id' => $resolvedId];
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Telegram getUpdates lookup failed: ' . $e->getMessage());
        }

        return [
            'resolved' => false,
            'chat_id' => $clean,
            'reason' => "Could not resolve @{$targetUsername} yet. Open our Telegram bot and press /start first (or paste your numeric Chat ID from @userinfobot).",
        ];
    }

    public function sendMessage(string $chatId, string $message): bool
    {
        if (! $this->isConfigured()) {
            Log::info('Telegram bot token not configured; skipping Telegram send.', [
                'chat_id' => $chatId,
            ]);

            return false;
        }

        $target = trim($chatId);
        if (! preg_match('/^-?\d+$/', $target)) {
            $resolved = $this->resolveChatId($target);
            if ($resolved['resolved']) {
                $target = $resolved['chat_id'];
            } else {
                return false;
            }
        }

        $response = Http::timeout(10)->post("{$this->apiUrl}/sendMessage", [
            'chat_id' => $target,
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

        $message = "<b>New Job: {$title}</b>\n\n"
            . "<b>Organization:</b> {$org}\n"
            . "<b>Location:</b> {$location}\n"
            . "<b>Deadline:</b> {$deadline}\n\n"
            . "<a href='{$url}'>Apply Now</a>\n\n"
            . '— FindMyJob Ethiopia';

        return $this->sendMessage($chatId, $message);
    }
}
