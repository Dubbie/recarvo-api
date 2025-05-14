<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Feature extends Model
{
    /** @use HasFactory<\Database\Factories\FeatureFactory> */
    use HasFactory;

    protected $fillable = [
        'feature_category_id',
        'name',
        'slug',
        'description',
        'value_type',
        'is_required',
        'filter_type',
        'filter_options',
        'order'
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'filter_options' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->slug)) {
                $model->slug = Str::slug($model->name);
            }
        });
        static::updating(function ($model) {
            if ($model->isDirty('name') && empty($model->slug)) {
                $model->slug = Str::slug($model->name);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FeatureCategory::class, 'feature_category_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(FeatureOption::class)->orderBy('order');
    }

    public function listingValues(): HasMany
    {
        return $this->hasMany(ListingFeatureValue::class);
    }
}
