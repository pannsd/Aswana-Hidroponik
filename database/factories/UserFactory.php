<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->name(),
            'role' => fake()->randomElement(['owner', 'pekerja']),
            'password' => static::$password ??= Hash::make('password'),
        ];
    }
}
