<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::withCount([
            'jobs' => fn ($q) => $q->where('is_active', true)
                ->where(function ($sub) {
                    $sub->whereNull('deadline')->orWhere('deadline', '>=', now()->toDateString());
                }),
        ])->orderBy('name')->get();

        return response()->json($categories);
    }
}
