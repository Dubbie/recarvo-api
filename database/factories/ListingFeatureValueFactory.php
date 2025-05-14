<?php

namespace Database\Factories;

use App\Models\Feature;
use App\Models\FeatureOption;
use App\Models\Listing;
use App\Models\ListingFeatureValue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ListingFeatureValue>
 */
class ListingFeatureValueFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $listing = Listing::factory()->create(); // Or get existing
        $feature = Feature::inRandomOrder()->first() ?? Feature::factory()->create(); // Ensure features exist

        $attributes = [
            'listing_id' => $listing->id,
            'feature_id' => $feature->id,
        ];

        switch ($feature->value_type) {
            case 'boolean':
                $attributes['boolean_value'] = $this->faker->boolean;
                break;
            case 'text':
                $attributes['text_value'] = $this->faker->sentence;
                break;
            case 'number':
                $attributes['text_value'] = $this->faker->numberBetween(1, 100);
                break;
            case 'date':
                $attributes['text_value'] = $this->faker->date();
                break;
            case 'select_single':
                $option = FeatureOption::where('feature_id', $feature->id)->inRandomOrder()->first()
                    ?? FeatureOption::factory()->create(['feature_id' => $feature->id]);
                $attributes['selected_option_id'] = $option->id;
                break;
            case 'select_multiple':
                break;
        }
        return $attributes;
    }

    public function configure()
    {
        return $this->afterCreating(function (ListingFeatureValue $value) {
            if ($value->feature->value_type === 'select_multiple') {
                $options = FeatureOption::where('feature_id', $value->feature_id)
                    ->inRandomOrder()
                    ->limit($this->faker->numberBetween(1, 3)) // Select 1 to 3 options
                    ->get();
                if ($options->isEmpty() && Feature::find($value->feature_id)) { // Ensure options can be created if none exist for the feature
                    $options = FeatureOption::factory(2)->create(['feature_id' => $value->feature_id]);
                }
                $value->multipleSelectedOptions()->attach($options->pluck('id'));
            }
        });
    }
}
