<?php

namespace Database\Factories;

use App\Models\RoomComment;
use App\Models\Stream;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomComment>
 */
class RoomCommentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stream_id' => Stream::factory(),
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
