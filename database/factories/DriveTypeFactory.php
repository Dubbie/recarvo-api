<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\DriveType>
 */
class DriveTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = $this->faker->randomElement(['Első-Kerék Meghajtás', 'Hátsó-Kerék Meghajtás', 'Összkerék Meghajtás']);
        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'abbreviation' => $this->faker->randomElement(['FWD', 'RWD', 'AWD', null]),
        ];
    }
}
