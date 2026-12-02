<?php

namespace App\Http\Controllers;

use App\Http\Requests\JobFilterRequest;
use App\Models\Job;
use Illuminate\Http\JsonResponse;

class JobController extends Controller
{
    public function index(JobFilterRequest $request): JsonResponse
    {
        $query = Job::with(['category', 'organization'])
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('deadline')->orWhere('deadline', '>=', now()->toDateString());
            });

        if ($request->filled('category')) {
            $query->where('category_id', $request->integer('category'));
        }

        if ($request->filled('sector')) {
            $query->where('sector', $request->string('sector'));
        }

        if ($request->filled('qualification')) {
            $query->where('qualification_required', 'like', '%' . $request->string('qualification') . '%');
        }

        if ($request->filled('experience')) {
            $query->where('experience_required', 'like', '%' . $request->string('experience') . '%');
        }

        if ($request->filled('location')) {
            $query->where('location', 'like', '%' . $request->string('location') . '%');
        }

        if (filter_var($request->input('fresh_graduate'), FILTER_VALIDATE_BOOLEAN)) {
            $query->where(function ($q) {
                $q->where('experience_required', 'like', '%fresh%')
                    ->orWhere('experience_required', 'like', '%0 year%')
                    ->orWhere('experience_required', 'like', '%no experience%')
                    ->orWhereNull('experience_required');
            });
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('organization_name', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        $sortBy = $request->input('sort_by', 'posted_at');
        $sortDir = $request->input('sort_dir', $sortBy === 'deadline' ? 'asc' : 'desc');
        $query->orderBy($sortBy, $sortDir);

        $perPage = $request->integer('per_page', 20);
        $jobs = $query->paginate($perPage);

        return response()->json($jobs);
    }

    public function show(int $id): JsonResponse
    {
        $job = Job::with(['category', 'organization'])->findOrFail($id);
        $job->increment('view_count');

        return response()->json($job->fresh(['category', 'organization']));
    }
}
