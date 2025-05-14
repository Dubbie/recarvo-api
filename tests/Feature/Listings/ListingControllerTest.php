<?php

namespace Tests\Feature\Listings;

use App\Models\Brand;
use App\Models\CarModel;
use App\Models\DriveType;
use App\Models\Feature;
use App\Models\FuelType;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\Transmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Brand $brand;
    protected CarModel $carModel;
    protected FuelType $fuelType;
    protected Transmission $transmission;
    protected DriveType $driveType;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'LookupDataSeeder']); // Seed reference data

        $this->user = User::factory()->create();
        $this->brand = Brand::first() ?? Brand::factory()->create();
        $this->carModel = CarModel::where('brand_id', $this->brand->id)->first() ?? CarModel::factory()->create(['brand_id' => $this->brand->id]);
        $this->fuelType = FuelType::first() ?? FuelType::factory()->create();
        $this->transmission = Transmission::first() ?? Transmission::factory()->create();
        $this->driveType = DriveType::first() ?? DriveType::factory()->create();
    }

    private function getValidListingData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Test Car for Sale',
            'description' => 'A great test car with low mileage.',
            'price_amount' => 20000, // Assuming this is the actual value, service will convert
            'currency_code' => 'USD',
            'first_registration_year' => 2022,
            'first_registration_month' => 1,
            'mileage' => 15000,
            'location_city' => 'Testville',
            'brand_id' => $this->brand->id,
            'car_model_id' => $this->carModel->id,
            'fuel_type_id' => $this->fuelType->id,
            'drive_type_id' => $this->driveType->id,
            'transmission_id' => $this->transmission->id,
            'published_at' => now()->toDateTimeString(), // Publish immediately
            'status' => 'available', // Service might override based on published_at
        ], $overrides);
    }

    public function test_can_fetch_a_list_of_available_listings(): void
    {
        Listing::factory()->count(3)->create(['status' => 'available', 'published_at' => now()->subDay()]);
        Listing::factory()->create(['status' => 'draft']); // Should not be fetched
        Listing::factory()->create(['status' => 'sold']); // Should not be fetched by default active scope

        $response = $this->getJson(route('listings.index'));

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data') // Only available listings
            ->assertJsonStructure(['data' => [['id', 'title', 'price_formatted']], 'links', 'meta']);
    }

    public function test_can_fetch_a_single_available_listing(): void
    {
        $listing = Listing::factory()->create(['status' => 'available', 'published_at' => now()->subDay()]);

        $response = $this->getJson(route('listings.show', $listing));

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $listing->id)
            ->assertJsonPath('data.title', $listing->title);
    }

    public function test_cannot_fetch_a_draft_listing_publicly(): void
    {
        $listing = Listing::factory()->create(['status' => 'draft', 'user_id' => $this->user->id]);
        // Create another user to try and fetch
        $anotherUser = User::factory()->create();

        $this->actingAs($anotherUser, 'sanctum')
            ->getJson(route('listings.show', $listing))
            ->assertStatus(403); // Forbidden by policy

        // Owner should be able to view their draft
        $this->actingAs($this->user, 'sanctum')
            ->getJson(route('listings.show', $listing))
            ->assertStatus(200)
            ->assertJsonPath('data.id', $listing->id);
    }


    public function test_requires_authentication_to_create_a_listing(): void
    {
        $this->postJson(route('listings.store'), $this->getValidListingData())
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_create_a_listing_with_valid_data(): void
    {
        Storage::fake('public');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        $features = Feature::factory()->count(2)->create();

        $listingData = $this->getValidListingData([
            'feature_ids' => $features->pluck('id')->toArray(),
            'images' => [
                UploadedFile::fake()->image('car1.jpg', 600, 400),
                UploadedFile::fake()->image('car2.png', 600, 400),
            ],
            'images_meta' => [ // Meta for new images
                ['is_primary' => true, 'alt_text' => 'Front view'],
                ['is_primary' => false, 'alt_text' => 'Side view'],
            ]
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson(route('listings.store'), $listingData);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', $listingData['title'])
            ->assertJsonPath('data.user.id', $this->user->id)
            ->assertJsonCount(2, 'data.images')
            ->assertJsonCount(2, 'data.features');

        $this->assertDatabaseHas('listings', ['title' => $listingData['title'], 'user_id' => $this->user->id]);
        $createdListing = Listing::where('title', $listingData['title'])->first();
        $this->assertCount(2, $createdListing->images);
        $this->assertCount(2, $createdListing->features);
        $disk->assertExists($createdListing->images()->first()->image_path);
    }

    public function test_create_listing_validation_fires_for_invalid_data(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson(route('listings.store'), ['title' => 'Short']) // Missing many required fields
            ->assertStatus(422)
            ->assertJsonValidationErrors(['price_amount', 'currency_code', 'first_registration_year', 'mileage', 'location_city', 'brand_id']);
    }

    public function test_owner_can_update_their_listing(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->user->id]);
        $newTitle = 'Updated Awesome Car';
        $newPrice = 25000;

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson(route('listings.update', $listing), [
                'title' => $newTitle,
                'price_amount' => $newPrice, // Frontend sends main unit
                'currency_code' => 'EUR',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.title', $newTitle)
            ->assertJsonPath('data.price_amount', $newPrice * 100); // Service converts to cents

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'title' => $newTitle,
            'price_amount' => $newPrice * 100
        ]);
    }

    public function test_cannot_update_listing_if_not_owner(): void
    {
        $otherUser = User::factory()->create();
        $listing = Listing::factory()->create(['user_id' => $otherUser->id]);

        $this->actingAs($this->user, 'sanctum')
            ->putJson(route('listings.update', $listing), ['title' => 'Malicious Update'])
            ->assertStatus(403); // Forbidden by policy
    }

    public function test_owner_can_delete_their_listing(): void
    {
        Storage::fake('public');
        $listing = Listing::factory()->create(['user_id' => $this->user->id]);
        ListingImage::factory()->create(['listing_id' => $listing->id, 'image_path' => UploadedFile::fake()->image('test.jpg')->store('listings/' . $listing->id, 'public')]);

        $this->assertDatabaseHas('listings', ['id' => $listing->id]);
        $this->assertDatabaseCount('listing_images', 1);

        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson(route('listings.destroy', $listing));

        $this->assertDatabaseMissing('listings', ['id' => $listing->id]);

        // Check if image was deleted (due to cascade or model event)
        $this->assertDatabaseMissing('listing_images', ['listing_id' => $listing->id]);
    }

    public function test_cannot_delete_listing_if_not_owner(): void
    {
        $otherUser = User::factory()->create();
        $listing = Listing::factory()->create(['user_id' => $otherUser->id]);

        $this->actingAs($this->user, 'sanctum')
            ->deleteJson(route('listings.destroy', $listing))
            ->assertStatus(403);
    }

    public function test_owner_can_delete_a_specific_image_from_listing(): void
    {
        Storage::fake('public');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        $listing = Listing::factory()->create(['user_id' => $this->user->id]);
        $image1 = ListingImage::factory()->create([
            'listing_id' => $listing->id,
            'image_path' => UploadedFile::fake()->image('img1.jpg')->store("listings/{$listing->id}", 'public'),
            'is_primary' => true,
        ]);
        $image2 = ListingImage::factory()->create([
            'listing_id' => $listing->id,
            'image_path' => UploadedFile::fake()->image('img2.jpg')->store("listings/{$listing->id}", 'public'),
            'is_primary' => false,
            'order' => 1
        ]);

        $this->assertDatabaseCount('listing_images', 2);

        $response = $this->actingAs($this->user, 'sanctum')
            ->deleteJson(route('listings.images.destroy', ['listing' => $listing, 'image' => $image1]));

        $response->assertStatus(200)
            ->assertJson(['message' => 'Image deleted successfully.']);

        $this->assertDatabaseMissing('listing_images', ['id' => $image1->id]);
        $this->assertDatabaseCount('listing_images', 1);
        $disk->assertMissing($image1->image_path);

        // Check if primary image was re-assigned
        $remainingImage = $listing->images()->first();
        $this->assertTrue($remainingImage->is_primary);
    }

    public function test_cannot_delete_image_if_not_listing_owner(): void
    {
        $otherUser = User::factory()->create();
        $listing = Listing::factory()->create(['user_id' => $otherUser->id]);
        $image = ListingImage::factory()->create(['listing_id' => $listing->id]);

        $this->actingAs($this->user, 'sanctum')
            ->deleteJson(route('listings.images.destroy', ['listing' => $listing, 'image' => $image]))
            ->assertStatus(403);
    }

    public function test_cannot_delete_image_not_belonging_to_listing(): void
    {
        $listing1 = Listing::factory()->create(['user_id' => $this->user->id]);
        $listing2 = Listing::factory()->create(['user_id' => $this->user->id]); // Another listing by same user
        $imageOfListing2 = ListingImage::factory()->create(['listing_id' => $listing2->id]);

        $this->actingAs($this->user, 'sanctum')
            ->deleteJson(route('listings.images.destroy', ['listing' => $listing1, 'image' => $imageOfListing2]))
            ->assertStatus(403) // Or 404 if route model binding fails with scope
            ->assertJson(['message' => 'Image does not belong to this listing.']);
    }


    // --- FILTERING TESTS ---
    public function test_listings_can_be_filtered_by_brand_id(): void
    {
        $brandFilter = Brand::factory()->create();
        Listing::factory()->create(['brand_id' => $brandFilter->id, 'status' => 'available', 'published_at' => now()]);
        Listing::factory()->count(2)->create(['status' => 'available', 'published_at' => now()]); // Other brands

        $this->getJson(route('listings.index', ['brand_id' => $brandFilter->id]))
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_listings_can_be_filtered_by_min_max_price_and_currency(): void
    {
        Listing::factory()->create(['price_amount' => 10000, 'currency_code' => 'USD', 'status' => 'available', 'published_at' => now()]); // $100
        Listing::factory()->create(['price_amount' => 20000, 'currency_code' => 'USD', 'status' => 'available', 'published_at' => now()]); // $200
        Listing::factory()->create(['price_amount' => 50000, 'currency_code' => 'USD', 'status' => 'available', 'published_at' => now()]); // $500
        Listing::factory()->create(['price_amount' => 15000, 'currency_code' => 'EUR', 'status' => 'available', 'published_at' => now()]); // €150

        $response = $this->getJson(route('listings.index', [
            'min_price' => 150, // $150
            'max_price' => 300, // $300
            'currency_code' => 'USD'
        ]));

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data') // Should only find the $200 listing
            ->assertJsonPath('data.0.price_amount', 20000);
    }

    public function test_listings_can_be_filtered_by_features(): void
    {
        $feature1 = Feature::factory()->create();
        $feature2 = Feature::factory()->create();
        $feature3 = Feature::factory()->create();

        $listing1 = Listing::factory()->create(['status' => 'available', 'published_at' => now()]);
        $listing1->features()->attach([$feature1->id, $feature2->id]);

        $listing2 = Listing::factory()->create(['status' => 'available', 'published_at' => now()]);
        $listing2->features()->attach([$feature2->id, $feature3->id]);

        // Filter for listings with feature1 AND feature2
        $this->getJson(route('listings.index', ['features' => "{$feature1->id},{$feature2->id}"]))
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $listing1->id);

        // Filter for listings with feature2
        $this->getJson(route('listings.index', ['features' => $feature2->id]))
            ->assertStatus(200)
            ->assertJsonCount(2, 'data'); // Both listings have feature2 if using 'whereIn' logic correctly
        // If filter means 'has ALL these features', then this should be 0 if tested with $feature1->id,$feature2->id,$feature3->id
        // Current service logic for features means "has ALL these features".
    }

    public function test_update_listing_with_new_images_and_deleting_old_ones()
    {
        Storage::fake('public');
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        $listing = Listing::factory()->hasImages(2)->create(['user_id' => $this->user->id]);
        $oldImageIdToDelete = $listing->images->first()->id;
        $oldImageToKeep = $listing->images->last();

        $updateData = [
            'title' => 'Updated with new images',
            // New image to upload
            'images' => [
                UploadedFile::fake()->image('new_car_img.jpg')
            ],
            // Meta for the new image AND existing image we want to update
            'images_meta' => [
                ['alt_text' => 'Brand new image'], // For the new image at index 0 of 'images'
                ['id' => $oldImageToKeep->id, 'order' => 0, 'is_primary' => true, 'alt_text' => 'Updated alt text for old image'],
            ],
            // ID of the old image to delete
            'deleted_image_ids' => [$oldImageIdToDelete]
        ];

        $this->actingAs($this->user, 'sanctum')
            ->postJson(route('listings.update', $listing), array_merge(['_method' => 'PUT'], $updateData)) // Use POST with _method for FormData
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated with new images');

        $listing->refresh();
        $this->assertCount(2, $listing->images); // 1 old kept + 1 new
        $this->assertDatabaseMissing('listing_images', ['id' => $oldImageIdToDelete]);

        $newImage = $listing->images()->where('alt_text', 'Brand new image')->first();
        $this->assertNotNull($newImage);
        $disk->assertExists($newImage->image_path);

        $this->assertEquals('Updated alt text for old image', $oldImageToKeep->refresh()->alt_text);
        $this->assertTrue($oldImageToKeep->is_primary);
    }
}
