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
        'year',
        'mileage',
        'vin',
        'engine_displacement',
        'horsepower',
        'number_of_doors',
        'number_of_seats',
        'gear_count',
        'location_city',
        'location_region',
        'location_country_code',
        'status',
        'is_new',
        'contact_phone',
        'contact_email',
        'brand_id',
        'car_model_id',
        'fuel_type_id',
        'transmission_id',
        'body_type_id',
        'exterior_color_id',
        'interior_color_id',
        'published_at',
        'expires_at',
    ];

    protected $casts = [
        'price_amount' => 'integer', // Will be handled as cents
        'year' => 'integer',
        'mileage' => 'integer',
        'horsepower' => 'integer',
        'number_of_doors' => 'integer',
        'number_of_seats' => 'integer',
        'gear_count' => 'integer',
        'is_new' => 'boolean',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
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

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 'feature_listing');
    }

    /**
     * Accessor for formatted price.
     */
    public function getPriceFormattedAttribute(): ?string
    {
        if (is_null($this->price_amount) || is_null($this->currency_code)) {
            return null;
        }

        $divisor = 100;
        $decimals = 2;

        // Example: Adjust for HUF if price_amount stores Forints directly
        if ($this->currency_code === 'HUF') {
            $divisor = 1;
            $decimals = 0;

            return number_format($this->price_amount, $decimals, '.',  ' ') . ' Ft';
        }

        try {
            $formatter = new NumberFormatter(App::getLocale(), NumberFormatter::CURRENCY);
            return $formatter->formatCurrency($this->price_amount / $divisor, $this->currency_code);
        } catch (\Exception $e) {
            return number_format($this->price_amount / $divisor, $decimals) . ' ' . $this->currency_code;
        }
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
