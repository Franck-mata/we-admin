<?php

namespace Database\Factories;

use App\Models\ClassSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<ClassSession>
 */
class ClassSessionFactory extends Factory
{
    /**
     * Définition par défaut du modèle ClassSession.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = Carbon::today()->setTime(8, 0, 0);
        $opensAt = (clone $startsAt)->subMinutes(30); // 07:30
        $endsAt = (clone $startsAt)->addHours(4); // 12:00

        return [
            'course_id' => Course::factory(),
            'opens_at' => $opensAt,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'scheduled',
            'closed_at' => null,
            'qr_secret' => Str::random(64),
            'created_by' => User::factory()->teacher(),
        ];
    }

    /**
     * Séance en cours (open).
     */
    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'opens_at' => Carbon::now()->subMinutes(15),
            'starts_at' => Carbon::now()->subMinutes(10),
            'ends_at' => Carbon::now()->addHours(3),
            'status' => 'open',
            'closed_at' => null,
        ]);
    }

    /**
     * Séance programmée dans le futur.
     */
    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'opens_at' => Carbon::tomorrow()->setTime(7, 30),
            'starts_at' => Carbon::tomorrow()->setTime(8, 0),
            'ends_at' => Carbon::tomorrow()->setTime(12, 0),
            'status' => 'scheduled',
            'closed_at' => null,
        ]);
    }

    /**
     * Séance clôturée.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'opens_at' => Carbon::yesterday()->setTime(7, 30),
            'starts_at' => Carbon::yesterday()->setTime(8, 0),
            'ends_at' => Carbon::yesterday()->setTime(12, 0),
            'status' => 'closed',
            'closed_at' => Carbon::yesterday()->setTime(12, 0),
        ]);
    }

    /**
     * Séance annulée.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }
}
