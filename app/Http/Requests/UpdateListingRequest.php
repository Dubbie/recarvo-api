<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\CarModel;
use App\Models\Feature; // Import the new Feature model
use App\Models\FeatureOption;

class UpdateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy handles authorization
    }

    public function rules(): array
    {
        $listingId = $this->route('listing')?->id;
        $supportedCurrencies = ['USD', 'EUR', 'HUF'];

        return [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string|max:65535',
            'price_amount' => 'sometimes|required|numeric|min:0',
            'currency_code' => ['sometimes', 'required_with:price_amount', 'string', Rule::in($supportedCurrencies)],
            'first_registration_year' => 'sometimes|required|integer|digits:4|min:1900|max:' . (date('Y') + 1),
            'first_registration_month' => 'sometimes|nullable|integer|min:1|max:12',
            'number_of_owners' => 'sometimes|nullable|integer|min:0|max:20',
            'mileage' => 'sometimes|required|integer|min:0|max:2000000',
            'vin' => ['sometimes', 'nullable', 'string', 'alpha_num', 'size:17', Rule::unique('listings', 'vin')->ignore($listingId)],
            'engine_cubic_capacity' => 'sometimes|nullable|integer|min:1',
            'horsepower' => 'sometimes|nullable|integer|min:1|max:2000',
            'kilowatts' => 'sometimes|nullable|integer|min:1|max:1500',
            'number_of_doors' => 'sometimes|nullable|integer|min:1|max:7',
            'number_of_seats' => 'sometimes|nullable|integer|min:1|max:10',
            'gear_count' => 'sometimes|nullable|integer|min:3|max:10',
            'location_city' => 'sometimes|required|string|max:100',
            'location_region' => 'sometimes|nullable|string|max:100',
            'location_country_code' => 'sometimes|nullable|string|size:2',
            'status' => ['sometimes', 'string', Rule::in(['draft', 'available', 'scheduled', 'pending', 'sold', 'expired'])],
            'is_new' => 'sometimes|boolean',
            'was_damaged' => 'sometimes|boolean',
            'contact_phone' => 'sometimes|nullable|string|max:30',
            'contact_email' => 'sometimes|nullable|email|max:255',

            'brand_id' => 'sometimes|required|exists:brands,id',
            'car_model_id' => ['sometimes', 'required', 'exists:car_models,id', function ($attribute, $value, $fail) {
                $brandId = $this->input('brand_id', $this->listing?->brand_id);
                if ($brandId && !CarModel::where('id', $value)->where('brand_id', $brandId)->exists()) {
                    $fail('The selected car model does not belong to the chosen brand.');
                }
            }],
            'fuel_type_id' => 'sometimes|required|exists:fuel_types,id',
            'transmission_id' => 'sometimes|required|exists:transmissions,id',
            'body_type_id' => 'sometimes|nullable|exists:body_types,id',
            'drive_type_id' => 'sometimes|nullable|exists:drive_types,id',
            'exterior_color_id' => 'sometimes|nullable|exists:colors,id',
            'interior_color_id' => 'sometimes|nullable|exists:colors,id',

            'published_at' => 'sometimes|nullable|date_format:Y-m-d H:i:s',
            'expires_at' => 'sometimes|nullable|date_format:Y-m-d H:i:s|after_or_equal:published_at',

            // Feature Data Validation
            'features_data' => 'sometimes|nullable|array',
            'features_data.*.slug' => [
                'required_with:features_data',
                'string',
                Rule::exists('features', 'slug'),
            ],
            'features_data.*.value' => [
                'nullable',
                function ($attribute, $value, $fail) {
                    $index = explode('.', $attribute)[1];
                    $featureSlug = $this->input("features_data.{$index}.slug");
                    if (!$featureSlug) return;
                    $feature = Feature::where('slug', $featureSlug)->first();
                    if (!$feature) return;

                    // Identical validation logic as in StoreListingRequest
                    switch ($feature->value_type) {
                        case 'boolean':
                            if (!is_null($value) && !is_bool($value) && !in_array($value, [0, 1, '0', '1', 'true', 'false'], true)) {
                                $fail("The value for '{$feature->name}' must be a boolean (true/false).");
                            }
                            break;
                        case 'text':
                            if (!is_null($value) && !is_string($value)) $fail("The value for '{$feature->name}' must be text.");
                            break;
                        case 'number':
                            if (!is_null($value) && !is_numeric($value)) $fail("The value for '{$feature->name}' must be a number.");
                            break;
                        case 'date':
                            if (!is_null($value) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) $fail("The value for '{$feature->name}' must be a valid date (YYYY-MM-DD).");
                            break;
                        case 'select_single':
                            if (!is_null($value) && !$feature->options()->where('value', $value)->exists()) $fail("The selected option for '{$feature->name}' is invalid.");
                            break;
                        case 'select_multiple':
                            if (!is_null($value) && !is_array($value)) {
                                $fail("The value for '{$feature->name}' must be an array of options.");
                                return;
                            }
                            if (is_array($value)) {
                                foreach ($value as $optionValue) {
                                    if (!$feature->options()->where('value', $optionValue)->exists()) {
                                        $fail("The option '{$optionValue}' for '{$feature->name}' is invalid.");
                                        return;
                                    }
                                }
                            }
                            break;
                    }
                },
            ],

            'images' => 'sometimes|nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
            'images_meta' => 'sometimes|nullable|array',
            'images_meta.*.id' => 'sometimes|integer|exists:listing_images,id',
            'images_meta.*.is_primary' => 'sometimes|boolean',
            'images_meta.*.alt_text' => 'sometimes|nullable|string|max:255',
            'images_meta.*.order' => 'sometimes|integer|min:0',
            'deleted_image_ids' => 'sometimes|nullable|array',
            'deleted_image_ids.*' => 'integer|exists:listing_images,id',
        ];
    }

    public function messages(): array
    {
        // Similar messages as StoreListingRequest
        return [
            'currency_code.in' => 'The selected currency is not supported.',
            'features_data.*.slug.exists' => 'An invalid feature was submitted.',
        ];
    }

    protected function prepareForValidation()
    {
        // Similar to StoreListingRequest for boolean fields and feature boolean values
        if ($this->has('is_new')) {
            $this->merge(['is_new' => filter_var($this->is_new, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)]);
        }
        if ($this->has('was_damaged')) {
            $this->merge(['was_damaged' => filter_var($this->was_damaged, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)]);
        }
        if ($this->input('features_data') && is_array($this->input('features_data'))) {
            $featuresData = $this->input('features_data');
            foreach ($featuresData as $index => $featureInput) {
                if (isset($featureInput['slug'])) {
                    $featureModel = Feature::where('slug', $featureInput['slug'])->select('value_type')->first();
                    if ($featureModel && $featureModel->value_type === 'boolean' && isset($featureInput['value'])) {
                        $featuresData[$index]['value'] = filter_var($featureInput['value'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    }
                }
            }
            $this->merge(['features_data' => $featuresData]);
        }
        // Prepare images_meta.*.is_primary boolean
        if ($this->has('images_meta') && is_array($this->input('images_meta'))) {
            $imagesMeta = $this->input('images_meta');
            foreach ($imagesMeta as $key => $meta) {
                if (array_key_exists('is_primary', $meta)) { // Check if key exists to avoid error on null
                    $imagesMeta[$key]['is_primary'] = filter_var($meta['is_primary'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                }
            }
            $this->merge(['images_meta' => $imagesMeta]);
        }
    }
}
