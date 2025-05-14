<?php

namespace Tests\Feature\Listings;

use App\Models\Brand;
use App\Models\CarModel;
use App\Models\DriveType;
use App\Models\Feature;
use App\Models\FeatureCategory;
use App\Models\FeatureOption;
use App\Models\FuelType;
use App\Models\Listing;
use App\Models\ListingFeatureValue;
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

    // Define some feature slugs we'll use in tests, assuming FeatureSystemSeeder creates them
    protected string $booleanFeatureSlug = 'heated-front-seats';
    protected string $textFeatureSlug = 'custom-exhaust-note';
    protected string $singleSelectFeatureSlug = 'cruise-control-type';
    protected string $multiSelectFeatureSlug = 'parking-assistance';

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => 'LookupDataSeeder']); // Seed reference data
        $this->artisan('db:seed', ['--class' => 'FeatureSystemSeeder']);

        $this->user = User::factory()->create();
        $this->brand = Brand::first() ?? Brand::factory()->create();
        $this->carModel = CarModel::where('brand_id', $this->brand->id)->first() ?? CarModel::factory()->create(['brand_id' => $this->brand->id]);
        $this->fuelType = FuelType::first() ?? FuelType::factory()->create();
        $this->transmission = Transmission::first() ?? Transmission::factory()->create();
        $this->driveType = DriveType::first() ?? DriveType::factory()->create();

        if (!Feature::where('slug', $this->booleanFeatureSlug)->exists()) {
            $cat = FeatureCategory::firstOrCreate(['slug' => 'test-cat-int'], ['name' => 'Test Cat Int']);
            Feature::factory()->create(['slug' => $this->booleanFeatureSlug, 'name' => 'Heated Seats', 'value_type' => 'boolean', 'feature_category_id' => $cat->id]);
        }
        if (!Feature::where('slug', $this->textFeatureSlug)->exists()) {
            $cat = FeatureCategory::firstOrCreate(['slug' => 'test-cat-ext'], ['name' => 'Test Cat Ext']);
            Feature::factory()->create(['slug' => $this->textFeatureSlug, 'name' => 'Exhaust Note', 'value_type' => 'text', 'feature_category_id' => $cat->id]);
        }
    }

    private function getValidListingData(array $overrides = []): array
    {
        $data = array_merge([
            'title' => 'Test Car for Sale',
            'description' => 'A great test car with low mileage.',
            'price_amount' => 20000,
            'currency_code' => 'USD',
            'first_registration_year' => 2022,
            'mileage' => 15000,
            'engine_cubic_capacity' => 1998,
            'horsepower' => 150,
            'location_city' => 'Testville',
            'brand_id' => $this->brand->id,
            'car_model_id' => $this->carModel->id,
            'fuel_type_id' => $this->fuelType->id,
            'transmission_id' => $this->transmission->id,
            'drive_type_id' => $this->driveType->id,
            'published_at' => now()->toDateTimeString(),
            'features_data' => [],
        ], $overrides);
        unset($data['user_id']);
        return $data;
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

    public function test_can_fetch_a_single_listing_with_detailed_features(): void
    {
        $listing = Listing::factory()->create(['status' => 'available', 'published_at' => now()->subDay()]);
        // Add some features to it using the service or factories directly
        $boolFeature = Feature::where('slug', $this->booleanFeatureSlug)->firstOrFail();
        ListingFeatureValue::create(['listing_id' => $listing->id, 'feature_id' => $boolFeature->id, 'boolean_value' => true]);

        $cruiseOption = FeatureOption::whereHas('feature', fn($q) => $q->where('slug', $this->singleSelectFeatureSlug))
            ->where('value', 'adaptive')->firstOrFail();
        ListingFeatureValue::create([
            'listing_id' => $listing->id,
            'feature_id' => $cruiseOption->feature_id,
            'selected_option_id' => $cruiseOption->id
        ]);


        $response = $this->getJson(route('listings.show', $listing));

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $listing->id)
            ->assertJsonCount(2, 'data.feature_values')
            ->assertJsonStructure([
                'data' => [
                    'feature_values' => [
                        '*' => [
                            'feature_id',
                            'feature' => ['id', 'name', 'slug', 'value_type'],
                            'value'
                        ]
                    ]
                ]
            ]);

        // Find the boolean feature value in the response
        $featureValues = $response->json('data.feature_values');
        $booleanFeatureValueData = collect($featureValues)->firstWhere('feature.slug', $this->booleanFeatureSlug);

        $this->assertNotNull($booleanFeatureValueData, "Boolean feature '{$this->booleanFeatureSlug}' not found in response.");
        $this->assertEquals(true, $booleanFeatureValueData['value']);

        // Find the cruise control feature value in the response
        $cruiseFeatureValueData = collect($featureValues)->firstWhere('feature.slug', $this->singleSelectFeatureSlug);
        $this->assertNotNull($cruiseFeatureValueData, "Cruise control feature '{$this->singleSelectFeatureSlug}' not found in response.");
        // Assert its value based on how FeatureOptionResource formats it
        $this->assertEquals($cruiseOption->value, $cruiseFeatureValueData['value']['value']); // e.g. value.value if value is an object
        $this->assertEquals($cruiseOption->label, $cruiseFeatureValueData['value']['label']);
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

        // Get specific option values from seeded data
        $cruiseOption = FeatureOption::whereHas('feature', fn($q) => $q->where('slug', $this->singleSelectFeatureSlug))
            ->where('value', 'adaptive')->firstOrFail();
        $parkingOption1 = FeatureOption::whereHas('feature', fn($q) => $q->where('slug', $this->multiSelectFeatureSlug))
            ->where('value', 'front_sensors')->firstOrFail();
        $parkingOption2 = FeatureOption::whereHas('feature', fn($q) => $q->where('slug', $this->multiSelectFeatureSlug))
            ->where('value', 'rear_sensors')->firstOrFail();

        $listingData = $this->getValidListingData([
            'title' => 'Car With All Feature Types',
            'images' => [UploadedFile::fake()->image('car_all_features.jpg')],
            'features_data' => [
                ['slug' => $this->booleanFeatureSlug, 'value' => true],
                ['slug' => $this->textFeatureSlug, 'value' => 'Deep rumble'],
                ['slug' => $this->singleSelectFeatureSlug, 'value' => $cruiseOption->value], // Use option's 'value'
                ['slug' => $this->multiSelectFeatureSlug, 'value' => [$parkingOption1->value, $parkingOption2->value]],
            ]
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson(route('listings.store'), $listingData);
        $response->assertStatus(201); // First ensure the request was successful

        $featureValues = $response->json('data.feature_values');

        // Check boolean feature
        $booleanFeatureData = collect($featureValues)->firstWhere('feature.slug', $this->booleanFeatureSlug);
        $this->assertNotNull($booleanFeatureData, "Boolean feature data not found in response.");
        $this->assertEquals(true, $booleanFeatureData['value']);
        $this->assertEquals($this->booleanFeatureSlug, $booleanFeatureData['feature']['slug']);

        // Check single-select feature
        $singleSelectFeatureData = collect($featureValues)->firstWhere('feature.slug', $this->singleSelectFeatureSlug);
        $this->assertNotNull($singleSelectFeatureData, "Single-select feature data not found in response.");
        $this->assertEquals($cruiseOption->value, $singleSelectFeatureData['value']['value']);
        $this->assertEquals($cruiseOption->label, $singleSelectFeatureData['value']['label']);
        $this->assertEquals($this->singleSelectFeatureSlug, $singleSelectFeatureData['feature']['slug']);
    }

    public function test_create_listing_validation_for_invalid_feature_data(): void
    {
        $invalidFeaturePayload = [
            'features_data' => [
                ['slug' => 'non-existent-feature-slug', 'value' => true], // Invalid slug
            ]
        ];
        $this->actingAs($this->user, 'sanctum')
            ->postJson(route('listings.store'), $this->getValidListingData($invalidFeaturePayload))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['features_data.0.slug']);

        $invalidOptionPayload = [
            'features_data' => [
                ['slug' => $this->singleSelectFeatureSlug, 'value' => 'non-existent-option-value'], // Invalid option
            ]
        ];
        $this->actingAs($this->user, 'sanctum')
            ->postJson(route('listings.store'), $this->getValidListingData($invalidOptionPayload))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['features_data.0.value']); // Custom rule for value
    }

    public function test_owner_can_update_listing_features(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->user->id]);

        // Initial features
        $initialBoolFeature = Feature::where('slug', $this->booleanFeatureSlug)->firstOrFail();
        ListingFeatureValue::create([
            'listing_id' => $listing->id,
            'feature_id' => $initialBoolFeature->id,
            'boolean_value' => true,
        ]);

        $cruiseOptionStandard = FeatureOption::whereHas('feature', fn($q) => $q->where('slug', $this->singleSelectFeatureSlug))
            ->where('value', 'standard')->firstOrFail();
        $cruiseOptionAdaptive = FeatureOption::whereHas('feature', fn($q) => $q->where('slug', $this->singleSelectFeatureSlug))
            ->where('value', 'adaptive')->firstOrFail();


        $updateData = [
            'title' => 'Listing with Updated Features',
            'features_data' => [
                // Update boolean feature
                ['slug' => $this->booleanFeatureSlug, 'value' => false],
                // Add new text feature
                ['slug' => $this->textFeatureSlug, 'value' => 'Updated note'],
                // Change single-select option
                ['slug' => $this->singleSelectFeatureSlug, 'value' => $cruiseOptionAdaptive->value],
            ]
        ];

        $response = $this->actingAs($this->user, 'sanctum')
            ->putJson(route('listings.update', $listing), $updateData); // Or postJson with _method

        $response->assertStatus(200)
            ->assertJsonPath('data.title', 'Listing with Updated Features');
        // ->assertJsonCount(3, 'data.feature_values'); // Ensure correct count after update

        // Assert boolean feature updated
        $this->assertDatabaseHas('listing_feature_values', [
            'listing_id' => $listing->id,
            'feature_id' => $initialBoolFeature->id,
            'boolean_value' => false,
        ]);
        // Assert new text feature added
        $this->assertDatabaseHas('listing_feature_values', [
            'listing_id' => $listing->id,
            'feature_id' => Feature::where('slug', $this->textFeatureSlug)->first()->id,
            'text_value' => 'Updated note',
        ]);
        // Assert single-select updated
        $this->assertDatabaseHas('listing_feature_values', [
            'listing_id' => $listing->id,
            'feature_id' => Feature::where('slug', $this->singleSelectFeatureSlug)->first()->id,
            'selected_option_id' => $cruiseOptionAdaptive->id,
        ]);
    }

    public function test_owner_can_remove_all_features_on_update_by_sending_empty_array(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->user->id]);
        $feature = Feature::where('slug', $this->booleanFeatureSlug)->firstOrFail();
        ListingFeatureValue::factory()->create([
            'listing_id' => $listing->id,
            'feature_id' => $feature->id,
            'boolean_value' => true,
        ]);
        $this->assertDatabaseCount('listing_feature_values', 1);

        $updateData = [
            'features_data' => [] // Empty array means remove all
        ];

        $this->actingAs($this->user, 'sanctum')
            ->putJson(route('listings.update', $listing), $updateData)
            ->assertOk();

        $this->assertDatabaseCount('listing_feature_values', 0); // All removed for this listing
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
        $brandToFilterFor = Brand::factory()->create(['name' => 'FilterThisBrand']); // Brand A
        $otherBrand1 = Brand::factory()->create(['name' => 'OtherBrandAlpha']);   // Brand B
        $otherBrand2 = Brand::factory()->create(['name' => 'OtherBrandBeta']);    // Brand C

        // Listing 1: For the brand we will filter by
        Listing::factory()->create([
            'brand_id' => $brandToFilterFor->id,
            'status' => 'available',
            'published_at' => now()
        ]);

        // Listings 2 & 3: Explicitly for other brands
        Listing::factory()->create([
            'brand_id' => $otherBrand1->id,
            'status' => 'available',
            'published_at' => now()
        ]);
        Listing::factory()->create([
            'brand_id' => $otherBrand2->id,
            'status' => 'available',
            'published_at' => now()
        ]);

        $this->getJson(route('listings.index', ['brand_id' => $brandToFilterFor->id]))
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
