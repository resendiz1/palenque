<?php

namespace Database\Factories;

use App\Enums\StreamRoundStatus;
use App\Enums\StreamStatus;
use App\Models\Stream;
use App\Models\StreamRound;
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
            'left_color' => 'rojo',
            'right_color' => 'verde',
            'red_participant' => fake()->name(),
            'green_participant' => fake()->name(),
            'start_at' => now()->addHours(fake()->numberBetween(-4, 4)),
            'status' => StreamStatus::Programada,
            'commission_rate' => 10,
        ];
    }

    public function live(): static
    {
        return $this->state(fn () => [
            'status' => StreamStatus::EnVivo,
            'start_at' => now()->subMinutes(20),
        ])->afterCreating(function (Stream $stream): void {
            StreamRound::factory()->for($stream)->create([
                'number' => 1,
                'status' => StreamRoundStatus::ApuestasAbiertas,
                'opened_at' => now(),
            ]);
        });
    }

    public function confirming(): static
    {
        return $this->state(fn () => [
            'status' => StreamStatus::EnVivo,
            'start_at' => now()->subMinutes(50),
        ])->afterCreating(function (Stream $stream): void {
            StreamRound::factory()->for($stream)->create([
                'number' => 1,
                'status' => StreamRoundStatus::ConfirmandoGanador,
                'opened_at' => now()->subMinutes(30),
                'closed_at' => now(),
            ]);
        });
    }

    public function finished(): static
    {
        return $this->state(fn () => [
            'status' => StreamStatus::Finalizada,
            'finished_at' => now()->subHour(),
        ])->afterCreating(function (Stream $stream): void {
            StreamRound::factory()->for($stream)->create([
                'number' => 1,
                'status' => StreamRoundStatus::Finalizada,
                'opened_at' => now()->subHours(2),
                'closed_at' => now()->subHour()->subMinutes(5),
                'finished_at' => now()->subHour(),
            ]);
        });
    }
}
