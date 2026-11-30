<?php

namespace Database\Factories;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idmenu' => fake()->unique()->numberBetween(1, 999999),
            'idutilisateur' => User::factory(),
            'nom' => fake()->words(3, true),
            'description' => fake()->paragraph(),
        ];
    }
}
