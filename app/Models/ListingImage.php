<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ListingImage extends Model
{
    /** @use HasFactory<\Database\Factories\ListingImageFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'listing_id',
        'image_path',
        'is_primary',
        'order',
        'alt_text',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_primary' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['url'];


    /**
     * Get the listing that owns the image.
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /**
     * Get the full URL for the image.
     *
     * @return string|null
     */
    public function getUrlAttribute(): ?string
    {
        if ($this->image_path) {
            // Assumes 'public' disk is configured and linked (php artisan storage:link)
            /** @var \Illuminate\Filesystem\FilesystemManager */
            $disk = Storage::disk('public');
            return $disk->url($this->image_path);
        }
        return null;
    }

    /**
     * Override the delete method to also remove the file from storage.
     */
    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($listingImage) {
            if ($listingImage->image_path) {
                Storage::disk('public')->delete($listingImage->image_path);
            }
        });
    }
}
