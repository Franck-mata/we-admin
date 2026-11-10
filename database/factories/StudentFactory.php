<?php

namespace Database\Factories;

use App\Models\Student;
use App\Services\NameNormalizer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Définition par défaut du modèle Student.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $lastName = fake()->lastName();
        $middleName = fake()->lastName();
        $firstName = fake()->firstName();

        return [
            'user_id' => null,
            'last_name' => $lastName,
            'middle_name' => $middleName,
            'first_name' => $firstName,
            'name_key' => NameNormalizer::generateKey($lastName, $middleName, $firstName),
            'enrolled_at' => now(),
            'created_by_user_id' => null,
        ];
    }

    /**
     * État : Non encore inscrit officiellement sur la liste du cours.
     */
    public function pendingEnrollment(): static
    {
        return $this->state(fn (array $attributes) => [
            'enrolled_at' => null,
        ]);
    }
}
