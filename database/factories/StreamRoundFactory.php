<?php

namespace Database\Factories;

use App\Enums\StreamRoundStatus;
use App\Models\Stream;
use App\Models\StreamRound;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StreamRound>
 */
class StreamRoundFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stream_id' => Stream::factory(),
            'number' => 1,
            'status' => StreamRoundStatus::ApuestasAbiertas,
            'opened_at' => now(),
        ];
    }

    public function confirming(): static
    {
        return $this->state(fn () => [
            'status' => StreamRoundStatus::ConfirmandoGanador,
            'closed_at' => now(),
        ]);
    }

    public function finished(): static
    {
        return $this->state(fn () => [
            'status' => StreamRoundStatus::Finalizada,
            'closed_at' => now()->subMinutes(10),
            'finished_at' => now(),
        ]);
    }
}
