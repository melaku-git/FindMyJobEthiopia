<?php

namespace App\Http\Controllers;

use App\Models\JobSource;
use Illuminate\Http\JsonResponse;

class JobSourceController extends Controller
{
    public function index(): JsonResponse
    {
        $cutoff = now()->subDays(1)->toDateString();

        $sources = JobSource::active()
            ->withCount([
                'jobs' => function ($query) use ($cutoff) {
                    $query->where('is_active', true)
                        ->where(function ($q) use ($cutoff) {
                            $q->whereNull('deadline')
                                ->orWhere('deadline', '>=', $cutoff);
                        });
                },
            ])
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'slug',
                'base_url',
                'type',
                'default_sector',
                'default_location',
                'last_scraped_at',
                'last_scraped_count',
            ]);

        return response()->json($sources);
    }
}
