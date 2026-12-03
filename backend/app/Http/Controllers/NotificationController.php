<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Job;
use App\Models\NotificationLog;
use App\Notifications\NewJobMatchNotification;
use App\Services\AlertDispatcherService;
use App\Services\JobMatcherService;
use App\Services\TelegramNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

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
            'mail_configured' => $this->isMailConfigured(),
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
            if (! $this->isMailConfigured()) {
                \Illuminate\Support\Facades\Log::warning('Test email skipped: server SMTP credentials in backend/.env are still placeholder values.');
                $results['email'] = 'not_configured';
                $results['messages'][] = 'Email delivery is not enabled on the server yet. Please contact the site administrator or use Telegram alerts.';
            } else {
                try {
                    if ($sampleJob) {
                        Notification::sendNow($user, new NewJobMatchNotification($sampleJob));
                    }
                    $results['email'] = 'sent';
                    $results['messages'][] = "Test email alert sent to {$user->email}.";
                } catch (\Throwable $e) {
                    $results['email'] = 'failed';
                    $results['messages'][] = 'Email delivery failed: ' . $e->getMessage();
                }
            }
        }

        if ($notifyTelegram) {
            if ($chatInput === '') {
                $results['telegram'] = 'missing_chat_id';
                $results['messages'][] = 'Enter your Telegram Chat ID (or @username) first.';
            } elseif (! $telegram->isConfigured()) {
                \Illuminate\Support\Facades\Log::warning('Test Telegram skipped: TELEGRAM_BOT_TOKEN in backend/.env is not configured.');
                $results['telegram'] = 'not_configured';
                $results['messages'][] = 'Telegram alerts are not enabled on the server yet.';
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

    public function sendMatching(Request $request, AlertDispatcherService $dispatcher): JsonResponse
    {
        $user = $request->user();
        $cutoff = now()->subDays(1)->toDateString();

        $activeJobs = Job::with('category')
            ->where('is_active', true)
            ->where(function ($q) use ($cutoff) {
                $q->whereNull('deadline')->orWhere('deadline', '>=', $cutoff);
            })
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->limit(250)
            ->get();

        $matchingCount = $activeJobs
            ->filter(fn (Job $job) => JobMatcherService::matchesUser($job, $user))
            ->count();

        if ($matchingCount === 0) {
            return response()->json([
                'matched' => 0,
                'sent_channels' => 0,
                'message' => 'No active vacancies match your current profile filters yet. You will be alerted automatically when new matching roles open.',
            ]);
        }

        $sentChannels = $dispatcher->dispatchForUser($user, $activeJobs, 10);

        return response()->json([
            'matched' => $matchingCount,
            'sent_channels' => $sentChannels,
            'message' => $sentChannels > 0
                ? "Sent matching vacancies across {$sentChannels} notification channel(s)."
                : 'You are already up to date with all currently matching vacancies.',
        ]);
    }

    private function isMailConfigured(): bool
    {
        $mailer = (string) config('mail.default', 'log');
        if ($mailer === 'log') {
            return false;
        }
        if ($mailer !== 'smtp') {
            return true;
        }

        $username = trim((string) config('mail.mailers.smtp.username', ''));
        $password = trim((string) config('mail.mailers.smtp.password', ''));

        if ($username === '' || $password === '') {
            return false;
        }

        $placeholders = ['your_email@gmail.com', 'your_gmail_app_password', 'your_app_password', 'null'];
        if (in_array(strtolower($username), $placeholders, true) || in_array(strtolower($password), $placeholders, true)) {
            return false;
        }

        return ! str_starts_with(strtolower($password), 'your_');
    }
}
