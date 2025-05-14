<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FeatureCategory extends Model
{
    /** @use HasFactory<\Database\Factories\FeatureCategoryFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'parent_id', 'order'];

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

    public function parent(): BelongsTo
    {
        return $this->belongsTo(FeatureCategory::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(FeatureCategory::class, 'parent_id')->orderBy('order');
    }

    public function features(): HasMany
    {
        return $this->hasMany(Feature::class)->orderBy('order');
    }
}
