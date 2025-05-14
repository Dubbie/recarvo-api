<?php

namespace Database\Seeders;

use App\Models\BodyType;
use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Color;
use App\Models\DriveType;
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
            'BMW' => ['3-as széria', '5-ös széria', '7-es széria', 'X5', 'X6'],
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

        $fuelTypes = ['Benzin', 'Dízel', 'Elektromos', 'Hybrid', 'Plug-in Hybrid'];
        foreach ($fuelTypes as $name) {
            FuelType::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $transmissions = ['Manuális', 'Automata', 'CVT', 'Semi-Automatic'];
        foreach ($transmissions as $name) {
            Transmission::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $bodyTypes = [
            'Buggy',
            'Cabrio',
            'Coupe',
            'Egyterű',
            'Ferdehátú',
            'Hot rod',
            'Kisbusz',
            'Kombi',
            'Lépcsőshátú',
            'Mopedautó',
            'Pickup',
            'Sedan',
            'Sport',
            'Terepjáró',
            'Városi terepjáró (crossover)',
            'Egyéb'
        ];
        foreach ($bodyTypes as $name) {
            BodyType::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }

        $driveTypes = [
            [
                'name' => 'Első-Kerék Meghajtás',
                'abbreviation' => 'FWD'
            ],
            [
                'name' => 'Hátsó-Kerék Meghajtás',
                'abbreviation' => 'RWD'
            ],
            [
                'name' => 'Összkerék Meghajtás',
                'abbreviation' => 'AWD'
            ]
        ];
        foreach ($driveTypes as $driveType) {
            $driveType['slug'] = Str::slug($driveType['name']);
            DriveType::firstOrCreate(['slug' => $driveType['slug']], $driveType);
        }

        $colors = [
            ['name' => 'Fekete', 'hex' => '#000000'],
            ['name' => 'Fehér', 'hex' => '#FFFFFF'],
            ['name' => 'Ezüst', 'hex' => '#C0C0C0'],
            ['name' => 'Szürke', 'hex' => '#808080'],
            ['name' => 'Piros', 'hex' => '#FF0000'],
            ['name' => 'Kék', 'hex' => '#0000FF'],
        ];
        foreach ($colors as $color) {
            Color::firstOrCreate(['slug' => Str::slug($color['name'])], ['name' => $color['name'], 'hex_code' => $color['hex']]);
        }

        $features = ['Tolótető (napfénytető)', 'Bőr ülések', 'Fűthető ülések', 'GPS Navigáció', 'Bluetooth', 'Tolató kamera', 'Alufelni', 'Tempomat', 'Parkradar'];
        foreach ($features as $name) {
            Feature::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
