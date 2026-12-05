<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class CronController extends Controller
{
    public function scrape(Request $request): JsonResponse
    {
        if (! $this->isAuthorized($request)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        Artisan::call('scrape:all');

        return response()->json([
            'status' => 'ok',
            'task' => 'scrape:all',
            'output' => trim(Artisan::output()),
        ]);
    }

    public function digest(Request $request): JsonResponse
    {
        if (! $this->isAuthorized($request)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        Artisan::call('jobs:send-digest');

        return response()->json([
            'status' => 'ok',
            'task' => 'jobs:send-digest',
            'output' => trim(Artisan::output()),
        ]);
    }

    public function reminders(Request $request): JsonResponse
    {
        if (! $this->isAuthorized($request)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        Artisan::call('jobs:remind-saved');
        $remindOutput = trim(Artisan::output());

        Artisan::call('jobs:clean-expired');
        $cleanOutput = trim(Artisan::output());

        return response()->json([
            'status' => 'ok',
            'tasks' => ['jobs:remind-saved', 'jobs:clean-expired'],
            'output' => trim($remindOutput."\n".$cleanOutput),
        ]);
    }

    private function isAuthorized(Request $request): bool
    {
        $secret = trim((string) config('services.cron.secret', ''));
        if ($secret === '') {
            return false;
        }

        $header = (string) $request->header('Authorization', '');
        $expected = 'Bearer '.$secret;

        return hash_equals($expected, $header);
    }
}
