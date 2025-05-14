<?php

namespace App\Services;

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


        // Features (array of IDs or slugs)
        if ($request->filled('features')) {
            $featureIdentifiers = is_array($request->input('features')) ? $request->input('features') : explode(',', $request->input('features'));
            $query->whereHas('features', function (Builder $q) use ($featureIdentifiers) {
                $q->whereIn('features.id', $featureIdentifiers)
                    ->orWhereIn('features.slug', $featureIdentifiers);
            }, '=', count($featureIdentifiers)); // All specified features must be present
        }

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


        // Features (array of IDs or slugs)
        if ($request->filled('features')) {
            $featureIdentifiers = is_array($request->input('features')) ? $request->input('features') : explode(',', $request->input('features'));
            $query->whereHas('features', function (Builder $q) use ($featureIdentifiers) {
                $q->whereIn('features.id', $featureIdentifiers)
                    ->orWhereIn('features.slug', $featureIdentifiers);
            }, '=', count($featureIdentifiers)); // All specified features must be present
        }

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
        $listingData = Arr::except($data, ['feature_ids', 'images', 'images_meta']);
        $listingData['user_id'] = Auth::id();

        // Convert price to smallest unit
        if (isset($listingData['price_amount']) && isset($listingData['currency_code'])) {
            $listingData['price_amount'] = $this->convertToSmallestUnit(
                $listingData['price_amount'],
                $listingData['currency_code']
            );
        } else {
            // Handle error or default if currency/price not properly set
            // For now, assuming they are validated and present
        }


        // Default status based on published_at
        if (isset($listingData['published_at']) && $listingData['published_at'] && now()->parse($listingData['published_at'])->isFuture()) {
            $listingData['status'] = 'scheduled';
        } elseif (isset($listingData['published_at']) && $listingData['published_at']) {
            $listingData['status'] = 'available';
        } else {
            $listingData['status'] = 'draft';
            $listingData['published_at'] = null; // Ensure published_at is null for drafts unless explicitly set
        }

        $listing = Listing::create($listingData);

        if (!empty($data['feature_ids'])) {
            $listing->features()->sync($data['feature_ids']);
        }

        if (!empty($data['images'])) {
            $this->handleImages($listing, $data['images'], $data['images_meta'] ?? []);
        }

        return $listing->load(['brand', 'carModel', 'fuelType', 'transmission', 'images', 'features', 'user', 'exteriorColor', 'interiorColor', 'bodyType']);
    }

    public function update(Listing $listing, array $data): Listing
    {
        $listingData = Arr::except($data, ['feature_ids', 'images', 'images_meta', 'deleted_image_ids']);

        // Convert price to smallest unit if price_amount or currency_code is being updated
        if ((isset($listingData['price_amount']) || isset($listingData['currency_code'])) && isset($data['price_amount']) && isset($data['currency_code'])) {
            $listingData['price_amount'] = $this->convertToSmallestUnit(
                $data['price_amount'], // Use original value from request
                $data['currency_code']
            );
        } elseif (isset($listingData['price_amount']) && !isset($listingData['currency_code'])) {
            // If price is updated, currency must be present
            $listingData['price_amount'] = $this->convertToSmallestUnit(
                $listingData['price_amount'],
                $listing->currency_code // Use existing currency code
            );
        }


        // Update status based on published_at
        if (isset($listingData['published_at'])) {
            if ($listingData['published_at'] && now()->parse($listingData['published_at'])->isFuture()) {
                $listingData['status'] = 'scheduled';
            } elseif ($listingData['published_at']) {
                $listingData['status'] = 'available';
            } else { // If published_at is cleared, it becomes a draft
                $listingData['status'] = 'draft';
                $listingData['published_at'] = null;
            }
        }

        $listing->update($listingData);

        if (array_key_exists('feature_ids', $data)) { // Allow empty array to remove all features
            $listing->features()->sync($data['feature_ids'] ?? []);
        }

        // Handle image deletions first
        if (!empty($data['deleted_image_ids'])) {
            $this->deleteSpecificImages($listing, $data['deleted_image_ids']);
        }

        // Handle new image uploads
        if (!empty($data['images'])) {
            $this->handleImages($listing, $data['images'], $data['images_meta'] ?? []);
        }

        // Handle updates to existing images (e.g. primary status, order, alt text)
        if (!empty($data['images_meta'])) {
            $this->updateImageMeta($listing, $data['images_meta']);
        }


        return $listing->load(['brand', 'carModel', 'fuelType', 'transmission', 'images', 'features', 'user', 'exteriorColor', 'interiorColor', 'bodyType']);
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
