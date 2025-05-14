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
        $currencies = [
            'USD' => ['min' => 500000, 'max' => 10000000],   // $5,000.00 to $100,000.00
            'EUR' => ['min' => 450000, 'max' => 9000000],    // €4,500.00 to €90,000.00
            'HUF' => ['min' => 200000, 'max' => 90000000],   // 1,500,000 HUF to 30,000,000 HUF (as integers)
        ];
        $selectedCurrency = $this->faker->randomElement(array_keys($currencies));
        $priceAmount = $this->faker->numberBetween(
            $currencies[$selectedCurrency]['min'],
            $currencies[$selectedCurrency]['max']
        );

        $brand = Brand::inRandomOrder()->first() ?? Brand::factory();
        $carModel = CarModel::where('brand_id', $brand->id)->inRandomOrder()->first() ?? CarModel::factory(['brand_id' => $brand])->create();

        $title = $brand->name . ' ' . $carModel->name;
        $hasVersion = $this->faker->randomElement([true, false]);
        $carVersion = null;

        if ($hasVersion) {
            // Generate something believeable
            $engine = $this->faker->randomElement(['1.6L', '2.0', '2.5', '3.0', '5.0']);
            $trim = $this->faker->randomElement(['GT', 'Sport', 'LX', 'EX', 'ELX', 'GTI', 'RS', 'S']);
            $valveCount = $this->faker->randomElement([8, 16]);
            $carVersion = sprintf('%s %s %s', $engine, $trim, $valveCount);
        }

        return [
            'user_id' => User::factory(),
            'title' => $title,
            'car_version' => $carVersion,
            'description' => $this->faker->paragraphs(3, true),
            'price_amount' => $priceAmount,
            'currency_code' => $selectedCurrency,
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
            'brand_id' => $brand,
            'car_model_id' => $carModel,
            'is_new' => $this->faker->randomElement([true, false]),
            'fuel_type_id' => FuelType::inRandomOrder()->first()?->id ?? FuelType::factory(),
            'transmission_id' => Transmission::inRandomOrder()->first()?->id ?? Transmission::factory(),
            'body_type_id' => BodyType::inRandomOrder()->first()?->id ?? BodyType::factory(),
            'exterior_color_id' => Color::inRandomOrder()->first()?->id ?? Color::factory(),
            'interior_color_id' => Color::inRandomOrder()->first()?->id ?? Color::factory(),
            'published_at' => $this->faker->optional(0.8)->dateTimeThisYear(), // 80% chance to be published
        ];
    }
}
