<?php

namespace Database\Factories;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Models\Movement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Movement>
 */
class MovementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => MovementType::Deposito,
            'amount' => fake()->randomElement([100, 200, 500, 1000]),
            'method' => 'Saldo',
            'status' => MovementStatus::Pendiente,
            'reference' => null,
        ];
    }
}
