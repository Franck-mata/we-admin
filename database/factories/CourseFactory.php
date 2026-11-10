<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Définition par défaut du modèle Course.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Programmation Web & Bases de Données',
            'code' => 'DEV-301',
            'teacher_id' => User::factory()->teacher(),
            'institution_name' => 'ISIPA Shaumba',
            'academic_year' => '2025-2026',
        ];
    }
}
