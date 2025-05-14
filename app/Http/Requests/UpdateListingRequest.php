<?php

namespace App\Http\Requests;

use App\Models\CarModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateListingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $listingId = $this->route('listing')?->id; // Get listing ID from route
        $supportedCurrencies = ['USD', 'EUR', 'HUF'];

        return [
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string|max:65535',
            'price_amount' => 'sometimes|required|numeric|min:0',
            'currency_code' => ['sometimes', 'required_with:price_amount', 'string', Rule::in($supportedCurrencies)],
            'first_registration_year' => 'sometimes|required|integer|digits:4|min:1900|max:' . (date('Y') + 1),
            'first_registration_month' => 'sometimes|required|integer|min:1|max:12',
            'mileage' => 'sometimes|required|integer|min:0|max:2000000',
            'vin' => ['sometimes', 'nullable', 'string', 'alpha_num', 'size:17', Rule::unique('listings', 'vin')->ignore($listingId)],
            'engine_cubic_capacity' => 'sometimes|nullable|integer|min:1',
            'horsepower' => 'sometimes|nullable|integer|min:1|max:2000',
            'kilowatts' => 'sometimes|nullable|integer|min:1|max:2000',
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
                $brandId = $this->input('brand_id', $this->listing?->brand_id); // Use new or existing brand_id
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

            'feature_ids' => 'sometimes|nullable|array',
            'feature_ids.*' => 'integer|exists:features,id',

            // New image uploads
            'images' => 'sometimes|nullable|array|max:10',
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',

            // Meta for new AND existing images (identified by 'id' key for existing)
            'images_meta' => 'sometimes|nullable|array',
            'images_meta.*.id' => 'sometimes|integer|exists:listing_images,id', // For existing images
            'images_meta.*.is_primary' => 'sometimes|boolean',
            'images_meta.*.alt_text' => 'sometimes|nullable|string|max:255',
            'images_meta.*.order' => 'sometimes|integer|min:0',

            'deleted_image_ids' => 'sometimes|nullable|array',
            'deleted_image_ids.*' => 'integer|exists:listing_images,id',
        ];
    }

    public function messages(): array // Custom messages
    {
        return [
            'images.*.image' => 'Each file under "images" must be a valid image.',
            'images.*.mimes' => 'Only JPEG, PNG, JPG, and WEBP images are allowed.',
            'images.*.max' => 'Each image may not be greater than 5MB.',
            'currency_code.in' => 'The selected currency is not supported.',
        ];
    }

    protected function prepareForValidation()
    {
        if ($this->has('is_new')) {
            $this->merge([
                'is_new' => filter_var($this->is_new, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            ]);
        }

        if ($this->has('was_damaged')) {
            $this->merge([
                'was_damaged' => filter_var($this->was_damaged, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            ]);
        }

        // Prepare images_meta.*.is_primary
        if ($this->has('images_meta')) {
            $imagesMeta = $this->input('images_meta');
            foreach ($imagesMeta as $key => $meta) {
                if (isset($meta['is_primary'])) {
                    $imagesMeta[$key]['is_primary'] = filter_var($meta['is_primary'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                }
            }
            $this->merge(['images_meta' => $imagesMeta]);
        }
    }
}
