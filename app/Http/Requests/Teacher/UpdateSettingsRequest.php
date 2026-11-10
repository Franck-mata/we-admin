<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'teacher';
    }

    public function rules(): array
    {
        return [
            'geo_lat' => ['required', 'numeric', 'between:-90,90'],
            'geo_lng' => ['required', 'numeric', 'between:-180,180'],
            'geo_radius_m' => ['required', 'integer', 'min:10', 'max:5000'],
            'geo_max_accuracy_m' => ['required', 'integer', 'min:5', 'max:500'],
            'grading_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'grading_step_minutes' => ['required', 'integer', 'min:1', 'max:240'],
            'grading_penalty_half_points' => ['required', 'integer', 'min:1', 'max:20'],
            'grading_max' => ['required', 'numeric', 'min:1', 'max:100'],
            'absence_threshold_minutes' => ['nullable', 'integer', 'min:1', 'max:480'],
            'qr_ttl_seconds' => ['required', 'integer', 'min:5', 'max:120'],
            'qr_grace_slots' => ['required', 'integer', 'min:0', 'max:5'],
        ];
    }
}
