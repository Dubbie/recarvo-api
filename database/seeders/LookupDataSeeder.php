<?php

namespace Database\Seeders;

use App\Models\BodyType;
use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Color;
use App\Models\Feature;
use App\Models\FuelType;
use App\Models\Transmission;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LookupDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $brandsData = ['Toyota', 'Honda', 'Ford', 'BMW', 'Mercedes-Benz', 'Audi', 'Volkswagen', 'Nissan', 'Mazda', 'Subaru'];
        foreach ($brandsData as $name) {
            Brand::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $modelsData = [
            'Toyota' => ['Camry', 'Corolla', 'RAV4', 'Highlander', 'Tacoma'],
            'Honda' => ['Civic', 'Accord', 'CR-V', 'Pilot', 'Odyssey'],
            'Ford' => ['F-150', 'Explorer', 'Escape', 'Mustang', 'Focus'],
            'BMW' => ['3 Series', '5 Series', '7 Series', 'X5', 'X6'],
            'Mercedes-Benz' => ['C-Class', 'E-Class', 'G-Class', 'S-Class', 'GLC'],
        ];
        foreach ($modelsData as $brandName => $models) {
            $brand = Brand::where('name', $brandName)->first();
            if ($brand) {
                foreach ($models as $modelName) {
                    CarModel::firstOrCreate(
                        ['brand_id' => $brand->id, 'slug' => Str::slug($modelName)],
                        ['name' => $modelName]
                    );
                }
            }
        }

        $fuelTypes = ['Petrol', 'Diesel', 'Electric', 'Hybrid', 'Plug-in Hybrid'];
        foreach ($fuelTypes as $name) {
            FuelType::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $transmissions = ['Manual', 'Automatic', 'CVT', 'Semi-Automatic'];
        foreach ($transmissions as $name) {
            Transmission::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $bodyTypes = ['Sedan', 'SUV', 'Hatchback', 'Coupe', 'Convertible', 'Minivan', 'Pickup Truck'];
        foreach ($bodyTypes as $name) {
            BodyType::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $colors = [
            ['name' => 'Black', 'hex' => '#000000'],
            ['name' => 'White', 'hex' => '#FFFFFF'],
            ['name' => 'Silver', 'hex' => '#C0C0C0'],
            ['name' => 'Gray', 'hex' => '#808080'],
            ['name' => 'Red', 'hex' => '#FF0000'],
            ['name' => 'Blue', 'hex' => '#0000FF'],
        ];
        foreach ($colors as $color) {
            Color::firstOrCreate(['slug' => Str::slug($color['name'])], ['name' => $color['name'], 'hex_code' => $color['hex']]);
        }

        $features = ['Sunroof', 'Moonroof', 'Leather Seats', 'Heated Seats', 'GPS Navigation', 'Bluetooth', 'Backup Camera', 'Alloy Wheels', 'Cruise Control', 'Parking Sensors'];
        foreach ($features as $name) {
            Feature::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
