<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jsonFilePath = database_path('seeders/data/brands.json');

        if (!File::exists($jsonFilePath)) {
            $this->command->error('JSON file not found: ' . $jsonFilePath);
            return;
        }

        $json = File::get($jsonFilePath);
        $brandsData = json_decode($json, true);

        if (is_null($brandsData)) {
            $this->command->error('Failed to decode JSON: ' . $jsonFilePath);
            return;
        }

        foreach ($brandsData as $brandData) {
            Brand::updateOrCreate(['name' => $brandData['name']], ['is_rare' => $brandData['is_rare']]);
        }
    }
}
