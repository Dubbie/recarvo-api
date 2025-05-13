<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingImage extends Model
{
    /** @use HasFactory<\Database\Factories\ListingImageFactory> */
    use HasFactory;

    protected $fillable = ['listing_id', 'image_path', 'is_primary', 'order', 'alt_text'];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
