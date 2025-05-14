<?php

namespace Database\Seeders;

use App\Models\Feature;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            LookupDataSeeder::class,
            FeatureSystemSeeder::class
        ]);

        User::factory()->create([ // Create a test user
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        User::factory(10)->create(); // Create 10 random users

        // Create listings and associate images and features
        Listing::factory(50)
            ->withRandomFeatures(rand(5, Feature::count() > 15 ? 15 : Feature::count()))
            ->create()
            ->each(function ($listing) {
                // Add 1 to 5 images, one of them primary
                $numImages = rand(1, 5);
                if ($numImages > 0) {
                    ListingImage::factory()->primary()->create(['listing_id' => $listing->id]);
                    if ($numImages > 1) {
                        ListingImage::factory($numImages - 1)->create(['listing_id' => $listing->id]);
                    }
                }
            });
    }
}
