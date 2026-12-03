<?php

namespace App\Http\Controllers;

use App\Http\Requests\JobFilterRequest;
use App\Models\Job;
use App\Services\JobMatcherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class JobController extends Controller
{
    public function index(JobFilterRequest $request): JsonResponse
    {
        $query = Job::with(['category', 'organization', 'jobSource:id,name,slug,base_url'])
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('deadline')
                    ->orWhere('deadline', '>=', now()->subDays(1)->toDateString());
            });

        if ($request->filled('categories') || $request->filled('keywords')) {
            $categoryIds = $request->filled('categories')
                ? array_values(array_filter(array_map('intval', explode(',', (string) $request->input('categories')))))
                : [];
            $keywords = $request->filled('keywords')
                ? array_values(array_filter(array_map('trim', explode(',', (string) $request->input('keywords')))))
                : [];

            if ($categoryIds !== [] || $keywords !== []) {
                $query->where(function ($q) use ($categoryIds, $keywords) {
                    if ($categoryIds !== []) {
                        $q->whereIn('category_id', $categoryIds);
                    }
                    foreach ($keywords as $kw) {
                        $q->orWhere('title', 'like', '%' . $kw . '%')
                            ->orWhere('description', 'like', '%' . $kw . '%');
                    }
                });
            }
        } elseif ($request->filled('category')) {
            $query->where('category_id', $request->integer('category'));
        }

        if ($request->filled('sector')) {
            $query->where('sector', $request->string('sector'));
        }

        if ($request->filled('source')) {
            $query->where('source', $request->string('source'));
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
                    ->orWhere('experience_required', 'like', '%0%year%')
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

        $sortBy = in_array($request->input('sort_by'), ['posted_at', 'deadline', 'view_count', 'created_at', 'title'], true)
            ? $request->input('sort_by')
            : 'deadline';
        $sortDir = $request->input('sort_dir') === 'desc' ? 'desc' : 'asc';
        $perPage = min($request->integer('per_page', 20), 200);

        // Null deadlines go to end when sorting by deadline
        if ($sortBy === 'deadline') {
            $query->orderByRaw('CASE WHEN deadline IS NULL THEN 1 ELSE 0 END')
                ->orderBy('deadline', $sortDir);
        } else {
            $query->orderBy($sortBy, $sortDir);
        }

        $jobs = $query->paginate($perPage);

        return response()->json($jobs);
    }

    public function show(int $id): JsonResponse
    {
        $job = Job::with(['category', 'organization', 'jobSource:id,name,slug,base_url'])->findOrFail($id);
        $job->increment('view_count');

        return response()->json($job->fresh(['category', 'organization', 'jobSource:id,name,slug,base_url']));
    }

    public function forYou(Request $request): JsonResponse
    {
        $user = $request->user();
        $cutoff = now()->subDays(1)->toDateString();

        $query = Job::with(['category', 'organization', 'jobSource:id,name,slug,base_url'])
            ->where('is_active', true)
            ->where(function ($q) use ($cutoff) {
                $q->whereNull('deadline')->orWhere('deadline', '>=', $cutoff);
            });

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('organization_name', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        $matched = $query->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->limit(400)
            ->get()
            ->filter(fn (Job $job) => JobMatcherService::matchesUser($job, $user))
            ->values();

        $perPage = min(max((int) $request->input('per_page', 30), 1), 100);
        $page = max((int) $request->input('page', 1), 1);

        $paginator = new LengthAwarePaginator(
            $matched->forPage($page, $perPage)->values(),
            $matched->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return response()->json($paginator);
    }
}
