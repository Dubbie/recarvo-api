<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingImageResource extends JsonResource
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
            'url' => $this->url,
            'is_primary' => $this->is_primary,
            'order' => $this->order,
            'alt_text' => $this->alt_text,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
