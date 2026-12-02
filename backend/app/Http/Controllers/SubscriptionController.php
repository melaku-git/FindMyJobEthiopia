<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'category_id' => 'nullable|integer|exists:categories,id',
            'qualification' => 'nullable|string|max:100',
        ]);

        $user = $request->user('sanctum');

        $subscription = Subscription::updateOrCreate(
            [
                'email' => $validated['email'],
                'category_id' => $validated['category_id'] ?? null,
            ],
            [
                'user_id' => $user?->id,
                'qualification' => $validated['qualification'] ?? null,
                'is_active' => true,
            ]
        );

        return response()->json([
            'message' => 'Subscribed to job alerts successfully.',
            'subscription' => $subscription->load('category'),
        ], 201);
    }
}
