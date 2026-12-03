<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Job;
use App\Models\NotificationLog;
use App\Notifications\NewJobMatchNotification;
use App\Services\TelegramNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = NotificationLog::with(['job.category'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('sent_at')
            ->limit(50)
            ->get();

        return response()->json($logs);
    }

    public function status(TelegramNotificationService $telegram): JsonResponse
    {
        $botInfo = $telegram->getBotInfo();

        return response()->json([
            'telegram_configured' => $telegram->isConfigured(),
            'telegram_bot_username' => $botInfo['username'] ?? null,
            'mail_configured' => config('mail.default') !== 'log',
        ]);
    }

    public function sendTest(Request $request, TelegramNotificationService $telegram): JsonResponse
    {
        $user = $request->user();
        $departments = $user->allDepartments();

        $notifyEmail = $request->has('notify_email')
            ? $request->boolean('notify_email')
            : $user->notify_email;
        $notifyTelegram = $request->has('notify_telegram')
            ? $request->boolean('notify_telegram')
            : $user->notify_telegram;
        $chatInput = trim((string) ($request->input('telegram_chat_id') ?? $user->telegram_chat_id ?? ''));

        $sampleJobQuery = Job::where('is_active', true)->latest('id');
        if ($departments !== []) {
            $categoryIds = Category::whereIn('name', $departments)
                ->orWhereIn('slug', $departments)
                ->pluck('id');

            if ($categoryIds->isNotEmpty()) {
                $sampleJobQuery->whereIn('category_id', $categoryIds);
            }
        }

        $sampleJob = $sampleJobQuery->first() ?? Job::where('is_active', true)->latest('id')->first();

        $results = [
            'email' => 'disabled',
            'telegram' => 'disabled',
            'resolved_chat_id' => null,
            'messages' => [],
        ];

        if ($notifyEmail) {
            try {
                if ($sampleJob) {
                    $user->notify(new NewJobMatchNotification($sampleJob));
                }
                $results['email'] = 'sent';
                $results['messages'][] = "Test email alert dispatched to {$user->email}.";
            } catch (\Throwable $e) {
                $results['email'] = 'failed';
                $results['messages'][] = 'Email delivery failed: ' . $e->getMessage();
            }
        }

        if ($notifyTelegram) {
            if ($chatInput === '') {
                $results['telegram'] = 'missing_chat_id';
                $results['messages'][] = 'Enter your Telegram Chat ID (or @username) first.';
            } elseif (! $telegram->isConfigured()) {
                $results['telegram'] = 'not_configured';
                $results['messages'][] = 'Telegram bot token is not configured on the server yet (set TELEGRAM_BOT_TOKEN in backend/.env from @BotFather).';
            } else {
                $resolution = $telegram->resolveChatId($chatInput);
                if (! $resolution['resolved']) {
                    $results['telegram'] = 'unresolved_username';
                    $results['messages'][] = $resolution['reason'] ?? 'Could not resolve Telegram @username.';
                } else {
                    $targetChatId = $resolution['chat_id'];
                    if ($targetChatId !== $user->telegram_chat_id) {
                        $user->update(['telegram_chat_id' => $targetChatId]);
                    }
                    $results['resolved_chat_id'] = $targetChatId;

                    $ok = $sampleJob
                        ? $telegram->sendJobNotification($targetChatId, [
                            'title' => $sampleJob->title,
                            'organization_name' => $sampleJob->organization_name,
                            'location' => $sampleJob->location ?? 'Ethiopia',
                            'deadline' => $sampleJob->deadline?->format('Y-m-d') ?? 'Open',
                            'source_url' => $sampleJob->source_url,
                        ])
                        : $telegram->sendMessage($targetChatId, '<b>FindMyJob Ethiopia</b>: Your Telegram job alerts are connected.');

                    $results['telegram'] = $ok ? 'sent' : 'failed';
                    $results['messages'][] = $ok
                        ? "Test Telegram alert delivered to Chat ID {$targetChatId}."
                        : 'Telegram delivery failed. Make sure you started a chat with the bot first.';
                }
            }
        }

        if (! $notifyEmail && ! $notifyTelegram) {
            $results['messages'][] = 'Check "Receive Email job alerts" or "Receive Telegram job alerts" above, then test again.';
        }

        return response()->json($results);
    }
}
