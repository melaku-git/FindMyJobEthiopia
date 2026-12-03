<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JobFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => 'nullable|integer|exists:categories,id',
            'categories' => 'nullable|string|max:255',
            'keywords' => 'nullable|string|max:500',
            'sector' => 'nullable|string|in:NGO,UN,Government,Private,International',
            'source' => 'nullable|string|max:50',
            'qualification' => 'nullable|string|max:100',
            'experience' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:100',
            'fresh_graduate' => 'nullable',
            'search' => 'nullable|string|max:255',
            'sort_by' => 'nullable|string|in:posted_at,deadline,view_count,created_at,title',
            'sort_dir' => 'nullable|string|in:asc,desc',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:200',
        ];
    }
}
