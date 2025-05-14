<?php

namespace Tests\Feature\Services;

use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use App\Services\ListingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ListingService $listingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->listingService = $this->app->make(ListingService::class);
        $this->artisan('db:seed', ['--class' => 'LookupDataSeeder']);
    }

    public function test_create_method_correctly_creates_a_listing_and_associates_data()
    {
        Storage::fake('public');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        $user = User::factory()->create();
        Auth::shouldReceive('id')->andReturn($user->id); // Mock Auth facade

        $validData = [
            'title' => 'Service Test Car',
            'description' => 'Detailed description.',
            'price_amount' => 50000, // 500.00 eur
            'currency_code' => 'EUR',
            'first_registration_year' => 2021,
            'first_registration_month' => 1,
            'mileage' => 12000,
            'location_city' => 'ServiceCity',
            'brand_id' => \App\Models\Brand::first()->id,
            'car_model_id' => \App\Models\CarModel::where('brand_id', \App\Models\Brand::first()->id)->first()->id,
            'fuel_type_id' => \App\Models\FuelType::first()->id,
            'transmission_id' => \App\Models\Transmission::first()->id,
            'published_at' => now()->toDateTimeString(),
            'feature_ids' => [\App\Models\Feature::factory()->create()->id],
            'images' => [UploadedFile::fake()->image('service_car.jpg')],
            'images_meta' => [['is_primary' => true, 'alt_text' => 'Main view']]
        ];

        $listing = $this->listingService->create($validData);

        $this->assertInstanceOf(Listing::class, $listing);
        $this->assertEquals('Service Test Car', $listing->title);
        $this->assertEquals($user->id, $listing->user_id);
        $this->assertEquals(50000 * 100, $listing->price_amount);
        $this->assertEquals('EUR', $listing->currency_code);
        $this->assertEquals('available', $listing->status);

        $this->assertCount(1, $listing->features);
        $this->assertCount(1, $listing->images);
        $disk->assertExists($listing->images->first()->image_path);
    }

    public function test_create_method_sets_status_to_scheduled_if_published_at_is_future()
    {
        $user = User::factory()->create();
        Auth::shouldReceive('id')->andReturn($user->id);

        $validData = [
            'title' => 'Scheduled Car',
            'price_amount' => 100,
            'currency_code' => 'USD',
            'first_registration_year' => 2020,
            'first_registration_month' => 1,
            'mileage' => 100,
            'location_city' => 'City',
            'brand_id' => \App\Models\Brand::first()->id,
            'car_model_id' => \App\Models\CarModel::where('brand_id', \App\Models\Brand::first()->id)->first()->id,
            'fuel_type_id' => \App\Models\FuelType::first()->id,
            'transmission_id' => \App\Models\Transmission::first()->id,
            'published_at' => now()->addDay()->toDateTimeString(), // Future date
        ];

        $listing = $this->listingService->create($validData);
        $this->assertEquals('scheduled', $listing->status);
    }

    public function test_update_method_correctly_updates_listing_data()
    {
        $user = User::factory()->create();
        $listing = Listing::factory()->create(['user_id' => $user->id, 'price_amount' => 10000, 'currency_code' => 'USD']);
        Auth::shouldReceive('id')->andReturn($user->id); // For any Auth checks if they were in service

        $updateData = [
            'title' => 'Updated Title by Service',
            'price_amount' => 150, // $150.00
            'currency_code' => 'USD', // Important to provide for price conversion
            'feature_ids' => [\App\Models\Feature::factory()->create()->id],
        ];

        $updatedListing = $this->listingService->update($listing, $updateData);

        $this->assertEquals('Updated Title by Service', $updatedListing->title);
        $this->assertEquals(150 * 100, $updatedListing->price_amount); // $150 in cents
        $this->assertCount(1, $updatedListing->features);
    }

    public function test_get_all_method_applies_filters_correctly()
    {
        $brand1 = \App\Models\Brand::factory()->create();
        $brand2 = \App\Models\Brand::factory()->create();

        Listing::factory()->create(['brand_id' => $brand1->id, 'first_registration_year' => 2020, 'first_registration_month' => 1, 'status' => 'available', 'published_at' => now()]);
        Listing::factory()->create(['brand_id' => $brand2->id, 'first_registration_year' => 2021, 'first_registration_month' => 1, 'status' => 'available', 'published_at' => now()]);
        Listing::factory()->create(['brand_id' => $brand1->id, 'first_registration_year' => 2020, 'first_registration_month' => 1, 'status' => 'draft']); // Should be filtered by 'active' scope

        // Test filter by brand_id
        $request = new Request(['brand_id' => $brand1->id]);
        $results = $this->listingService->getAll($request);
        $this->assertCount(1, $results);
        $this->assertEquals($brand1->id, $results->first()->brand_id);

        // Test filter by year
        $request = new Request(['min_year' => 2021]);
        $results = $this->listingService->getAll($request);
        $this->assertCount(1, $results);
        $this->assertEquals(2021, $results->first()->first_registration_year);
    }

    public function test_get_all_count_method_applies_filters_correctly()
    {
        $brand1 = \App\Models\Brand::factory()->create();
        $brand2 = \App\Models\Brand::factory()->create();

        Listing::factory()->create(['brand_id' => $brand1->id, 'first_registration_year' => 2020, 'first_registration_month' => 1, 'status' => 'available', 'published_at' => now()]);
        Listing::factory()->create(['brand_id' => $brand2->id, 'first_registration_year' => 2021, 'first_registration_month' => 1, 'status' => 'available', 'published_at' => now()]);
        Listing::factory()->create(['brand_id' => $brand1->id, 'first_registration_year' => 2020, 'first_registration_month' => 1, 'status' => 'draft']); // Should be filtered by 'active' scope

        // Test filter by brand_id
        $request = new Request(['brand_id' => $brand1->id]);
        $results = $this->listingService->getAll($request);
        $this->assertCount(1, $results);
        $this->assertEquals($brand1->id, $results->first()->brand_id);

        // Test filter by year
        $request = new Request(['min_year' => 2021]);
        $results = $this->listingService->getAllCount($request);
        $this->assertEquals(1, $results);
    }

    public function test_delete_image_method_removes_image_record_and_file()
    {
        Storage::fake('public');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        $listing = Listing::factory()->create();
        $imagePath = UploadedFile::fake()->image('to_delete.jpg')->store("listings/{$listing->id}", 'public');
        $listingImage = ListingImage::factory()->create(['listing_id' => $listing->id, 'image_path' => $imagePath]);

        $this->assertDatabaseHas('listing_images', ['id' => $listingImage->id]);
        $disk->assertExists($imagePath);

        $this->listingService->deleteImage($listingImage);

        $this->assertDatabaseMissing('listing_images', ['id' => $listingImage->id]);
        $disk->assertMissing($imagePath); // Model event handles this
    }
}
