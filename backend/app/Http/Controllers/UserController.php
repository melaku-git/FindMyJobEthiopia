<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AlertDispatcherService;
use App\Services\TelegramNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function update(
        Request $request,
        TelegramNotificationService $telegram,
        AlertDispatcherService $dispatcher
    ): JsonResponse {
        $user = $request->user();

        $rules = [
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => 'nullable|string|max:20',
            'telegram_chat_id' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'departments' => 'nullable|array|max:10',
            'departments.*' => 'string|max:100',
            'qualification' => 'nullable|string|max:50',
            'experience_level' => 'nullable|string|max:50',
            'preferred_location' => 'nullable|string|max:100',
            'notify_email' => 'sometimes|boolean',
            'notify_telegram' => 'sometimes|boolean',
            'alert_frequency' => 'sometimes|string|in:instant,daily',
        ];

        if ($request->filled('password')) {
            $rules['current_password'] = 'required|current_password';
            $rules['password'] = 'required|string|min:8|confirmed';
        }

        $validated = $request->validate($rules);

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password'], $validated['current_password']);
        }
        unset($validated['current_password']);

        if (array_key_exists('departments', $validated)) {
            $departments = array_values(array_unique(array_filter(array_map('trim', $validated['departments'] ?? []))));
            $validated['departments'] = $departments;
            $validated['department'] = $departments[0] ?? null;
        } elseif (array_key_exists('department', $validated)) {
            $dept = trim((string) ($validated['department'] ?? ''));
            $validated['department'] = $dept !== '' ? $dept : null;
            $validated['departments'] = $dept !== '' ? [$dept] : [];
        }

        $telegramWarning = null;

        if (! empty($validated['telegram_chat_id'])) {
            $tgInput = trim((string) $validated['telegram_chat_id']);
            if (! preg_match('/^-?\d+$/', $tgInput) && $telegram->isConfigured()) {
                $resolution = $telegram->resolveChatId($tgInput);
                if (! empty($resolution['resolved']) && ! empty($resolution['chat_id'])) {
                    $tgInput = (string) $resolution['chat_id'];
                } elseif ($request->boolean('notify_telegram', $user->notify_telegram)) {
                    $telegramWarning = $resolution['reason'] ?? 'Could not resolve your Telegram @username yet. Send /start to the Telegram bot first and save again.';
                }
            }
            $validated['telegram_chat_id'] = $tgInput;
        }

        $user->update($validated);
        $freshUser = $user->fresh();

        // Dispatch initial matching open vacancies asynchronously right after returning the response
        // so newly registered/configured users receive their first alerts immediately without waiting 2h.
        $canEmail = (bool) $freshUser->notify_email;
        $canTelegram = (bool) ($freshUser->notify_telegram && preg_match('/^-?\d+$/', (string) $freshUser->telegram_chat_id));

        if ($canEmail || $canTelegram) {
            $userId = $freshUser->id;
            dispatch(function () use ($userId, $dispatcher) {
                try {
                    $targetUser = User::find($userId);
                    if ($targetUser) {
                        $dispatcher->dispatchRecentMatchesForUser($targetUser, 5);
                    }
                } catch (\Throwable $e) {
                    Log::warning("Post-profile alert dispatch failed for user {$userId}: " . $e->getMessage());
                }
            })->afterResponse();
        }

        $payload = $freshUser->toArray();
        if ($telegramWarning !== null) {
            $payload['telegram_warning'] = $telegramWarning;
        }

        return response()->json($payload);
    }
}
