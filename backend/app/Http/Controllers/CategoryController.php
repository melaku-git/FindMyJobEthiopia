<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $cutoff = now()->subDays(1)->toDateString();

        return response()->json(
            Category::withCount([
                'jobs' => function ($query) use ($cutoff) {
                    $query->where('is_active', true)
                        ->where(function ($q) use ($cutoff) {
                            $q->whereNull('deadline')
                                ->orWhere('deadline', '>=', $cutoff);
                        });
                },
            ])
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'keywords', 'icon', 'color'])
        );
    }
}
