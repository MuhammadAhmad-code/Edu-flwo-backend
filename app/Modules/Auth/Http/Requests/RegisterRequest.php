<?php

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required_without:phone', 'nullable', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['required_without:email', 'nullable', 'string', 'regex:/^\+?20[0-9]{10}$|^01[0125][0-9]{8}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'grade_id' => ['required', 'integer', 'exists:grades,id'],
            'governorate' => ['nullable', 'string', 'max:80'],
            'locale' => ['nullable', 'in:ar,en'],
        ];
    }
}
