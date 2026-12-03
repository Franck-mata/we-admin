<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCpAccountRequest extends FormRequest
{
    /**
     * Seul le titulaire est autorisé à créer un compte CP/CPA (RM-16).
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isTeacher();
    }

    /**
     * Règles de validation pour la création d'un compte CP ou CPA.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', 'in:cp,cpa'],
            'auditoire_id' => ['nullable', 'exists:auditoires,id'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'main_course_title' => ['nullable', 'string', 'max:150'],
            'last_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    /**
     * Messages personnalisés.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.required' => 'Le rôle (CP ou CPA) est obligatoire.',
            'role.in' => 'Le rôle sélectionné est invalide.',
            'last_name.required' => 'Le nom est obligatoire.',
            'first_name.required' => 'Le prénom est obligatoire.',
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'L\'adresse e-mail doit être valide.',
            'email.unique' => 'Cette adresse e-mail est déjà attribuée.',
            'password.required' => 'Le mot de passe provisoire est obligatoire.',
            'password.min' => 'Le mot de passe doit comporter au moins 8 caractères.',
        ];
    }
}
