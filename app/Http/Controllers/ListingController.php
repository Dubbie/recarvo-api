<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Services\ListingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;

class ListingController extends Controller implements HasMiddleware
{
    protected ListingService $listingService;

    public function __construct(ListingService $listingService)
    {
        $this->listingService = $listingService;
    }

    public function index(Request $request): JsonResponse
    {
        $listings = $this->listingService->getAll($request);
        return ListingResource::collection($listings)->response();
    }

    public function count(Request $request): JsonResponse
    {
        $count = $this->listingService->getAllCount($request);
        return response()->json(['count' => $count]);
    }

    public function store(StoreListingRequest $request): JsonResponse
    {
        $listing = $this->listingService->create($request->validated());
        return (new ListingResource($listing->loadMissing([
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
            'features'
        ])))->response()->setStatusCode(201);
    }

    public function show(Request $request, Listing $listing): JsonResponse
    {
        Gate::authorize('view', $listing);

        $listing->loadMissing([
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
            'features'
        ]);
        return (new ListingResource($listing))->response();
    }

    public function update(UpdateListingRequest $request, Listing $listing): JsonResponse
    {
        Gate::authorize('update', $listing);
        $updatedListing = $this->listingService->update($listing, $request->validated());
        return (new ListingResource($updatedListing->loadMissing([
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
            'features'
        ])))->response();
    }

    public function destroy(Listing $listing): JsonResponse
    {
        Gate::authorize('delete', $listing);
        $listing->delete();
        return response()->json(null, 204);
    }

    // Endpoint to delete a specific image from a listing
    public function destroyImage(Listing $listing, ListingImage $image): JsonResponse
    {
        Gate::authorize('deleteImage', $listing);

        if ($image->listing_id !== $listing->id) {
            return response()->json(['message' => 'Image does not belong to this listing.'], 403);
        }

        $wasPrimary = $image->is_primary;

        $this->listingService->deleteImage($image);

        if ($wasPrimary && $listing->images()->count() > 0 && !$listing->images()->where('is_primary', true)->exists()) {
            // Promote the first available image to primary if the deleted one was primary
            $newPrimary = $listing->images()->orderBy('order')->first();
            if ($newPrimary) {
                $newPrimary->update(['is_primary' => true]);
            }
        }

        return response()->json(['message' => 'Image deleted successfully.'], 200);
    }

    public static function middleware(): array
    {
        return [
            new Middleware('auth:sanctum', only: ['store', 'update', 'destroy']),
        ];
    }
}
