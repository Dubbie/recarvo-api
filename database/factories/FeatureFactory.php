<?php

namespace Database\Factories;

use App\Models\FeatureCategory;
use App\Models\FeatureOption;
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
        $name = $this->faker->unique()->words(mt_rand(1, 3), true);
        return [
            // Ensure a FeatureCategory always exists or is created
            'feature_category_id' => FeatureCategory::factory(), // OR FeatureCategory::inRandomOrder()->first()->id if you seeded them
            'name' => Str::title($name),
            'slug' => Str::slug($name) . '-' . Str::random(4), // Ensure slug is unique globally
            'description' => $this->faker->optional()->sentence,
            'value_type' => $this->faker->randomElement(['boolean', 'text', 'number', 'date', 'select_single', 'select_multiple']),
            'is_required' => $this->faker->boolean(10), // 10% chance of being required
            'filter_type' => null, // Or set a default based on value_type
            'filter_options' => null, // Or set based on value_type
            'order' => $this->faker->numberBetween(0, 10),
        ];
    }

    public function booleanType(): Factory
    {
        return $this->state(fn(array $attributes) => ['value_type' => 'boolean', 'filter_type' => 'toggle']);
    }

    public function singleSelectType(): Factory
    {
        return $this->state(fn(array $attributes) => ['value_type' => 'select_single', 'filter_type' => 'dropdown'])
            ->has(FeatureOption::factory()->count(3), 'options'); // Auto-create some options
    }

    public function multiSelectType(): Factory
    {
        return $this->state(fn(array $attributes) => ['value_type' => 'select_multiple', 'filter_type' => 'checkbox_group'])
            ->has(FeatureOption::factory()->count(4), 'options'); // Auto-create some options
    }
}
