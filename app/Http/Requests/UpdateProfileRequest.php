<?php

namespace App\Http\Requests;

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
        $user = $this->user();

        $rules = [
            'last_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'], // 2 Mo max (Section 9)
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        // Seul le titulaire peut modifier l'e-mail ou les réglages du cours
        if ($user->isTeacher()) {
            $rules['email'] = ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user->id)];
            $rules['course_title'] = ['nullable', 'string', 'max:150'];
            $rules['course_code'] = ['nullable', 'string', 'max:50'];
            $rules['course_promotion'] = ['nullable', 'string', 'max:100'];
            $rules['academic_year'] = ['nullable', 'string', 'max:20'];
        }

        return $rules;
    }
}
