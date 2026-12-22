<?php

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => ['sometimes', 'string', 'min:3', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:160', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^\+?20[0-9]{10}$|^01[0125][0-9]{8}$/', Rule::unique('users', 'phone')->ignore($userId)],
            'locale' => ['sometimes', 'in:ar,en'],
            'grade_id' => ['sometimes', 'integer', 'exists:grades,id'],
            'governorate' => ['sometimes', 'nullable', 'string', 'max:80'],
        ];
    }
}
