<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\App;
use NumberFormatter;

class Listing extends Model
{
    /** @use HasFactory<\Database\Factories\ListingFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'car_version',
        'description',
        'price_amount',
        'currency_code',
        'first_registration_year',
        'first_registration_month',
        'number_of_owners',
        'mileage',
        'vin',
        'engine_displacement',
        'engine_cubic_capacity',
        'horsepower',
        'kilowatts',
        'number_of_doors',
        'number_of_seats',
        'gear_count',
        'location_city',
        'location_region',
        'location_country_code',
        'status',
        'is_new',
        'was_damaged',
        'contact_phone',
        'contact_email',
        'brand_id',
        'car_model_id',
        'fuel_type_id',
        'transmission_id',
        'body_type_id',
        'drive_type_id',
        'exterior_color_id',
        'interior_color_id',
        'published_at',
        'expires_at',
    ];

    protected $casts = [
        'price_amount' => 'integer', // Will be handled as cents
        'first_registration_year' => 'integer',
        'first_registration_month' => 'integer',
        'number_of_owners' => 'integer',
        'mileage' => 'integer',
        'engine_cubic_capacity' => 'integer',
        'horsepower' => 'integer',
        'kilowatts' => 'integer',
        'number_of_doors' => 'integer',
        'number_of_seats' => 'integer',
        'gear_count' => 'integer',
        'is_new' => 'boolean',
        'was_damaged' => 'boolean',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function carModel(): BelongsTo
    {
        return $this->belongsTo(CarModel::class);
    }

    public function fuelType(): BelongsTo
    {
        return $this->belongsTo(FuelType::class);
    }

    public function transmission(): BelongsTo
    {
        return $this->belongsTo(Transmission::class);
    }

    public function bodyType(): BelongsTo
    {
        return $this->belongsTo(BodyType::class);
    }

    public function driveType(): BelongsTo
    {
        return $this->belongsTo(DriveType::class);
    }

    public function exteriorColor(): BelongsTo
    {
        return $this->belongsTo(Color::class, 'exterior_color_id');
    }

    public function interiorColor(): BelongsTo
    {
        return $this->belongsTo(Color::class, 'interior_color_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('order');
    }

    public function featureValues(): HasMany
    {
        return $this->hasMany(ListingFeatureValue::class);
    }

    public function getStructuredFeaturesAttribute()
    {
        return $this->featureValues->load(['feature.category', 'feature.options', 'singleSelectedOption', 'multipleSelectedOptions'])
            ->mapToGroups(function (ListingFeatureValue $value) {
                return [$value->feature->category->name ?? 'Uncategorized' => $value];
            })->map(function ($valuesInCategory) {
                return $valuesInCategory->mapWithKeys(function (ListingFeatureValue $value) {
                    return [$value->feature->name => $value->actual_value];
                });
            });
    }

    /**
     * Accessor for formatted price.
     */
    public function getPriceFormattedAttribute(): ?string
    {
        if (is_null($this->price_amount) || is_null($this->currency_code)) {
            return null;
        }

        $divisor = config('currency.smallest_unit_divisors')[strtoupper($this->currency_code)] ?? 100;
        $amount = $this->price_amount / $divisor;

        return number_format($amount, 0, '.',  ' ');
    }

    /**
     * Scope a query to only include active listings.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'available')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }
}
