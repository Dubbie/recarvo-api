<?php

namespace Tests\Feature\ReferenceData;

use App\Models\BodyType;
use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Color;
use App\Models\Feature;
use App\Models\FuelType;
use App\Models\Transmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferenceDataControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed lookup data for these tests if not done globally or by other means
        $this->artisan('db:seed', ['--class' => 'LookupDataSeeder']);
        $this->artisan('db:seed', ['--class' => 'FeatureSystemSeeder']);
    }

    public function test_can_fetch_brands(): void
    {
        Brand::factory()->count(3)->create();
        $response = $this->getJson(route('reference.brands'));
        $response->assertStatus(200)
            ->assertJsonCount(Brand::count(), 'data') // Assuming LookupDataSeeder adds some
            ->assertJsonStructure(['data' => [['id', 'name', 'slug']]]);
    }

    public function test_can_fetch_brands_with_models_count(): void
    {
        $brand = Brand::factory()->hasCarModels(2)->create();
        Brand::factory()->create(); // Another brand without models

        $response = $this->getJson(route('reference.brands', ['with_models_count' => true]));
        $response->assertStatus(200)
            ->assertJsonFragment(['name' => $brand->name, 'car_models_count' => 2]);
    }


    public function test_can_fetch_car_models(): void
    {
        $brand = Brand::factory()->create();
        CarModel::factory()->count(2)->create(['brand_id' => $brand->id]);
        CarModel::factory()->count(1)->create(); // Different brand

        $response = $this->getJson(route('reference.car-models'));
        $response->assertStatus(200)
            ->assertJsonCount(CarModel::count(), 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'brand_id']]]);
    }

    public function test_can_fetch_car_models_for_a_specific_brand_by_id(): void
    {
        $brand1 = Brand::factory()->create();
        $brand2 = Brand::factory()->create();
        CarModel::factory()->count(2)->create(['brand_id' => $brand1->id]);
        CarModel::factory()->count(3)->create(['brand_id' => $brand2->id]);

        $response = $this->getJson(route('reference.car-models', ['brand_id' => $brand1->id]));
        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_can_fetch_car_models_for_a_specific_brand_by_slug(): void
    {
        $brand1 = Brand::factory()->create();
        CarModel::factory()->count(2)->create(['brand_id' => $brand1->id]);

        $response = $this->getJson(route('reference.car-models', ['brand_slug' => $brand1->slug]));
        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_can_fetch_fuel_types(): void
    {
        FuelType::factory()->count(3)->create();
        $response = $this->getJson(route('reference.fuel-types'));
        $response->assertStatus(200)
            ->assertJsonCount(FuelType::count(), 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'slug']]]);
    }

    public function test_can_fetch_transmissions(): void
    {
        Transmission::factory()->count(3)->create();
        $response = $this->getJson(route('reference.transmissions'));
        $response->assertStatus(200)
            ->assertJsonCount(Transmission::count(), 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'slug']]]);
    }

    public function test_can_fetch_body_types(): void
    {
        BodyType::factory()->count(3)->create();
        $response = $this->getJson(route('reference.body-types'));
        $response->assertStatus(200)
            ->assertJsonCount(BodyType::count(), 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'slug']]]);
    }

    public function test_can_fetch_colors(): void
    {
        Color::factory()->count(3)->create();
        $response = $this->getJson(route('reference.colors'));
        $response->assertStatus(200)
            ->assertJsonCount(Color::count(), 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'hex_code']]]);
    }

    public function test_can_fetch_all_filters_consolidated(): void
    {
        $response = $this->getJson(route('reference.all-filters'));
        $response->assertStatus(200)
            ->assertJsonStructure([
                'brands' => [['id', 'name']],
                'fuel_types' => [['id', 'name']],
                'transmissions' => [['id', 'name']],
                'body_types' => [['id', 'name']],
            ]);
    }

    public function test_can_fetch_feature_definitions(): void
    {
        $response = $this->getJson(route('reference.feature-definitions'));

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'slug',
                        'parent_id',
                        'features' => [
                            '*' => [
                                'id',
                                'name',
                                'slug',
                                'value_type',
                                'options' => [
                                    '*' => [
                                        'id',
                                        'value',
                                        'label',
                                    ]
                                ]
                            ]
                        ],
                        'children_categories' => []
                    ]
                ]
            ]);

        $response->assertJsonFragment(['slug' => 'cruise-control-type']);
        $response->assertJsonFragment(['value' => 'adaptive', 'label' => 'Adaptive Cruise Control']);
    }
}
