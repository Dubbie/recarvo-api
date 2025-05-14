<?php

namespace Database\Seeders;

use App\Models\Feature;
use App\Models\Listing;
use App\Models\ListingImage;
use Illuminate\Database\Seeder;

class ListingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Listing::query()->delete();

        Listing::factory(500)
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
