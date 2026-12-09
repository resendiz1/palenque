<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wallet>
 */
class WalletFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'available_balance' => 8500,
            'held_balance' => 0,
        ];
    }

    public function withBalances(float $available, float $held = 0): static
    {
        return $this->state(fn () => [
            'available_balance' => $available,
            'held_balance' => $held,
        ]);
    }
}
