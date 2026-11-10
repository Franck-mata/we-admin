<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Mot de passe haché réutilisé par défaut.
     */
    protected static ?string $password;

    /**
     * Définition par défaut de l'utilisateur.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role' => 'student',
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Secret123!'),
            'last_name' => fake()->lastName(),
            'middle_name' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'avatar_path' => null,
            'must_change_password' => false,
            'profile_confirmed_at' => now(),
            'is_active' => true,
            'last_login_at' => null,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * État : Titulaire du cours.
     */
    public function teacher(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'teacher',
        ]);
    }

    /**
     * État : Chef de promotion (CP).
     */
    public function cp(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'cp',
            'profile_confirmed_at' => null,
            'must_change_password' => true,
        ]);
    }

    /**
     * État : Chef de promotion adjoint (CPA).
     */
    public function cpa(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'cpa',
            'profile_confirmed_at' => null,
            'must_change_password' => true,
        ]);
    }

    /**
     * État : Étudiant classique.
     */
    public function student(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'student',
        ]);
    }

    /**
     * État : E-mail non vérifié.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
