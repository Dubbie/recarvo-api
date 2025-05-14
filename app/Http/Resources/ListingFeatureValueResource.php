<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingFeatureValueResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $featureData = new FeatureResource($this->whenLoaded('feature'));
        $actualValue = null;

        if ($this->relationLoaded('feature')) {
            switch ($this->feature->value_type) {
                case 'boolean':
                    $actualValue = (bool) $this->boolean_value;
                    break;
                case 'text':
                case 'number':
                case 'date':
                    $actualValue = $this->text_value;
                    break;
                case 'select_single':
                    $this->loadMissing('singleSelectedOption');
                    $actualValue = $this->whenLoaded(
                        'singleSelectedOption',
                        fn() => new FeatureOptionResource($this->singleSelectedOption),
                        null
                    );
                    break;
                case 'select_multiple':
                    $this->loadMissing('multipleSelectedOptions');
                    $actualValue = $this->whenLoaded(
                        'multipleSelectedOptions',
                        fn() => FeatureOptionResource::collection($this->multipleSelectedOptions),
                        collect()
                    );
                    break;
            }
        }

        return [
            'feature_id' => $this->feature_id,
            'feature' => $featureData,
            'value' => $actualValue,
        ];
    }
}
