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

    public function sendTest(Request $request, TelegramNotificationService $telegram): JsonResponse
    {
        $user = $request->user();
        $departments = $user->allDepartments();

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
            'messages' => [],
        ];

        if ($user->notify_email) {
            try {
                if ($sampleJob) {
                    $user->notify(new NewJobMatchNotification($sampleJob));
                }
                $results['email'] = 'sent';
                $results['messages'][] = "Test email alert queued/sent to {$user->email}.";
            } catch (\Throwable $e) {
                $results['email'] = 'failed';
                $results['messages'][] = 'Email delivery failed: ' . $e->getMessage();
            }
        }

        if ($user->notify_telegram) {
            $chatId = trim((string) $user->telegram_chat_id);
            $botToken = (string) config('services.telegram.bot_token', '');

            if ($chatId === '') {
                $results['telegram'] = 'missing_chat_id';
                $results['messages'][] = 'Enter your Telegram Chat ID and save preferences first.';
            } elseif ($botToken === '' || $botToken === 'your_telegram_bot_token_here') {
                $results['telegram'] = 'not_configured';
                $results['messages'][] = 'Telegram bot token is not configured on the server (.env TELEGRAM_BOT_TOKEN).';
            } else {
                $ok = $sampleJob
                    ? $telegram->sendJobNotification($chatId, [
                        'title' => $sampleJob->title,
                        'organization_name' => $sampleJob->organization_name,
                        'location' => $sampleJob->location ?? 'Ethiopia',
                        'deadline' => $sampleJob->deadline?->format('Y-m-d') ?? 'Open',
                        'source_url' => $sampleJob->source_url,
                    ])
                    : $telegram->sendMessage($chatId, '<b>FindMyJob Ethiopia</b>: Your Telegram job alerts are connected.');

                $results['telegram'] = $ok ? 'sent' : 'failed';
                $results['messages'][] = $ok
                    ? "Test Telegram alert delivered to Chat ID {$chatId}."
                    : 'Telegram delivery failed. Verify your Chat ID started a chat with the bot.';
            }
        }

        if (! $user->notify_email && ! $user->notify_telegram) {
            $results['messages'][] = 'Enable Email or Telegram alerts first, then click Save & Test.';
        }

        return response()->json($results);
    }
}
