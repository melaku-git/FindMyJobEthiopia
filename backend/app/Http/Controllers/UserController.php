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
            'qualification' => 'nullable|string|max:50',
            'experience_level' => 'nullable|string|max:50',
            'preferred_location' => 'nullable|string|max:100',
            'notify_email' => 'sometimes|boolean',
            'notify_telegram' => 'sometimes|boolean',
        ]);

        $user = $request->user();
        $user->update($validated);

        return response()->json($user->fresh());
    }
}
