<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Transmission extends Model
{
    /** @use HasFactory<\Database\Factories\TransmissionFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
    ];

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    // Auto-generate slug
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($transmission) {
            if (empty($transmission->slug)) {
                $transmission->slug = Str::slug($transmission->name);
            }
        });
    }
}
