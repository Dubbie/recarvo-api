<?php

namespace Database\Factories;

use App\Models\BodyType;
use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Color;
use App\Models\FuelType;
use App\Models\Transmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Listing>
 */
class ListingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => $this->faker->sentence(5),
            'description' => $this->faker->paragraphs(3, true),
            'price' => $this->faker->numberBetween(500000, 10000000), // In cents ($5k to $100k)
            'year' => $this->faker->numberBetween(2000, now()->year),
            'mileage' => $this->faker->numberBetween(1000, 200000),
            'vin' => $this->faker->unique()->bothify('?#?#?#?#?#?#?#?#?'), // Simple VIN
            'engine_displacement' => $this->faker->randomElement(['1.6L', '2.0L', '2.5L', '3.0L V6', '5.0L V8']),
            'horsepower' => $this->faker->numberBetween(90, 500),
            'number_of_doors' => $this->faker->randomElement([2, 4, 5]),
            'number_of_seats' => $this->faker->randomElement([2, 4, 5, 7]),
            'gear_count' => $this->faker->randomElement([null, 5, 6]),
            'location_city' => $this->faker->city,
            'location_region' => $this->faker->state,
            'location_country_code' => 'US',
            'status' => $this->faker->randomElement(['available', 'draft']),
            'contact_phone' => $this->faker->phoneNumber,
            'contact_email' => $this->faker->email,
            'brand_id' => Brand::inRandomOrder()->first()?->id ?? Brand::factory(),
            'car_model_id' => function (array $attributes) { // Ensure model belongs to brand
                return CarModel::where('brand_id', $attributes['brand_id'])->inRandomOrder()->first()?->id ?? CarModel::factory(['brand_id' => $attributes['brand_id']]);
            },
            'fuel_type_id' => FuelType::inRandomOrder()->first()?->id ?? FuelType::factory(),
            'transmission_id' => Transmission::inRandomOrder()->first()?->id ?? Transmission::factory(),
            'body_type_id' => BodyType::inRandomOrder()->first()?->id ?? BodyType::factory(),
            'exterior_color_id' => Color::inRandomOrder()->first()?->id ?? Color::factory(),
            'interior_color_id' => Color::inRandomOrder()->first()?->id ?? Color::factory(),
            'published_at' => $this->faker->optional(0.8)->dateTimeThisYear(), // 80% chance to be published
        ];
    }
}
