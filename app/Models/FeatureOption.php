<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureOption extends Model
{
    /** @use HasFactory<\Database\Factories\FeatureOptionFactory> */
    use HasFactory;

    protected $fillable = ['feature_id', 'value', 'label', 'description', 'order'];

    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }
}
