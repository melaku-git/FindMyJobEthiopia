<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Category::withCount(['jobs' => fn ($query) => $query->activeOpen()])
                ->orderBy('name')
                ->get(['id', 'name', 'slug', 'keywords', 'icon', 'color'])
        );
    }
}
