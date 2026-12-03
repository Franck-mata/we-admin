<?php

namespace Database\Factories;

use App\Models\Auditoire;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Auditoire>
 */
class AuditoireFactory extends Factory
{
    protected $model = Auditoire::class;

    public function definition(): array
    {
        $code = strtoupper($this->faker->unique()->lexify('???')).$this->faker->numberBetween(1, 4);

        return [
            'code' => $code,
            'name' => "Promotion {$code}",
            'description' => "Auditoire {$code} ISIPA Shaumba",
            'is_active' => true,
            'created_by_user_id' => null,
        ];
    }
}
