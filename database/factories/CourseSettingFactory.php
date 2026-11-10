<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseSetting>
 */
class CourseSettingFactory extends Factory
{
    /**
     * Définition par défaut du modèle CourseSetting.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'geo_lat' => -4.3267,
            'geo_lng' => 15.3022,
            'geo_radius_m' => 100,
            'geo_max_accuracy_m' => 50,
            'grading_tolerance_minutes' => 30,
            'grading_step_minutes' => 30,
            'grading_penalty_half_points' => 2,
            'grading_max' => 10,
            'absence_threshold_minutes' => null,
            'qr_ttl_seconds' => 15,
            'qr_grace_slots' => 1,
        ];
    }
}
