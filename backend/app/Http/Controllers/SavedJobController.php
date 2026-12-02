<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\SavedJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SavedJobController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $saved = SavedJob::with(['job.category', 'job.organization'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json($saved);
    }

    public function store(Request $request, int $jobId): JsonResponse
    {
        Job::findOrFail($jobId);

        $saved = SavedJob::firstOrCreate([
            'user_id' => $request->user()->id,
            'job_id' => $jobId,
        ]);

        return response()->json([
            'message' => 'Job saved successfully.',
            'saved_job' => $saved->load('job.category'),
        ], 201);
    }

    public function destroy(Request $request, int $jobId): JsonResponse
    {
        SavedJob::where('user_id', $request->user()->id)
            ->where('job_id', $jobId)
            ->delete();

        return response()->json(['message' => 'Removed from saved jobs.']);
    }
}
