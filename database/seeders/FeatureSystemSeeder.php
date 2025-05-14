<?php

namespace Database\Seeders;

use App\Models\Feature;
use App\Models\FeatureCategory;
use App\Models\FeatureOption;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FeatureSystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // == Categories ==
        $catExterior = FeatureCategory::firstOrCreate(['slug' => 'exterior'], ['name' => 'Exterior Equipment', 'order' => 1]);
        $catInterior = FeatureCategory::firstOrCreate(['slug' => 'interior'], ['name' => 'Interior Comfort & Convenience', 'order' => 2]);
        $catSafety = FeatureCategory::firstOrCreate(['slug' => 'safety'], ['name' => 'Safety & Security', 'order' => 3]);
        $catAssist = FeatureCategory::firstOrCreate(['slug' => 'assistance'], ['name' => 'Driver Assistance', 'order' => 4]);
        $catInfotainment = FeatureCategory::firstOrCreate(['slug' => 'infotainment'], ['name' => 'Infotainment & Connectivity', 'order' => 5]);


        // Sub-category example
        $subCatSeats = FeatureCategory::firstOrCreate(
            ['slug' => 'interior-seats', 'parent_id' => $catInterior->id],
            ['name' => 'Seats', 'order' => 1]
        );

        // == Features & Options ==

        // --- Driver Assistance ---
        $featCruise = Feature::firstOrCreate(
            ['slug' => 'cruise-control-type'],
            [
                'feature_category_id' => $catAssist->id,
                'name' => 'Cruise Control',
                'value_type' => 'select_single',
                'filter_type' => 'radio_group',
                'order' => 1,
            ]
        );
        FeatureOption::firstOrCreate(['feature_id' => $featCruise->id, 'value' => 'none'], ['label' => 'None']);
        FeatureOption::firstOrCreate(['feature_id' => $featCruise->id, 'value' => 'standard'], ['label' => 'Standard Cruise Control']);
        FeatureOption::firstOrCreate(['feature_id' => $featCruise->id, 'value' => 'adaptive'], ['label' => 'Adaptive Cruise Control']);

        $featParkAssist = Feature::firstOrCreate(
            ['slug' => 'parking-assistance'],
            [
                'feature_category_id' => $catAssist->id,
                'name' => 'Parking Assistance Systems',
                'value_type' => 'select_multiple',
                'filter_type' => 'checkbox_group',
                'order' => 2,
            ]
        );
        FeatureOption::firstOrCreate(['feature_id' => $featParkAssist->id, 'value' => 'front_sensors'], ['label' => 'Front Parking Sensors']);
        FeatureOption::firstOrCreate(['feature_id' => $featParkAssist->id, 'value' => 'rear_sensors'], ['label' => 'Rear Parking Sensors']);
        FeatureOption::firstOrCreate(['feature_id' => $featParkAssist->id, 'value' => '360_camera'], ['label' => '360° Camera System']);
        FeatureOption::firstOrCreate(['feature_id' => $featParkAssist->id, 'value' => 'self_parking'], ['label' => 'Self-Parking System']);


        // --- Interior (Seats sub-category) ---
        $featHeatedSeats = Feature::firstOrCreate(
            ['slug' => 'heated-front-seats'],
            [
                'feature_category_id' => $subCatSeats->id, // Using sub-category
                'name' => 'Heated Front Seats',
                'value_type' => 'boolean',
                'filter_type' => 'toggle',
                'order' => 1,
            ]
        );
        // No options needed for boolean

        $featSeatMaterial = Feature::firstOrCreate(
            ['slug' => 'seat-upholstery-material'],
            [
                'feature_category_id' => $subCatSeats->id,
                'name' => 'Seat Upholstery Material',
                'value_type' => 'select_multiple', // Or select_single if only one primary
                'filter_type' => 'checkbox_group',
                'order' => 2,
            ]
        );
        FeatureOption::firstOrCreate(['feature_id' => $featSeatMaterial->id, 'value' => 'fabric'], ['label' => 'Fabric']);
        FeatureOption::firstOrCreate(['feature_id' => $featSeatMaterial->id, 'value' => 'leatherette'], ['label' => 'Leatherette / Artico']);
        FeatureOption::firstOrCreate(['feature_id' => $featSeatMaterial->id, 'value' => 'leather_partial'], ['label' => 'Partial Leather']);
        FeatureOption::firstOrCreate(['feature_id' => $featSeatMaterial->id, 'value' => 'leather_full'], ['label' => 'Full Leather']);
        FeatureOption::firstOrCreate(['feature_id' => $featSeatMaterial->id, 'value' => 'alcantara'], ['label' => 'Alcantara/Dinamica']);


        // --- Safety ---
        $featAirbags = Feature::firstOrCreate(
            ['slug' => 'airbag-system'],
            [
                'feature_category_id' => $catSafety->id,
                'name' => 'Airbag Configuration',
                'value_type' => 'select_single',
                'filter_type' => 'dropdown',
                'order' => 1,
            ]
        );
        FeatureOption::firstOrCreate(['feature_id' => $featAirbags->id, 'value' => 'driver_only'], ['label' => 'Driver Airbag Only']);
        FeatureOption::firstOrCreate(['feature_id' => $featAirbags->id, 'value' => 'front_pair'], ['label' => 'Front Driver & Passenger Airbags']);
        FeatureOption::firstOrCreate(['feature_id' => $featAirbags->id, 'value' => 'front_side'], ['label' => 'Front & Side Airbags']);
        FeatureOption::firstOrCreate(['feature_id' => $featAirbags->id, 'value' => 'full_set'], ['label' => 'Comprehensive Airbag System (Front, Side, Curtain, etc.)']);
    }
}
