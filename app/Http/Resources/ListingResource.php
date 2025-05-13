<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'price' => $this->price, // in cents
            'price_formatted' => $this->price_formatted, // e.g., "5,000.00"
            'year' => $this->year,
            'mileage' => $this->mileage,
            'vin' => $this->vin,
            'engine_displacement' => $this->engine_displacement,
            'horsepower' => $this->horsepower,
            'number_of_doors' => $this->number_of_doors,
            'number_of_seats' => $this->number_of_seats,
            'gear_count' => $this->gear_count,
            'location_city' => $this->location_city,
            'location_region' => $this->location_region,
            'location_country_code' => $this->location_country_code,
            'status' => $this->status,
            'is_new' => $this->is_new,
            'contact_phone' => $this->contact_phone,
            'contact_email' => $this->contact_email,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),

            // Relationships (loaded when present)
            'user' => new UserResource($this->whenLoaded('user')),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'car_model' => new CarModelResource($this->whenLoaded('carModel')),
            'fuel_type' => new FuelTypeResource($this->whenLoaded('fuelType')),
            'transmission' => new TransmissionResource($this->whenLoaded('transmission')),
            'body_type' => new BodyTypeResource($this->whenLoaded('bodyType')),
            'exterior_color' => new ColorResource($this->whenLoaded('exteriorColor')),
            'interior_color' => new ColorResource($this->whenLoaded('interiorColor')),
            'images' => ListingImageResource::collection($this->whenLoaded('images')),
            'features' => FeatureResource::collection($this->whenLoaded('features')),
        ];
    }
}
