<?php

namespace Database\Factories;

use App\Enums\StreamStatus;
use App\Models\Stream;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stream>
 */
class StreamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => '#'.fake()->unique()->numerify('00##'),
            'title' => 'Enfrentamiento '.fake()->numberBetween(1, 99),
            'red_participant' => fake()->name(),
            'green_participant' => fake()->name(),
            'start_at' => now()->addHours(fake()->numberBetween(-4, 4)),
            'status' => StreamStatus::Programada,
            'offers_open' => true,
            'commission_rate' => 10,
        ];
    }

    public function live(): static
    {
        return $this->state(fn () => [
            'status' => StreamStatus::EnVivo,
            'start_at' => now()->subMinutes(20),
        ]);
    }

    public function finished(): static
    {
        return $this->state(fn () => [
            'status' => StreamStatus::Finalizada,
            'offers_open' => false,
            'finished_at' => now()->subHour(),
        ]);
    }
}
