<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'department' => 'nullable|string|max:100',
            'departments' => 'nullable|array|max:10',
            'departments.*' => 'string|max:100',
            'qualification' => 'nullable|string|max:50',
            'experience_level' => 'nullable|string|max:50',
            'preferred_location' => 'nullable|string|max:100',
        ];
    }
}
