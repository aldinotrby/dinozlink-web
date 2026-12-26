<?php

namespace Database\Factories;

use App\Models\Shortlink;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shortlink>
 */
class ShortlinkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'public_id' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'code' => Str::lower(Str::random(7)),
            'destination_url' => 'https://example.com/tujuan',
            'title' => fake()->sentence(3),
            'notes' => null,
            'status' => 'active',
            'expires_at' => null,
        ];
    }
}
