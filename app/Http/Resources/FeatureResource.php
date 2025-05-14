<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeatureResource extends JsonResource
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
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'value_type' => $this->value_type,
            'is_required' => $this->is_required,
            'filter_type' => $this->filter_type,
            'filter_options_config' => $this->filter_options,
            'category_id' => $this->feature_category_id,
            'options' => FeatureOptionResource::collection($this->whenLoaded('options')), // If value_type is select_*
        ];
    }
}
