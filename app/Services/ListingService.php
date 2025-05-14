<?php

namespace App\Services;

use App\Models\Feature;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use App\Models\ListingImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class ListingService
{
    public function getAll(Request $request)
    {
        $query = Listing::query()->with([
            'user:id,name',
            'brand:id,name,slug',
            'carModel:id,name,slug,brand_id',
            'fuelType:id,name,slug',
            'transmission:id,name,slug',
            'exteriorColor:id,name,slug,hex_code',
            'images' => fn($q) => $q->orderBy('order')->orderBy('is_primary', 'desc'),
            'featureValues.feature:id,name,slug,value_type',
            'featureValues.singleSelectedOption:id,label,value',
            'featureValues.multipleSelectedOptions:id,label,value',
        ])->active(); // Use the 'active' scope from Listing model

        // --- COMPLEX FILTERING LOGIC ---
        // Basic Text Search (title, description - consider full-text search for production)
        if ($request->filled('search')) {
            $searchTerm = $request->input('search');
            $query->where(function (Builder $q) use ($searchTerm) {
                $q->where('title', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('description', 'LIKE', "%{$searchTerm}%");
            });
        }

        // Exact match filters
        $exactFilters = ['brand_id', 'car_model_id', 'fuel_type_id', 'transmission_id', 'body_type_id', 'exterior_color_id', 'status'];
        foreach ($exactFilters as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        // Slug based filters
        if ($request->filled('brand_slug')) {
            $query->whereHas('brand', fn($q) => $q->where('slug', $request->input('brand_slug')));
        }
        if ($request->filled('model_slug')) { // Assumes brand_slug or brand_id is also provided for context
            $query->whereHas('carModel', fn($q) => $q->where('slug', $request->input('model_slug')));
        }

        // Range filters
        if ($request->filled('min_year')) {
            $query->where('first_registration_year', '>=', $request->input('min_year'));
        }
        if ($request->filled('max_year')) {
            $query->where('first_registration_year', '<=', $request->input('max_year'));
        }
        if ($request->filled('min_mileage')) {
            $query->where('mileage', '>=', $request->input('min_mileage'));
        }
        if ($request->filled('max_mileage')) {
            $query->where('mileage', '<=', $request->input('max_mileage'));
        }
        if ($request->filled('min_hp')) {
            $query->where('horsepower', '>=', $request->input('min_hp'));
        }
        if ($request->filled('max_hp')) {
            $query->where('horsepower', '<=', $request->input('max_hp'));
        }
        if ($request->filled('gear_count')) {
            $query->where('gear_count', $request->input('gear_count'));
        }

        // Price filtering (multi-currency aware, requires currency_code for accurate range)
        if ($request->filled('min_price') && $request->filled('currency_code')) {
            $query->where('currency_code', $request->input('currency_code'))
                ->where('price_amount', '>=', $this->convertToSmallestUnit($request->input('min_price'), $request->input('currency_code')));
        }
        if ($request->filled('max_price') && $request->filled('currency_code')) {
            $query->where('currency_code', $request->input('currency_code'))
                ->where('price_amount', '<=', $this->convertToSmallestUnit($request->input('max_price'), $request->input('currency_code')));
        } elseif ($request->filled('currency_code')) { // If only currency code is provided, filter by it
            $query->where('currency_code', $request->input('currency_code'));
        }


        // TODO: Implement features

        // Location (simple city/region for now)
        if ($request->filled('location_city')) {
            $query->where('location_city', 'LIKE', '%' . $request->input('location_city') . '%');
        }
        if ($request->filled('location_region')) {
            $query->where('location_region', $request->input('location_region'));
        }

        // Sorting
        $sortBy = $request->input('sort_by', 'published_at');
        $sortDirection = $request->input('sort_direction', 'desc');
        if (in_array($sortBy, ['published_at', 'price_amount', 'price_approx', 'year', 'mileage', 'created_at', 'title'])) {
            if ($sortBy === 'price_approx') {
                $ratesConfig = config('currency.rates_to_base');
                $divisorsConfig = config('currency.smallest_unit_divisors');
                $sqlCases = [];
                foreach ($ratesConfig as $code => $rate) {
                    $divisor = $divisorsConfig[$code] ?? 100;
                    $sqlCases[] = "WHEN listings.currency_code = '{$code}' THEN (listings.price_amount / {$divisor}) * {$rate}";
                }
                $orderByExpression = "CASE " . implode(" ", $sqlCases) . " ELSE listings.price_amount END";

                Log::info($orderByExpression);

                $query->orderByRaw($orderByExpression . ' ' . $sortDirection);
            } else {
                $query->orderBy($sortBy, $sortDirection);
            }
        }

        return $query->paginate($request->input('per_page', 15));
    }

    public function getAllCount(Request $request)
    {
        $query = Listing::query()->with([
            'user:id,name',
            'brand:id,name,slug',
            'carModel:id,name,slug,brand_id',
            'fuelType:id,name,slug',
            'transmission:id,name,slug',
            'exteriorColor:id,name,slug,hex_code',
            'images' => fn($q) => $q->orderBy('order')->orderBy('is_primary', 'desc'),
            'featureValues.feature:id,name,slug,value_type',
            'featureValues.singleSelectedOption:id,label,value',
            'featureValues.multipleSelectedOptions:id,label,value',
        ])->active(); // Use the 'active' scope from Listing model

        // --- COMPLEX FILTERING LOGIC ---
        // Basic Text Search (title, description - consider full-text search for production)
        if ($request->filled('search')) {
            $searchTerm = $request->input('search');
            $query->where(function (Builder $q) use ($searchTerm) {
                $q->where('title', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('description', 'LIKE', "%{$searchTerm}%");
            });
        }

        // Exact match filters
        $exactFilters = ['brand_id', 'car_model_id', 'fuel_type_id', 'transmission_id', 'body_type_id', 'exterior_color_id', 'status'];
        foreach ($exactFilters as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }

        // Slug based filters
        if ($request->filled('brand_slug')) {
            $query->whereHas('brand', fn($q) => $q->where('slug', $request->input('brand_slug')));
        }
        if ($request->filled('model_slug')) { // Assumes brand_slug or brand_id is also provided for context
            $query->whereHas('carModel', fn($q) => $q->where('slug', $request->input('model_slug')));
        }

        // Range filters
        if ($request->filled('min_year')) {
            $query->where('first_registration_year', '>=', $request->input('min_year'));
        }
        if ($request->filled('max_year')) {
            $query->where('first_registration_year', '<=', $request->input('max_year'));
        }
        if ($request->filled('min_mileage')) {
            $query->where('mileage', '>=', $request->input('min_mileage'));
        }
        if ($request->filled('max_mileage')) {
            $query->where('mileage', '<=', $request->input('max_mileage'));
        }
        if ($request->filled('min_hp')) {
            $query->where('horsepower', '>=', $request->input('min_hp'));
        }
        if ($request->filled('max_hp')) {
            $query->where('horsepower', '<=', $request->input('max_hp'));
        }
        if ($request->filled('gear_count')) {
            $query->where('gear_count', $request->input('gear_count'));
        }

        // Price filtering (multi-currency aware, requires currency_code for accurate range)
        if ($request->filled('min_price') && $request->filled('currency_code')) {
            $query->where('currency_code', $request->input('currency_code'))
                ->where('price_amount', '>=', $this->convertToSmallestUnit($request->input('min_price'), $request->input('currency_code')));
        }
        if ($request->filled('max_price') && $request->filled('currency_code')) {
            $query->where('currency_code', $request->input('currency_code'))
                ->where('price_amount', '<=', $this->convertToSmallestUnit($request->input('max_price'), $request->input('currency_code')));
        } elseif ($request->filled('currency_code')) { // If only currency code is provided, filter by it
            $query->where('currency_code', $request->input('currency_code'));
        }


        // TODO: Implement features

        // Location (simple city/region for now)
        if ($request->filled('location_city')) {
            $query->where('location_city', 'LIKE', '%' . $request->input('location_city') . '%');
        }
        if ($request->filled('location_region')) {
            $query->where('location_region', $request->input('location_region'));
        }

        return $query->count();
    }

    public function create(array $data): Listing
    {
        // Separate feature data from the main listing data
        $featuresData = Arr::pull($data, 'features_data', null);
        $imageData = Arr::pull($data, 'images', []);
        $imageMeta = Arr::pull($data, 'images_meta', []);

        // $data now contains only direct Listing model attributes
        $data['user_id'] = Auth::id();

        if (isset($data['price_amount']) && isset($data['currency_code'])) {
            $data['price_amount'] = $this->convertToSmallestUnit(
                $data['price_amount'],
                $data['currency_code']
            );
        }

        if (isset($data['published_at']) && $data['published_at'] && now()->parse($data['published_at'])->isFuture()) {
            $data['status'] = 'scheduled';
        } elseif (isset($data['published_at']) && $data['published_at']) {
            $data['status'] = 'available';
        } else {
            $data['status'] = 'draft';
            $data['published_at'] = null;
        }

        $listing = Listing::create($data);

        // Sync features using the new helper method
        $this->syncListingFeatures($listing, $featuresData);

        if (!empty($imageData)) {
            $this->handleImages($listing, $imageData, $imageMeta);
        }

        return $listing->loadMissing([
            'user',
            'brand',
            'carModel',
            'fuelType',
            'transmission',
            'bodyType',
            'driveType',
            'exteriorColor',
            'interiorColor',
            'images',
            'featureValues.feature.category', // Eager load for structured display
            'featureValues.feature.options',  // For select type options
            'featureValues.singleSelectedOption',
            'featureValues.multipleSelectedOptions'
        ]);
    }

    public function update(Listing $listing, array $data): Listing
    {
        // Separate feature data and image data
        $featuresData = Arr::pull($data, 'features_data', null);

        $imageData = Arr::pull($data, 'images', []);
        $imageMeta = Arr::pull($data, 'images_meta', []);
        $deletedImageIds = Arr::pull($data, 'deleted_image_ids', []);

        // $data now contains only direct Listing model attributes for update
        if (isset($data['price_amount']) && isset($data['currency_code'])) {
            $data['price_amount'] = $this->convertToSmallestUnit(
                $data['price_amount'],
                $data['currency_code']
            );
        } elseif (isset($data['price_amount']) && !isset($data['currency_code']) && $listing->currency_code) {
            $data['price_amount'] = $this->convertToSmallestUnit(
                $data['price_amount'],
                $listing->currency_code
            );
        }

        if (isset($data['published_at'])) {
            if ($data['published_at'] && now()->parse($data['published_at'])->isFuture()) {
                $data['status'] = 'scheduled';
            } elseif ($data['published_at']) {
                $data['status'] = 'available';
            } else {
                $data['status'] = 'draft';
                $data['published_at'] = null;
            }
        }

        $listing->update($data);

        // Sync features using the new helper method
        $this->syncListingFeatures($listing, $featuresData);


        if (!empty($deletedImageIds)) {
            $this->deleteSpecificImages($listing, $deletedImageIds);
        }
        if (!empty($imageData)) {
            $this->handleImages($listing, $imageData, $imageMeta);
        }
        // If image meta is provided for existing images (not new uploads)
        if (empty($imageData) && !empty($imageMeta)) { // Only update meta if no new images are uploaded in this batch
            $this->updateImageMeta($listing, $imageMeta);
        } elseif (!empty($imageData) && !empty($imageMeta)) {
            $this->updateImageMeta($listing, $imageMeta);
        }

        return $listing->loadMissing([
            'user',
            'brand',
            'carModel',
            'fuelType',
            'transmission',
            'bodyType',
            'driveType',
            'exteriorColor',
            'interiorColor',
            'images',
            'featureValues.feature.category',
            'featureValues.feature.options',
            'featureValues.singleSelectedOption',
            'featureValues.multipleSelectedOptions'
        ]);
    }

    protected function syncListingFeatures(Listing $listing, ?array $featuresData): void
    {
        if (is_null($featuresData)) {
            return;
        }

        // 1. Get current feature values for the listing to compare (for updates)
        $existingFeatureValues = $listing->featureValues()->with('feature')->get()->keyBy('feature.slug');
        $processedFeatureSlugs = [];

        foreach ($featuresData as $featureInput) {
            $featureSlug = $featureInput['slug'];
            $inputValue = $featureInput['value'] ?? null;
            $processedFeatureSlugs[] = $featureSlug;

            $featureModel = Feature::where('slug', $featureSlug)
                ->with('options')
                ->first();

            if (!$featureModel) {
                // Should have been caught by FormRequest, but good to be defensive
                Log::warning("Feature with slug '{$featureSlug}' not found during syncListingFeatures for listing ID {$listing->id}.");
                continue;
            }

            // Find or create the ListingFeatureValue record
            $listingFeatureValue = $existingFeatureValues->get($featureSlug)
                ?? $listing->featureValues()->newModelInstance(); // Use newModelInstance to avoid immediate save

            // Set common attributes
            $listingFeatureValue->listing_id = $listing->id;
            $listingFeatureValue->feature_id = $featureModel->id;

            // Clear old values before setting new ones
            $listingFeatureValue->boolean_value = null;
            $listingFeatureValue->text_value = null;
            $listingFeatureValue->selected_option_id = null;

            $shouldSave = true;

            switch ($featureModel->value_type) {
                case 'boolean':
                    $listingFeatureValue->boolean_value = filter_var($inputValue, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    break;
                case 'text':
                case 'number':
                case 'date':
                    $listingFeatureValue->text_value = is_scalar($inputValue) ? (string) $inputValue : null;
                    break;
                case 'select_single':
                    if (!is_null($inputValue)) {
                        $option = $featureModel->options->firstWhere('value', $inputValue);
                        if ($option) {
                            $listingFeatureValue->selected_option_id = $option->id;
                        } else {
                            Log::warning("Invalid option '{$inputValue}' for single-select feature '{$featureSlug}' on listing ID {$listing->id}.");
                            $shouldSave = false;
                        }
                    }
                    break;
                case 'select_multiple':
                    // For select_multiple, we save the base ListingFeatureValue record,
                    // then sync the options to the pivot table.
                    // The actual values (option IDs) are not stored directly on ListingFeatureValue.
                    break; // Handled after save
                default:
                    Log::warning("Unknown feature value_type '{$featureModel->value_type}' for feature '{$featureSlug}'.");
                    $shouldSave = false;
            }

            if ($shouldSave) {
                $listingFeatureValue->save();

                // Handle select_multiple options AFTER the ListingFeatureValue record is saved (has an ID)
                if ($featureModel->value_type === 'select_multiple') {
                    $selectedOptionModels = collect();
                    if (is_array($inputValue) && !empty($inputValue)) {
                        $selectedOptionModels = $featureModel->options->whereIn('value', $inputValue);
                        if (count($inputValue) !== $selectedOptionModels->count()) {
                            Log::warning("Some invalid options provided for multi-select feature '{$featureSlug}' on listing ID {$listing->id}.");
                        }
                    }
                    // Sync attaches/detaches as needed
                    $listingFeatureValue->multipleSelectedOptions()->sync($selectedOptionModels->pluck('id')->all());
                }
            }
        }

        // 2. Remove features that were previously set but are not in the new $featuresData array
        // (unless $featuresData was null, indicating no change to features)
        if ($featuresData !== null) { // Only delete if an explicit (possibly empty) array was passed
            $featuresToRemove = $existingFeatureValues->filter(function ($value, $slug) use ($processedFeatureSlugs) {
                return !in_array($slug, $processedFeatureSlugs);
            });

            foreach ($featuresToRemove as $valueToRemove) {
                $valueToRemove->delete();
            }
        }
    }

    protected function handleImages(Listing $listing, array $uploadedFiles, array $imagesMeta): void
    {
        $currentMaxOrder = $listing->images()->max('order') ?? -1;
        $hasPrimaryAlready = $listing->images()->where('is_primary', true)->exists();

        foreach ($uploadedFiles as $key => $file) {
            if ($file instanceof UploadedFile) {
                $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $filename = Str::slug($originalName) . '-' . Str::uuid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs("listings/{$listing->id}", $filename, 'public');

                $meta = $imagesMeta[$key] ?? []; // Assuming keys match between files and meta
                $isPrimary = filter_var($meta['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $altText = $meta['alt_text'] ?? null;
                $order = $meta['order'] ?? (++$currentMaxOrder);


                // If this new image is marked as primary, demote existing primary
                if ($isPrimary && $hasPrimaryAlready) {
                    $listing->images()->where('is_primary', true)->update(['is_primary' => false]);
                }

                ListingImage::create([
                    'listing_id' => $listing->id,
                    'image_path' => $path,
                    'is_primary' => $isPrimary || (!$hasPrimaryAlready && $currentMaxOrder === 0), // First uploaded is primary if none else is
                    'order' => $order,
                    'alt_text' => $altText,
                ]);
                if ($isPrimary || (!$hasPrimaryAlready && $currentMaxOrder === 0)) $hasPrimaryAlready = true;
            }
        }
    }

    protected function updateImageMeta(Listing $listing, array $imagesMeta): void
    {
        foreach ($imagesMeta as $meta) {
            if (!isset($meta['id'])) continue; // Skip if no ID, means it's a new image handled by `handleImages`

            $image = ListingImage::where('id', $meta['id'])->where('listing_id', $listing->id)->first();
            if (!$image) continue;

            $updateData = [];
            if (isset($meta['order'])) {
                $updateData['order'] = (int) $meta['order'];
            }
            if (isset($meta['alt_text'])) {
                $updateData['alt_text'] = $meta['alt_text'];
            }
            if (isset($meta['is_primary'])) {
                $isPrimary = filter_var($meta['is_primary'], FILTER_VALIDATE_BOOLEAN);
                if ($isPrimary && !$image->is_primary) {
                    // Demote other primary image(s) for this listing
                    $listing->images()->where('is_primary', true)->where('id', '!=', $image->id)->update(['is_primary' => false]);
                    $updateData['is_primary'] = true;
                } elseif (!$isPrimary && $image->is_primary) {
                    // If demoting the only primary, another should be promoted (or handle error)
                    // For now, allow demotion. Frontend/validation should ensure at least one primary if required.
                    $updateData['is_primary'] = false;
                } elseif ($isPrimary && $image->is_primary) {
                    // No change needed if already primary and marked primary
                    $updateData['is_primary'] = true;
                }
            }

            if (!empty($updateData)) {
                $image->update($updateData);
            }
        }
    }


    protected function deleteSpecificImages(Listing $listing, array $imageIds): void
    {
        $imagesToDelete = ListingImage::where('listing_id', $listing->id)->whereIn('id', $imageIds)->get();
        foreach ($imagesToDelete as $image) {
            $image->delete();
        }
    }


    public function deleteImage(ListingImage $image): void
    {
        $image->delete();
    }

    // Helper for price conversion
    private function convertToSmallestUnit($amount, $currencyCode)
    {
        $multipliers = config('currency.smallest_unit_divisors');
        $multiplier = $multipliers[strtoupper($currencyCode)] ?? 100;
        return round($amount * $multiplier);
    }
}
