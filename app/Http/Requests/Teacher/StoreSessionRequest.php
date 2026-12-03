<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StoreSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'teacher';
    }

    public function rules(): array
    {
        // action: "open_now" ou "schedule"
        return [
            'action' => ['required', 'in:open_now,schedule'],
            'course_id' => ['required', 'exists:courses,id'],
            'auditoire_id' => ['nullable', 'exists:auditoires,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'opens_at' => ['nullable', 'date', 'before_or_equal:starts_at'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'radius_m' => ['nullable', 'numeric', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'starts_at.required' => 'L\'heure de début du cours est obligatoire.',
            'ends_at.required' => 'L\'heure de fin du cours est obligatoire.',
            'ends_at.after' => 'L\'heure de fin doit être postérieure à l\'heure de début.',
            'opens_at.before_or_equal' => 'L\'heure d\'ouverture des scans doit précéder ou égaler le début du cours.',
        ];
    }
}
