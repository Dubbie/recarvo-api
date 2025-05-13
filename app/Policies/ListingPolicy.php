<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ListingPolicy
{
    use HandlesAuthorization;

    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Listing $listing): bool
    {
        // Allow viewing if listing is 'available' and published
        // Or if user is owner, regardless of status (for drafts etc)
        if ($listing->status === 'available' && $listing->published_at && $listing->published_at->isPast()) {
            return true;
        }
        return $user && $user->id === $listing->user_id;
    }

    public function create(User $user): bool
    {
        return true; // Any authenticated user can create
    }

    public function update(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }

    public function delete(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }

    public function deleteImage(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }
}
