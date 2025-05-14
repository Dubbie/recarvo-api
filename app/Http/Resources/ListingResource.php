<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;

class ListingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var \App\Models\User|null */
        $user = Auth::user();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'car_version' => $this->car_version,
            'description' => $this->description,
            'price_amount' => $this->price_amount,
            'currency_code' => $this->currency_code,
            'price_formatted' => $this->price_formatted,
            'first_registration_year' => $this->first_registration_year,
            'first_registration_month' => $this->first_registration_month,
            'mileage' => $this->mileage,
            'vin' => $this->vin,
            'engine_displacement' => $this->engine_displacement,
            'engine_cubic_capacity' => $this->engine_cubic_capacity,
            'horsepower' => $this->horsepower,
            'kilowatts' => $this->kilowatts,
            'number_of_doors' => $this->number_of_doors,
            'number_of_seats' => $this->number_of_seats,
            'gear_count' => $this->gear_count,
            'location_city' => $this->location_city,
            'location_region' => $this->location_region,
            'location_country_code' => $this->location_country_code,
            'status' => $this->status,
            'is_new' => $this->is_new,
            'was_damaged' => $this->was_damaged,
            'contact_phone' => $this->contact_phone,
            'contact_email' => $this->contact_email,
            'published_at' => $this->published_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),

            // Relationships
            'user' => new UserResource($this->whenLoaded('user')),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'car_model' => new CarModelResource($this->whenLoaded('carModel')),
            'fuel_type' => new FuelTypeResource($this->whenLoaded('fuelType')),
            'transmission' => new TransmissionResource($this->whenLoaded('transmission')),
            'body_type' => new BodyTypeResource($this->whenLoaded('bodyType')),
            'drive_type' => new DriveTypeResource($this->whenLoaded('driveType')),
            'exterior_color' => new ColorResource($this->whenLoaded('exteriorColor')),
            'interior_color' => new ColorResource($this->whenLoaded('interiorColor')),
            'images' => ListingImageResource::collection($this->whenLoaded('images')),
            'feature_values' => ListingFeatureValueResource::collection($this->whenLoaded('featureValues')),

            'can' => [
                'update' => $user && $user->can('update', $this->resource),
                'delete' => $user && $user->can('delete', $this->resource),
            ],
        ];
    }
}
