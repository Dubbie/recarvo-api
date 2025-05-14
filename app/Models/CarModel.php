<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CarModel extends Model
{
    /** @use HasFactory<\Database\Factories\CarModelFactory> */
    use HasFactory;

    protected $fillable = [
        'brand_id',
        'name',
        'slug',
        'is_rare',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    // Auto-generate slug
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($carModel) {
            if (empty($carModel->slug)) {
                $carModel->slug = Str::slug($carModel->name);
            }
        });

        static::updating(function ($carModel) {
            if ($carModel->isDirty('name') && empty($carModel->slug)) {
                $carModel->slug = Str::slug($carModel->name);
            }
        });
    }
}
