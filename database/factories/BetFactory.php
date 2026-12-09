<?php

namespace Database\Factories;

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Models\Bet;
use App\Models\Stream;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bet>
 */
class BetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stream_id' => Stream::factory(),
            'user_id' => User::factory(),
            'side' => fake()->randomElement(BetSide::cases()),
            'amount' => fake()->randomElement([100, 200, 500, 1000]),
            'status' => BetStatus::Pendiente,
        ];
    }
}
