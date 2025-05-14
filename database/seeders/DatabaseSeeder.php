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
        User::factory()->create([ // Create a test user
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        User::factory(10)->create(); // Create 10 random users

        $this->call([
            LookupDataSeeder::class,
            FeatureSystemSeeder::class,
            ListingSeeder::class
        ]);
    }
}
