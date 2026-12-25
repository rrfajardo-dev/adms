<?php

namespace Database\Factories;

use App\Models\Office;
use App\Models\Rank;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'acct_nr' => fake()->unique()->numerify('#######'),
            'fname' => fake()->firstName(),
            'mname' => fake()->lastName(),
            'lname' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= 'password',
            'rank_id' => Rank::query()->value('id') ?? Rank::create(['rank' => 'Patrolman', 'code' => 'Pat'])->id,
            'office_id' => Office::query()->value('id') ?? Office::create(['name' => 'Regional Headquarters', 'code' => 'RHQ'])->id,
            'status' => 'Active',
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
