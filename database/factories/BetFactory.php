<?php

namespace Database\Factories;

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Models\Bet;
use App\Models\Stream;
use App\Models\StreamRound;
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
            'stream_round_id' => function (array $attributes) {
                $stream = Stream::query()->find($attributes['stream_id']);

                return StreamRound::query()->firstOrCreate(
                    ['stream_id' => $attributes['stream_id'], 'number' => 1],
                    [
                        'status' => $stream?->status?->value === 'en_vivo' ? 'apuestas_abiertas' : ($stream?->status?->value === 'finalizada' ? 'finalizada' : 'apuestas_abiertas'),
                        'opened_at' => now(),
                    ]
                )->id;
            },
            'user_id' => User::factory(),
            'side' => fake()->randomElement(BetSide::cases()),
            'amount' => fake()->randomElement([100, 200, 500, 1000]),
            'status' => BetStatus::Pendiente,
        ];
    }
}
