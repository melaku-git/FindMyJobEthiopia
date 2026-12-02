<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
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
}
