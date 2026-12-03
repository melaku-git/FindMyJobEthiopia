<?php

namespace App\Http\Controllers;

use App\Services\TelegramNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function update(Request $request, TelegramNotificationService $telegram): JsonResponse
    {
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

        if (! empty($validated['telegram_chat_id'])) {
            $tgInput = trim((string) $validated['telegram_chat_id']);
            if (! preg_match('/^-?\d+$/', $tgInput) && $telegram->isConfigured()) {
                $resolution = $telegram->resolveChatId($tgInput);
                if (! empty($resolution['resolved']) && ! empty($resolution['chat_id'])) {
                    $tgInput = (string) $resolution['chat_id'];
                }
            }
            $validated['telegram_chat_id'] = $tgInput;
        }

        $user->update($validated);

        return response()->json($user->fresh());
    }
}
