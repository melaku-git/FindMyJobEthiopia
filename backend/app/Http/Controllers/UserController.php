<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'telegram_chat_id' => 'nullable|string|max:50',
            'department' => 'nullable|string|max:100',
            'departments' => 'nullable|array|max:10',
            'departments.*' => 'string|max:100',
            'qualification' => 'nullable|string|max:50',
            'experience_level' => 'nullable|string|max:50',
            'preferred_location' => 'nullable|string|max:100',
            'notify_email' => 'sometimes|boolean',
            'notify_telegram' => 'sometimes|boolean',
            'alert_frequency' => 'sometimes|string|in:instant,daily',
        ]);

        if (array_key_exists('departments', $validated)) {
            $departments = array_values(array_unique(array_filter(array_map('trim', $validated['departments'] ?? []))));
            $validated['departments'] = $departments;
            $validated['department'] = $departments[0] ?? null;
        } elseif (array_key_exists('department', $validated)) {
            $dept = trim((string) ($validated['department'] ?? ''));
            $validated['department'] = $dept !== '' ? $dept : null;
            $validated['departments'] = $dept !== '' ? [$dept] : [];
        }

        $user = $request->user();
        $user->update($validated);

        return response()->json($user->fresh());
    }
}
