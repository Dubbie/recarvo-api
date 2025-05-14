<?php

namespace App\Http\Requests;

use App\Models\CarModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingRequest extends FormRequest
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
        $supportedCurrencies = ['USD', 'EUR', 'HUF']; // Define supported currencies

        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:65535',
            'price_amount' => 'required|numeric|min:0',
            'currency_code' => ['required', 'string', Rule::in($supportedCurrencies)],
            'first_registration_year' => 'required|integer|digits:4|min:1900|max:' . (date('Y') + 1),
            'first_registration_month' => 'required|integer|min:1|max:12',
            'mileage' => 'required|integer|min:0|max:2000000', // Max mileage
            'vin' => ['nullable', 'string', 'alpha_num', 'size:17', Rule::unique('listings', 'vin')],
            'engine_cubic_capacity' => 'nullable|integer|min:1',
            'horsepower' => 'nullable|integer|min:1|max:2000',
            'kilowatts' => 'nullable|integer|min:1|max:2000',
            'number_of_doors' => 'nullable|integer|min:1|max:7',
            'number_of_seats' => 'nullable|integer|min:1|max:10',
            'gear_count' => 'nullable|integer|min:3|max:10',
            'location_city' => 'required|string|max:100',
            'location_region' => 'nullable|string|max:100',
            'location_country_code' => 'nullable|string|size:2',
            'status' => ['sometimes', 'string', Rule::in(['draft', 'available', 'scheduled', 'pending', 'sold', 'expired'])], // Status might be set by service
            'is_new' => 'sometimes|boolean',
            'was_damaged' => 'sometimes|boolean',
            'contact_phone' => 'nullable|string|max:30',
            'contact_email' => 'nullable|email|max:255',

            'brand_id' => 'required|exists:brands,id',
            'car_model_id' => ['required', 'exists:car_models,id', function ($attribute, $value, $fail) {
                $brandId = $this->input('brand_id');
                if ($brandId && !CarModel::where('id', $value)->where('brand_id', $brandId)->exists()) {
                    $fail('The selected car model does not belong to the chosen brand.');
                }
            }],
            'fuel_type_id' => 'required|exists:fuel_types,id',
            'transmission_id' => 'required|exists:transmissions,id',
            'body_type_id' => 'nullable|exists:body_types,id',
            'drive_type_id' => 'required|exists:drive_types,id',
            'exterior_color_id' => 'nullable|exists:colors,id',
            'interior_color_id' => 'nullable|exists:colors,id',

            'published_at' => 'nullable|date_format:Y-m-d H:i:s', // Service will handle logic with 'now'
            'expires_at' => 'nullable|date_format:Y-m-d H:i:s|after:published_at',

            'feature_ids' => 'nullable|array',
            'feature_ids.*' => 'integer|exists:features,id',

            'images' => 'nullable|array|max:10', // Max 10 new images per request
            'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120', // Max 5MB
            // images_meta for new images (key matches 'images' array key)
            'images_meta' => 'nullable|array',
            'images_meta.*.is_primary' => 'sometimes|boolean',
            'images_meta.*.alt_text' => 'nullable|string|max:255',
            'images_meta.*.order' => 'sometimes|integer|min:0',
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

    // Prepare data before validation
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
    }
}
