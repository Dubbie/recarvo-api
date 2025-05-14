<?php

namespace Database\Factories;

use App\Models\Listing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ListingImage>
 */
class ListingImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'image_path' => 'seed_images/' . $this->faker->numberBetween(1, 6) . '.jpg',
            'is_primary' => false, // Handle primary separately or in a state
            'order' => $this->faker->numberBetween(0, 5),
            'alt_text' => $this->faker->sentence,
        ];
    }

    public function primary(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'is_primary' => true,
                'order' => 0,
            ];
        });
    }
}
