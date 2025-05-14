<?php

namespace Database\Factories;

use App\Models\BodyType;
use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Color;
use App\Models\DriveType;
use App\Models\Feature;
use App\Models\FuelType;
use App\Models\Listing;
use App\Models\ListingFeatureValue;
use App\Models\Transmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Log;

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
            'USD' => ['min' => 500000, 'max' => 10000000],
            'EUR' => ['min' => 450000, 'max' => 9000000],
            'HUF' => ['min' => 200000, 'max' => 30000000],
        ];
        $selectedCurrency = $this->faker->randomElement(array_keys($currencies));
        $priceAmount = $this->faker->numberBetween(
            $currencies[$selectedCurrency]['min'],
            $currencies[$selectedCurrency]['max']
        );

        $brand = Brand::where('is_rare', false)->inRandomOrder()->first() ?? Brand::factory()->create();
        $carModel = CarModel::where('brand_id', $brand->id)->inRandomOrder()->first() ?? CarModel::factory(['brand_id' => $brand])->create();

        $title = $brand->name . ' ' . $carModel->name;
        $hasVersion = $this->faker->randomElement([true, false]);
        $carVersion = null;
        $cubicCapacity = $this->faker->randomElement([1598, 1998, 2499, 2997, 4999]);
        $engineDisplacement = round($cubicCapacity / 1000, 1) . 'L';

        if ($hasVersion) {
            // Generate something believeable
            $trim = $this->faker->randomElement(['GT', 'Sport', 'LX', 'EX', 'ELX', 'GTI', 'RS', 'S']);
            $valveCount = $this->faker->randomElement([8, 16]);
            $carVersion = sprintf('%s %s %sv', $engineDisplacement, $trim, $valveCount);
        }

        $firstRegYear = $this->faker->numberBetween(2000, now()->year);
        $firstRegMonth = ($firstRegYear == now()->year) ?
            $this->faker->numberBetween(1, now()->month) :
            $this->faker->numberBetween(1, 12);
        $isNew = $this->faker->boolean(10);
        $wasDamaged = $isNew ? false : $this->faker->boolean(10);
        $user = User::inRandomOrder()->first() ?? User::factory()->create();

        return [
            'user_id' => $user->id,
            'title' => $title,
            'car_version' => $carVersion,
            'description' => $this->faker->realText(),
            'price_amount' => $priceAmount,
            'currency_code' => $selectedCurrency,
            'first_registration_year' => $firstRegYear,
            'first_registration_month' => $firstRegMonth,
            'number_of_owners' => $this->faker->numberBetween(1, 5),
            'mileage' => $this->faker->numberBetween(1000, 200000),
            'vin' => $this->faker->unique()->bothify('?#?#?#?#?#?#?#?#?'), // Simple VIN
            'engine_cubic_capacity' => $cubicCapacity,
            'horsepower' => $this->faker->numberBetween(90, 500),
            'number_of_doors' => $this->faker->randomElement([2, 4, 5]),
            'number_of_seats' => $this->faker->randomElement([2, 4, 5, 7]),
            'gear_count' => $this->faker->randomElement([null, 5, 6]),
            'location_city' => $this->faker->city,
            'location_region' => $this->faker->state,
            'location_country_code' => 'HU',
            'status' => 'available',
            'contact_phone' => $this->faker->phoneNumber,
            'contact_email' => $this->faker->email,
            'brand_id' => $brand,
            'car_model_id' => $carModel,
            'is_new' => $isNew,
            'was_damaged' => $wasDamaged,
            'fuel_type_id' => FuelType::inRandomOrder()->first()?->id ?? FuelType::factory(),
            'transmission_id' => Transmission::inRandomOrder()->first()?->id ?? Transmission::factory(),
            'body_type_id' => BodyType::inRandomOrder()->first()?->id ?? BodyType::factory(),
            'drive_type_id' => DriveType::inRandomOrder()->first()?->id ?? DriveType::factory(),
            'exterior_color_id' => Color::inRandomOrder()->first()?->id ?? Color::factory(),
            'interior_color_id' => Color::inRandomOrder()->first()?->id ?? Color::factory(),
            'published_at' => $this->faker->optional(0.8)->dateTimeThisYear(), // 80% chance to be published
        ];
    }

    public function withRandomFeatures(int $count = 5): Factory
    {
        return $this->afterCreating(function (Listing $listing) use ($count) {
            $features = Feature::inRandomOrder()->limit($count)->get();
            foreach ($features as $feature) {
                $valueData = ['listing_id' => $listing->id, 'feature_id' => $feature->id];
                switch ($feature->value_type) {
                    case 'boolean':
                        $valueData['boolean_value'] = $this->faker->boolean;
                        break;
                    case 'text':
                        $valueData['text_value'] = $this->faker->words(3, true);
                        break;
                    case 'number':
                        $valueData['text_value'] = $this->faker->numberBetween(1, 1000);
                        break;
                    case 'date':
                        $valueData['text_value'] = $this->faker->date();
                        break;
                    case 'select_single':
                        $option = $feature->options()->inRandomOrder()->first();
                        if ($option) $valueData['selected_option_id'] = $option->id;
                        // else: no options for this feature, skip or create one
                        break;
                    // select_multiple will be handled by ListingFeatureValueFactory's configure method
                    // if we use ListingFeatureValue::factory()->create() for each.
                    // Or, more directly here:
                    case 'select_multiple':
                        // Create the base ListingFeatureValue, then attach options
                        $listingFeatureValue = ListingFeatureValue::create($valueData);
                        $optionsToAttach = $feature->options()->inRandomOrder()->limit($this->faker->numberBetween(1, $feature->options()->count() > 0 ? min(3, $feature->options()->count()) : 0))->pluck('id');
                        if ($optionsToAttach->isNotEmpty()) {
                            $listingFeatureValue->multipleSelectedOptions()->attach($optionsToAttach);
                        }
                        continue 2; // Skip the generic ListingFeatureValue::create at the end of loop for this type
                }
                if ($feature->value_type !== 'select_multiple') { // Avoid double creation for multi-select
                    ListingFeatureValue::create($valueData);
                }
            }
        });
    }
}
