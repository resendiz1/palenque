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
    protected static ?string $password;

    public function definition(): array
    {
        $first = fake()->firstName();
        $last = fake()->lastName();

        return [
            'name' => $first.' '.$last,
            'first_name' => $first,
            'last_name' => $last,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => fake()->numerify('+52 55 #### ####'),
            'birthdate' => fake()->dateTimeBetween('-60 years', '-21 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(['Masculino', 'Femenino', 'Otro', 'Prefiero no decirlo']),
            'address' => fake()->address(),
            'bio' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function blocked(?string $reason = 'Bloqueado por administración.'): static
    {
        return $this->state(fn () => [
            'blocked_at' => now(),
            'blocked_reason' => $reason,
        ]);
    }
}
