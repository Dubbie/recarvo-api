<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DriveType extends Model
{
    /** @use HasFactory<\Database\Factories\DriveTypeFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'abbreviation',
    ];

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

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
}
