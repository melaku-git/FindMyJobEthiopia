<?php

namespace App\Http\Controllers;

use App\Models\JobSource;
use Illuminate\Http\JsonResponse;

class JobSourceController extends Controller
{
    public function index(): JsonResponse
    {
        $sources = JobSource::active()
            ->withCount(['jobs' => fn ($query) => $query->activeOpen()])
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
