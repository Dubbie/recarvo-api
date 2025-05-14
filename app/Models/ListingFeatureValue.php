<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ListingFeatureValue extends Model
{
    /** @use HasFactory<\Database\Factories\ListingFeatureValueFactory> */
    use HasFactory;

    protected $fillable = [
        'listing_id',
        'feature_id',
        'boolean_value',
        'text_value',
        'selected_option_id'
    ];

    protected $casts = [
        'boolean_value' => 'boolean',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(Feature::class);
    }

    // For 'select_single'
    public function singleSelectedOption(): BelongsTo
    {
        return $this->belongsTo(FeatureOption::class, 'selected_option_id');
    }

    // For 'select_multiple'
    public function multipleSelectedOptions(): BelongsToMany
    {
        return $this->belongsToMany(
            FeatureOption::class,
            'listing_feature_selected_options', // Pivot table name
            'listing_feature_value_id',         // FK on pivot to this model
            'feature_option_id'                 // FK on pivot to FeatureOption model
        );
    }

    // Accessor to get the actual value based on feature type
    public function getActualValueAttribute()
    {
        if (!$this->relationLoaded('feature')) {
            $this->load('feature');
        }

        switch ($this->feature->value_type) {
            case 'boolean':
                return $this->boolean_value;
            case 'text':
            case 'number':
            case 'date':
                return $this->text_value;
            case 'select_single':
                $this->loadMissing('singleSelectedOption');
                return $this->singleSelectedOption; // Returns FeatureOption model or null
            case 'select_multiple':
                $this->loadMissing('multipleSelectedOptions');
                return $this->multipleSelectedOptions; // Returns Collection of FeatureOption models
            default:
                return null;
        }
    }
}
