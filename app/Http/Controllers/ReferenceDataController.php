<?php

namespace App\Http\Controllers;

use App\Http\Resources\BodyTypeResource;
use App\Http\Resources\BrandResource;
use App\Http\Resources\CarModelResource;
use App\Http\Resources\ColorResource;
use App\Http\Resources\DriveTypeResource;
use App\Http\Resources\FeatureCategoryResource;
use App\Http\Resources\FeatureResource;
use App\Http\Resources\FuelTypeResource;
use App\Http\Resources\TransmissionResource;
use App\Models\BodyType;
use App\Models\Brand;
use App\Models\CarModel;
use App\Models\Color;
use App\Models\DriveType;
use App\Models\Feature;
use App\Models\FeatureCategory;
use App\Models\FuelType;
use App\Models\Transmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferenceDataController extends Controller
{
    public function brands(Request $request): JsonResponse
    {
        $query = Brand::query()->orderBy('name');

        if ($request->boolean('with_models_count')) {
            $query->withCount('carModels');
        }
        if ($request->boolean('with_models')) {
            $query->with('carModels'); // Careful with N+1 if not paginated or limited
        }

        // Rare
        if ($request->boolean('with_rare_brands')) {
            $query->where('is_rare', true);
        } else {
            $query->where('is_rare', false);
        }
        return BrandResource::collection($query->get())->response();
    }

    public function carModels(Request $request): JsonResponse
    {
        $query = CarModel::query()->orderBy('name');

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->input('brand_id'));
        }
        if ($request->filled('brand_slug')) {
            $query->whereHas('brand', fn($q) => $q->where('slug', $request->input('brand_slug')));
        }

        return CarModelResource::collection($query->get())->response();
    }

    public function fuelTypes(): JsonResponse
    {
        return FuelTypeResource::collection(FuelType::orderBy('name')->get())->response();
    }

    public function transmissions(): JsonResponse
    {
        return TransmissionResource::collection(Transmission::orderBy('name')->get())->response();
    }

    public function bodyTypes(): JsonResponse
    {
        return BodyTypeResource::collection(BodyType::orderBy('name')->get())->response();
    }

    public function driveTypes(): JsonResponse
    {
        return DriveTypeResource::collection(DriveType::orderBy('name')->get())->response();
    }

    public function colors(): JsonResponse
    {
        return ColorResource::collection(Color::orderBy('name')->get())->response();
    }

    public function featureDefinitions(): JsonResponse
    {
        $categories = FeatureCategory::with([
            'features.options', // Eager load features and their options
            'children.features.options' // Eager load sub-categories, their features, and options
        ])
            ->whereNull('parent_id') // Get top-level categories
            ->orderBy('order')
            ->get();

        return FeatureCategoryResource::collection($categories)->response();
    }

    // A consolidated endpoint for common dropdowns (less HTTP requests for frontend)
    public function allFilters(): JsonResponse
    {
        return response()->json([
            'brands' => BrandResource::collection(Brand::orderBy('name')->get()),
            'fuel_types' => FuelTypeResource::collection(FuelType::orderBy('name')->get()),
            'transmissions' => TransmissionResource::collection(Transmission::orderBy('name')->get()),
            'body_types' => BodyTypeResource::collection(BodyType::orderBy('name')->get()),
            'drive_types' => DriveTypeResource::collection(DriveType::orderBy('name')->get()),
        ]);
    }
}
