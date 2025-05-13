<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Feature>
 */
class FeatureFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->unique()->words(2, true); // Generates a unique two-word name
        return [
            'name' => Str::title($name), // Ensure 'name' is provided
            'slug' => Str::slug($name), // Slug is generated from name
            'description' => $this->faker->optional()->sentence,
        ];
    }
}
