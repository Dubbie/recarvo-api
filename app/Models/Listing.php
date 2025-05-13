<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    /** @use HasFactory<\Database\Factories\ListingFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'price',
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
        'price' => 'integer', // Will be handled as cents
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

    public function carModel(): BelongsTo // Renamed from model() to avoid conflict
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

    // Accessor for price (to display in dollars/euros)
    public function getPriceFormattedAttribute(): string
    {
        return number_format($this->price / 100, 2);
    }

    // Mutator for price (to store in cents)
    public function setPriceAttribute($value)
    {
        $this->attributes['price'] = is_numeric($value) ? $value * 100 : null;
    }

    // Scope for active listings
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'available')->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
